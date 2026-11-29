<?php

/*
 * =========================================================
 * PHÂN QUYỀN TRANG QUẢN TRỊ (RBAC)
 *
 * Cách dùng ở đầu mỗi trang admin:
 *
 *   require_once '/var/www/src/config/auth.php';
 *   require_permission('products.manage');
 *
 * Trong giao diện:
 *
 *   <?php if (can('products.manage')): ?> ...nút Sửa/Xóa... <?php endif; ?>
 *
 * Session của admin dùng khóa riêng (admin_user_id) nên
 * không ảnh hưởng đăng nhập khách hàng và giỏ hàng.
 * =========================================================
 */

require_once '/var/www/src/config/session.php';
require_once '/var/www/src/config/database.php';

const AUTH_ADMIN_ROLE = 'admin';
const AUTH_MAX_LOGIN_ATTEMPTS = 5;
const AUTH_LOCK_SECONDS = 60;
const AUTH_SCHEMA_FILE = '/var/www/database/auth.sql';

/**
 * Tự tạo các bảng phân quyền (users, roles, permissions, role_permissions)
 * nếu CSDL chưa có, bằng cách chạy database/auth.sql.
 * Nhờ vậy CSDL cũ không cần chạy lệnh SQL thủ công.
 */
function auth_ensure_schema(mysqli $conn): void
{
  $tables = ['roles', 'permissions', 'role_permissions', 'users'];
  $placeholders = implode(',', array_fill(0, count($tables), '?'));

  $stmt = $conn->prepare("
        SELECT COUNT(*)
        FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME IN ($placeholders)
    ");
  $stmt->bind_param(str_repeat('s', count($tables)), ...$tables);
  $stmt->execute();
  $found = (int) $stmt->get_result()->fetch_row()[0];
  $stmt->close();

  if ($found === count($tables)) {
    return;
  }

  $sql = is_readable(AUTH_SCHEMA_FILE)
    ? file_get_contents(AUTH_SCHEMA_FILE)
    : false;

  if ($sql === false) {
    http_response_code(500);
    die('Chưa có bảng phân quyền và không đọc được file ' . AUTH_SCHEMA_FILE . '. '
      . 'Hãy chạy lại: docker compose up -d (để nạp thư mục database vào container web).');
  }

  try {
    $conn->multi_query($sql);

    // Đọc hết kết quả để chạy xong toàn bộ câu lệnh
    do {
      if ($result = $conn->store_result()) {
        $result->free();
      }
    } while ($conn->more_results() && $conn->next_result());
  } catch (mysqli_sql_exception $e) {
    http_response_code(500);
    die('Không thể tạo bảng phân quyền: ' . htmlspecialchars($e->getMessage()));
  }
}

auth_ensure_schema($conn);

/**
 * Người dùng admin đang đăng nhập (kèm vai trò và danh sách quyền).
 * Đọc lại từ CSDL mỗi request để thay đổi quyền / khóa tài khoản
 * có hiệu lực ngay lập tức.
 */
function auth_user(): ?array
{
  static $loaded = false;
  static $user = null;

  if ($loaded) {
    return $user;
  }

  $loaded = true;
  $userID = (int) ($_SESSION['admin_user_id'] ?? 0);

  if ($userID <= 0) {
    return null;
  }

  $conn = $GLOBALS['conn'];

  $stmt = $conn->prepare("
        SELECT
            u.UserID, u.FullName, u.Email, u.IsActive, u.EmployeeID,
            r.RoleID, r.RoleCode, r.RoleName
        FROM users u
        INNER JOIN roles r ON r.RoleID = u.RoleID
        WHERE u.UserID = ?
    ");
  $stmt->bind_param('i', $userID);
  $stmt->execute();
  $row = $stmt->get_result()->fetch_assoc();
  $stmt->close();

  // Tài khoản bị xóa hoặc bị khóa -> đăng xuất
  if (!$row || !(int) $row['IsActive']) {
    auth_logout();
    return null;
  }

  if ($row['RoleCode'] === AUTH_ADMIN_ROLE) {
    // Quản trị viên luôn có toàn bộ quyền
    $result = $conn->query('SELECT PermissionCode FROM permissions');
  } else {
    $stmt = $conn->prepare("
            SELECT p.PermissionCode
            FROM role_permissions rp
            INNER JOIN permissions p ON p.PermissionID = rp.PermissionID
            WHERE rp.RoleID = ?
        ");
    $roleID = (int) $row['RoleID'];
    $stmt->bind_param('i', $roleID);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
  }

  $permissions = [];

  while ($p = $result->fetch_assoc()) {
    $permissions[$p['PermissionCode']] = true;
  }

  $result->free();

  $row['permissions'] = $permissions;
  $user = $row;

  return $user;
}

function auth_check(): bool
{
  return auth_user() !== null;
}

function is_admin_role(): bool
{
  $user = auth_user();

  return $user !== null && $user['RoleCode'] === AUTH_ADMIN_ROLE;
}

/**
 * Người dùng hiện tại có quyền $permission không?
 */
function can(string $permission): bool
{
  $user = auth_user();

  if ($user === null) {
    return false;
  }

  if ($user['RoleCode'] === AUTH_ADMIN_ROLE) {
    return true;
  }

  return isset($user['permissions'][$permission]);
}

/**
 * Bắt buộc đăng nhập, nếu chưa thì chuyển về trang login
 * và quay lại trang hiện tại sau khi đăng nhập.
 */
function require_login(): void
{
  if (auth_check()) {
    return;
  }

  $back = $_SERVER['REQUEST_URI'] ?? '/admin/';

  // Request AJAX / API: trả JSON thay vì chuyển hướng
  if (auth_wants_json()) {
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Bạn cần đăng nhập.'], JSON_UNESCAPED_UNICODE);
    exit;
  }

  header('Location: /admin/login.php?redirect=' . urlencode($back));
  exit;
}

/**
 * Bắt buộc có quyền. Không đủ quyền -> trang 403.
 */
function require_permission(string $permission): void
{
  require_login();

  if (!can($permission)) {
    auth_forbidden();
  }
}

/**
 * Chỉ dành cho vai trò admin (quản lý tài khoản, phân quyền).
 */
function require_admin(): void
{
  require_login();

  if (!is_admin_role()) {
    auth_forbidden();
  }
}

function auth_wants_json(): bool
{
  $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
  $xhr = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';

  return str_contains($accept, 'application/json')
    || strcasecmp($xhr, 'XMLHttpRequest') === 0;
}

function auth_forbidden(): never
{
  http_response_code(403);

  if (auth_wants_json()) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(
      ['error' => 'Bạn không có quyền thực hiện chức năng này.'],
      JSON_UNESCAPED_UNICODE
    );
    exit;
  }

  $pageTitle = 'Không có quyền truy cập';

  require '/var/www/src/includes/admin/header.php';
  require '/var/www/src/includes/admin/navbar.php';
?>
  <div class="container my-5">
    <div class="card border-0 shadow-sm mx-auto text-center" style="max-width: 560px;">
      <div class="card-body p-5">
        <div class="forbidden-code mb-3">403</div>
        <h2 class="h4 mb-3">Bạn không có quyền truy cập chức năng này</h2>
        <p class="text-secondary mb-4">
          Tài khoản
          <strong><?= htmlspecialchars(auth_user()['FullName'] ?? '') ?></strong>
          (<?= htmlspecialchars(auth_user()['RoleName'] ?? '') ?>)
          chưa được cấp quyền. Vui lòng liên hệ quản trị viên.
        </p>
        <a href="/admin/" class="btn btn-primary">Về trang quản trị</a>
        <a href="javascript:history.back()" class="btn btn-outline-secondary">Quay lại</a>
      </div>
    </div>
  </div>
<?php
  require '/var/www/src/includes/admin/footer.php';
  exit;
}

/**
 * Email này có phải tài khoản nhân viên (bảng users) không?
 * Dùng cho trang đăng nhập chung của cửa hàng.
 */
function auth_is_staff_email(string $email): bool
{
  $conn = $GLOBALS['conn'];

  $stmt = $conn->prepare('SELECT 1 FROM users WHERE Email = ?');
  $stmt->bind_param('s', $email);
  $stmt->execute();
  $found = (bool) $stmt->get_result()->fetch_row();
  $stmt->close();

  return $found;
}

/**
 * Đăng nhập. Trả về null nếu thành công, ngược lại trả về thông báo lỗi.
 */
function auth_attempt(string $email, string $password): ?string
{
  // Chống dò mật khẩu: khóa tạm sau nhiều lần sai
  $lockedUntil = (int) ($_SESSION['admin_login_locked_until'] ?? 0);

  if ($lockedUntil > time()) {
    return 'Bạn đã nhập sai quá nhiều lần. Vui lòng thử lại sau '
      . ($lockedUntil - time()) . ' giây.';
  }

  $conn = $GLOBALS['conn'];

  $stmt = $conn->prepare("
        SELECT UserID, PasswordHash, IsActive
        FROM users
        WHERE Email = ?
    ");
  $stmt->bind_param('s', $email);
  $stmt->execute();
  $row = $stmt->get_result()->fetch_assoc();
  $stmt->close();

  if (!$row || !password_verify($password, $row['PasswordHash'])) {
    $attempts = (int) ($_SESSION['admin_login_attempts'] ?? 0) + 1;
    $_SESSION['admin_login_attempts'] = $attempts;

    if ($attempts >= AUTH_MAX_LOGIN_ATTEMPTS) {
      $_SESSION['admin_login_attempts'] = 0;
      $_SESSION['admin_login_locked_until'] = time() + AUTH_LOCK_SECONDS;
    }

    return 'Email hoặc mật khẩu không đúng.';
  }

  if (!(int) $row['IsActive']) {
    return 'Tài khoản đã bị khóa. Vui lòng liên hệ quản trị viên.';
  }

  $userID = (int) $row['UserID'];

  // Tự nâng cấp thuật toán băm nếu PHP có thuật toán mới hơn
  if (password_needs_rehash($row['PasswordHash'], PASSWORD_DEFAULT)) {
    $newHash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare('UPDATE users SET PasswordHash = ? WHERE UserID = ?');
    $stmt->bind_param('si', $newHash, $userID);
    $stmt->execute();
    $stmt->close();
  }

  $stmt = $conn->prepare('UPDATE users SET LastLoginAt = NOW() WHERE UserID = ?');
  $stmt->bind_param('i', $userID);
  $stmt->execute();
  $stmt->close();

  session_regenerate_id(true);

  unset(
    $_SESSION['admin_login_attempts'],
    $_SESSION['admin_login_locked_until']
  );

  $_SESSION['admin_user_id'] = $userID;

  return null;
}

/**
 * Đăng xuất admin. Không xóa giỏ hàng / đăng nhập khách hàng.
 */
function auth_logout(): void
{
  unset(
    $_SESSION['admin_user_id'],
    $_SESSION['admin_csrf']
  );

  if (session_status() === PHP_SESSION_ACTIVE) {
    session_regenerate_id(true);
  }
}

/**
 * Chỉ cho phép chuyển hướng nội bộ trong /admin/ (chống open redirect).
 */
function auth_safe_redirect(?string $url): string
{
  $url = (string) $url;

  if (
    $url === ''
    || !str_starts_with($url, '/admin/')
    || str_starts_with($url, '//')
    || str_contains($url, '\\')
    || preg_match('/[\r\n]/', $url)
    || str_starts_with($url, '/admin/login.php')
  ) {
    return '/admin/';
  }

  return $url;
}

/* ---------------- CSRF cho các trang phân quyền ---------------- */

function auth_csrf_token(): string
{
  if (empty($_SESSION['admin_csrf'])) {
    $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
  }

  return $_SESSION['admin_csrf'];
}

function auth_csrf_field(): string
{
  return '<input type="hidden" name="csrf_token" value="'
    . htmlspecialchars(auth_csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function auth_csrf_valid(): bool
{
  $token = $_POST['csrf_token'] ?? '';

  return is_string($token)
    && !empty($_SESSION['admin_csrf'])
    && hash_equals($_SESSION['admin_csrf'], $token);
}
