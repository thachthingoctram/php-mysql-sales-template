<?php

/*
 * Dùng chung cho /admin/users/create.php và edit.php
 *
 * Biến cần có:
 *   $user      array  FullName, Email, RoleID, EmployeeID, IsActive
 *   $roles     array  danh sách vai trò được phép chọn
 *   $employees array  danh sách nhân viên
 *   $isEdit    bool
 *   $isSelf    bool   đang sửa chính mình
 */

$h = fn($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
?>

<?= auth_csrf_field() ?>

<div class="mb-3">
  <label for="full_name" class="form-label">
    Họ và tên <span class="text-danger">*</span>
  </label>
  <input type="text" class="form-control" id="full_name" name="full_name"
    maxlength="100" value="<?= $h($user['FullName']) ?>" required>
</div>

<div class="mb-3">
  <label for="email" class="form-label">
    Email đăng nhập <span class="text-danger">*</span>
  </label>
  <input type="email" class="form-control" id="email" name="email"
    maxlength="255" value="<?= $h($user['Email']) ?>" required>
</div>

<div class="mb-3">
  <label for="password" class="form-label">
    Mật khẩu
    <?php if ($isEdit): ?>
      <small class="text-secondary">(để trống nếu không đổi)</small>
    <?php else: ?>
      <span class="text-danger">*</span>
    <?php endif; ?>
  </label>
  <input type="password" class="form-control" id="password" name="password"
    minlength="6" autocomplete="new-password" <?= $isEdit ? '' : 'required' ?>>
  <div class="form-text">Tối thiểu 6 ký tự.</div>
</div>

<div class="mb-3">
  <label for="role_id" class="form-label">
    Vai trò <span class="text-danger">*</span>
  </label>
  <select class="form-select" id="role_id" name="role_id" required
    <?= $isSelf ? 'disabled' : '' ?>>
    <?php foreach ($roles as $role): ?>
      <option value="<?= (int) $role['RoleID'] ?>"
        <?= (int) $role['RoleID'] === (int) $user['RoleID'] ? 'selected' : '' ?>>
        <?= $h($role['RoleName']) ?>
      </option>
    <?php endforeach; ?>
  </select>
  <?php if ($isSelf): ?>
    <div class="form-text">Bạn không thể tự đổi vai trò của chính mình.</div>
  <?php endif; ?>
</div>

<div class="mb-3">
  <label for="employee_id" class="form-label">Liên kết nhân viên</label>
  <select class="form-select" id="employee_id" name="employee_id">
    <option value="">-- Không liên kết --</option>
    <?php foreach ($employees as $emp): ?>
      <option value="<?= (int) $emp['EmployeeID'] ?>"
        <?= (int) $emp['EmployeeID'] === (int) ($user['EmployeeID'] ?? 0) ? 'selected' : '' ?>>
        <?= $h($emp['LastName'] . ' ' . $emp['FirstName']) ?>
      </option>
    <?php endforeach; ?>
  </select>
</div>

<div class="form-check form-switch mb-4">
  <input class="form-check-input" type="checkbox" role="switch"
    id="is_active" name="is_active" value="1"
    <?= (int) $user['IsActive'] ? 'checked' : '' ?>
    <?= $isSelf ? 'disabled' : '' ?>>
  <label class="form-check-label" for="is_active">Đang hoạt động</label>
</div>
