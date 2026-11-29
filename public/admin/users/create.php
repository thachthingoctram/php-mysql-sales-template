<?php
require_once '/var/www/src/config/auth.php';
require_permission('users.manage');
require_once '/var/www/src/includes/admin/user-helpers.php';

$pageTitle = 'Thêm tài khoản';

$roles = user_assignable_roles($conn);
$employees = user_employees($conn);

$user = [
  'FullName'   => '',
  'Email'      => '',
  'RoleID'     => 0,
  'EmployeeID' => null,
  'IsActive'   => 1,
];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  [$data, $error] = user_read_form($conn, $roles, false);
  $user = array_merge($user, $data);

  if ($error === '') {
    $hash = password_hash($data['Password'], PASSWORD_DEFAULT);

    $stmt = $conn->prepare("
            INSERT INTO users (FullName, Email, PasswordHash, RoleID, EmployeeID, IsActive)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
    $stmt->bind_param(
      'sssiii',
      $data['FullName'],
      $data['Email'],
      $hash,
      $data['RoleID'],
      $data['EmployeeID'],
      $data['IsActive']
    );
    $stmt->execute();
    $stmt->close();

    $_SESSION['user_message'] = 'Đã tạo tài khoản ' . $data['Email'] . '.';
    header('Location: /admin/users/');
    exit;
  }
}

$isEdit = false;
$isSelf = false;

require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';
?>

<div class="container my-4">
  <div class="card border-0 shadow-sm mx-auto" style="max-width: 720px;">
    <div class="card-header bg-primary text-white">
      <h4 class="mb-0">Thêm tài khoản</h4>
    </div>
    <div class="card-body">
      <?php if ($error !== ''): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="POST" action="/admin/users/create.php">
        <?php require '/var/www/src/includes/admin/user-form.php'; ?>

        <button type="submit" class="btn btn-primary">Tạo tài khoản</button>
        <a href="/admin/users/" class="btn btn-secondary">Quay lại</a>
      </form>
    </div>
  </div>
</div>

<?php
require_once '/var/www/src/includes/admin/footer.php';
$conn->close();
