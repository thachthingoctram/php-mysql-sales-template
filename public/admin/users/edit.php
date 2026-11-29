<?php
require_once '/var/www/src/config/auth.php';
require_permission('users.manage');
require_once '/var/www/src/includes/admin/user-helpers.php';

$pageTitle = 'Sửa tài khoản';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
  $_SESSION['user_message'] = 'Mã tài khoản không hợp lệ.';
  header('Location: /admin/users/');
  exit;
}

$stmt = $conn->prepare("
    SELECT u.UserID, u.FullName, u.Email, u.RoleID, u.EmployeeID, u.IsActive, r.RoleCode
    FROM users u
    INNER JOIN roles r ON r.RoleID = u.RoleID
    WHERE u.UserID = ?
");
$stmt->bind_param('i', $id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
  $_SESSION['user_message'] = 'Không tìm thấy tài khoản.';
  header('Location: /admin/users/');
  exit;
}

// Người không phải admin không được sửa tài khoản admin
if ($user['RoleCode'] === AUTH_ADMIN_ROLE && !is_admin_role()) {
  auth_forbidden();
}

$isEdit = true;
$isSelf = (int) $user['UserID'] === (int) auth_user()['UserID'];

$roles = user_assignable_roles($conn);
$employees = user_employees($conn);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Tự sửa chính mình: giữ nguyên vai trò và trạng thái
  // (tránh tự khóa hoặc tự hạ quyền làm mất tài khoản quản trị)
  if ($isSelf) {
    $_POST['role_id'] = $user['RoleID'];
    $_POST['is_active'] = '1';
  }

  [$data, $error] = user_read_form($conn, $roles, true, (int) $id);
  $user = array_merge($user, $data);

  if ($error === '') {
    $stmt = $conn->prepare("
            UPDATE users
            SET FullName = ?, Email = ?, RoleID = ?, EmployeeID = ?, IsActive = ?
            WHERE UserID = ?
        ");
    $stmt->bind_param(
      'ssiiii',
      $data['FullName'],
      $data['Email'],
      $data['RoleID'],
      $data['EmployeeID'],
      $data['IsActive'],
      $id
    );
    $stmt->execute();
    $stmt->close();

    if ($data['Password'] !== '') {
      $hash = password_hash($data['Password'], PASSWORD_DEFAULT);
      $stmt = $conn->prepare('UPDATE users SET PasswordHash = ? WHERE UserID = ?');
      $stmt->bind_param('si', $hash, $id);
      $stmt->execute();
      $stmt->close();
    }

    $_SESSION['user_message'] = 'Đã cập nhật tài khoản ' . $data['Email'] . '.';
    header('Location: /admin/users/');
    exit;
  }
}

require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';
?>

<div class="container my-4">
  <div class="card border-0 shadow-sm mx-auto" style="max-width: 720px;">
    <div class="card-header bg-primary text-white">
      <h4 class="mb-0">Sửa tài khoản #<?= (int) $id ?></h4>
    </div>
    <div class="card-body">
      <?php if ($error !== ''): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="POST" action="/admin/users/edit.php?id=<?= (int) $id ?>">
        <?php require '/var/www/src/includes/admin/user-form.php'; ?>

        <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
        <a href="/admin/users/" class="btn btn-secondary">Quay lại</a>
      </form>
    </div>
  </div>
</div>

<?php
require_once '/var/www/src/includes/admin/footer.php';
$conn->close();
