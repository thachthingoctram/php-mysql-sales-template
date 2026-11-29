<?php
require_once '/var/www/src/config/auth.php';
require_permission('users.manage');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: /admin/users/');
  exit;
}

$id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);

if (!$id || $id < 1 || !auth_csrf_valid()) {
  $_SESSION['user_message'] = 'Yêu cầu không hợp lệ.';
  header('Location: /admin/users/');
  exit;
}

if ($id === (int) auth_user()['UserID']) {
  $_SESSION['user_message'] = 'Bạn không thể xóa tài khoản đang đăng nhập.';
  header('Location: /admin/users/');
  exit;
}

$stmt = $conn->prepare("
    SELECT r.RoleCode
    FROM users u
    INNER JOIN roles r ON r.RoleID = u.RoleID
    WHERE u.UserID = ?
");
$stmt->bind_param('i', $id);
$stmt->execute();
$target = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$target) {
  $_SESSION['user_message'] = 'Không tìm thấy tài khoản.';
  header('Location: /admin/users/');
  exit;
}

if ($target['RoleCode'] === AUTH_ADMIN_ROLE && !is_admin_role()) {
  auth_forbidden();
}

$stmt = $conn->prepare('DELETE FROM users WHERE UserID = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->close();
$conn->close();

$_SESSION['user_message'] = 'Đã xóa tài khoản.';
header('Location: /admin/users/');
exit;
