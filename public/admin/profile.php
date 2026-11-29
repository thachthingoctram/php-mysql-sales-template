<?php
require_once '/var/www/src/config/auth.php';
require_login();

$pageTitle = 'Tài khoản của tôi';

$me = auth_user();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $current = (string) ($_POST['current_password'] ?? '');
  $new = (string) ($_POST['new_password'] ?? '');
  $confirm = (string) ($_POST['confirm_password'] ?? '');

  $userID = (int) $me['UserID'];

  $stmt = $conn->prepare('SELECT PasswordHash FROM users WHERE UserID = ?');
  $stmt->bind_param('i', $userID);
  $stmt->execute();
  $hash = $stmt->get_result()->fetch_row()[0] ?? '';
  $stmt->close();

  if (!auth_csrf_valid()) {
    $error = 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang.';
  } elseif (!password_verify($current, $hash)) {
    $error = 'Mật khẩu hiện tại không đúng.';
  } elseif (strlen($new) < 6) {
    $error = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
  } elseif ($new !== $confirm) {
    $error = 'Mật khẩu xác nhận không khớp.';
  } else {
    $newHash = password_hash($new, PASSWORD_DEFAULT);
    $stmt = $conn->prepare('UPDATE users SET PasswordHash = ? WHERE UserID = ?');
    $stmt->bind_param('si', $newHash, $userID);
    $stmt->execute();
    $stmt->close();

    session_regenerate_id(true);
    $success = 'Đã đổi mật khẩu.';
  }
}

$permissionNames = $conn->query("
    SELECT PermissionCode, PermissionName
    FROM permissions
    ORDER BY SortOrder, PermissionID
")->fetch_all(MYSQLI_ASSOC);

require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';
?>

<div class="container my-4">
  <div class="row g-4">

    <div class="col-lg-5">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-body">
          <h4 class="mb-3">Thông tin tài khoản</h4>
          <p class="mb-1"><strong>Họ tên:</strong> <?= htmlspecialchars($me['FullName']) ?></p>
          <p class="mb-1"><strong>Email:</strong> <?= htmlspecialchars($me['Email']) ?></p>
          <p class="mb-3"><strong>Vai trò:</strong> <?= htmlspecialchars($me['RoleName']) ?></p>

          <h6>Quyền được cấp</h6>
          <ul class="list-unstyled mb-0">
            <?php foreach ($permissionNames as $p): ?>
              <?php if (can($p['PermissionCode'])): ?>
                <li>✔ <?= htmlspecialchars($p['PermissionName']) ?></li>
              <?php endif; ?>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    </div>

    <div class="col-lg-7">
      <div class="card border-0 shadow-sm">
        <div class="card-body">
          <h4 class="mb-3">Đổi mật khẩu</h4>

          <?php if ($error !== ''): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
          <?php endif; ?>
          <?php if ($success !== ''): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
          <?php endif; ?>

          <form method="POST" action="/admin/profile.php">
            <?= auth_csrf_field() ?>

            <div class="mb-3">
              <label for="current_password" class="form-label">Mật khẩu hiện tại</label>
              <input type="password" class="form-control" id="current_password"
                name="current_password" autocomplete="current-password" required>
            </div>
            <div class="mb-3">
              <label for="new_password" class="form-label">Mật khẩu mới</label>
              <input type="password" class="form-control" id="new_password"
                name="new_password" minlength="6" autocomplete="new-password" required>
            </div>
            <div class="mb-3">
              <label for="confirm_password" class="form-label">Xác nhận mật khẩu mới</label>
              <input type="password" class="form-control" id="confirm_password"
                name="confirm_password" minlength="6" autocomplete="new-password" required>
            </div>

            <button type="submit" class="btn btn-primary">Đổi mật khẩu</button>
          </form>
        </div>
      </div>
    </div>

  </div>
</div>

<?php
require_once '/var/www/src/includes/admin/footer.php';
$conn->close();
