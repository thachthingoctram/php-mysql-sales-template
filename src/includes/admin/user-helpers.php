<?php

/*
 * Hàm dùng chung cho các trang /admin/users/
 */

/**
 * Vai trò mà người dùng hiện tại được phép gán.
 * Chỉ quản trị viên mới gán được vai trò "admin".
 */
function user_assignable_roles(mysqli $conn): array
{
  $roles = $conn->query(
    'SELECT RoleID, RoleCode, RoleName FROM roles ORDER BY RoleID'
  )->fetch_all(MYSQLI_ASSOC);

  if (!is_admin_role()) {
    $roles = array_values(array_filter(
      $roles,
      fn($r) => $r['RoleCode'] !== AUTH_ADMIN_ROLE
    ));
  }

  return $roles;
}

function user_employees(mysqli $conn): array
{
  return $conn->query(
    'SELECT EmployeeID, LastName, FirstName FROM employees ORDER BY LastName, FirstName'
  )->fetch_all(MYSQLI_ASSOC);
}

/**
 * Đọc & kiểm tra dữ liệu form. Trả về [$data, $error].
 */
function user_read_form(
  mysqli $conn,
  array $roles,
  bool $isEdit,
  int $editingUserID = 0
): array {
  $data = [
    'FullName'   => trim($_POST['full_name'] ?? ''),
    'Email'      => trim($_POST['email'] ?? ''),
    'Password'   => (string) ($_POST['password'] ?? ''),
    'RoleID'     => (int) ($_POST['role_id'] ?? 0),
    'EmployeeID' => ($_POST['employee_id'] ?? '') === ''
      ? null
      : (int) $_POST['employee_id'],
    'IsActive'   => isset($_POST['is_active']) ? 1 : 0,
  ];

  if (!auth_csrf_valid()) {
    return [$data, 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang.'];
  }

  if ($data['FullName'] === '' || mb_strlen($data['FullName']) > 100) {
    return [$data, 'Họ và tên không được để trống (tối đa 100 ký tự).'];
  }

  if (!filter_var($data['Email'], FILTER_VALIDATE_EMAIL)) {
    return [$data, 'Email không hợp lệ.'];
  }

  if (!$isEdit || $data['Password'] !== '') {
    if (strlen($data['Password']) < 6) {
      return [$data, 'Mật khẩu phải có ít nhất 6 ký tự.'];
    }
  }

  $roleIDs = array_map(fn($r) => (int) $r['RoleID'], $roles);

  if (!in_array($data['RoleID'], $roleIDs, true)) {
    return [$data, 'Vai trò không hợp lệ.'];
  }

  if ($data['EmployeeID'] !== null) {
    $stmt = $conn->prepare('SELECT 1 FROM employees WHERE EmployeeID = ?');
    $stmt->bind_param('i', $data['EmployeeID']);
    $stmt->execute();
    $exists = $stmt->get_result()->fetch_row();
    $stmt->close();

    if (!$exists) {
      return [$data, 'Nhân viên liên kết không tồn tại.'];
    }
  }

  $stmt = $conn->prepare('SELECT UserID FROM users WHERE Email = ? AND UserID <> ?');
  $stmt->bind_param('si', $data['Email'], $editingUserID);
  $stmt->execute();
  $duplicate = $stmt->get_result()->fetch_row();
  $stmt->close();

  if ($duplicate) {
    return [$data, 'Email này đã được dùng cho tài khoản khác.'];
  }

  return [$data, ''];
}
