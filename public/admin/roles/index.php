<?php
require_once '/var/www/src/config/auth.php';
require_admin();

$pageTitle = 'Phân quyền vai trò';

$h = fn($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');

$roles = $conn->query("
    SELECT r.RoleID, r.RoleCode, r.RoleName, r.Description,
           (SELECT COUNT(*) FROM users u WHERE u.RoleID = r.RoleID) AS UserCount
    FROM roles r
    ORDER BY r.RoleID
")->fetch_all(MYSQLI_ASSOC);

$permissions = $conn->query("
    SELECT PermissionID, PermissionCode, PermissionName, ModuleName
    FROM permissions
    ORDER BY SortOrder, PermissionID
")->fetch_all(MYSQLI_ASSOC);

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!auth_csrf_valid()) {
    $error = 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang.';
  } else {
    $validPermissionIDs = array_map(fn($p) => (int) $p['PermissionID'], $permissions);
    $posted = $_POST['perm'] ?? [];

    try {
      $conn->begin_transaction();

      $del = $conn->prepare('DELETE FROM role_permissions WHERE RoleID = ?');
      $ins = $conn->prepare('INSERT INTO role_permissions (RoleID, PermissionID) VALUES (?, ?)');

      foreach ($roles as $role) {
        // Vai trò admin luôn toàn quyền, không cho chỉnh
        if ($role['RoleCode'] === AUTH_ADMIN_ROLE) {
          continue;
        }

        $roleID = (int) $role['RoleID'];

        $del->bind_param('i', $roleID);
        $del->execute();

        $selected = is_array($posted[$roleID] ?? null) ? $posted[$roleID] : [];

        foreach ($selected as $permissionID) {
          $permissionID = (int) $permissionID;

          if (!in_array($permissionID, $validPermissionIDs, true)) {
            continue;
          }

          $ins->bind_param('ii', $roleID, $permissionID);
          $ins->execute();
        }
      }

      $del->close();
      $ins->close();
      $conn->commit();

      $_SESSION['role_message'] = 'Đã lưu phân quyền.';
      header('Location: /admin/roles/');
      exit;
    } catch (Throwable $e) {
      $conn->rollback();
      $error = 'Không thể lưu phân quyền. Vui lòng thử lại.';
    }
  }
}

$message = $_SESSION['role_message'] ?? '';
unset($_SESSION['role_message']);

// Quyền hiện tại của từng vai trò: [RoleID][PermissionID] = true
$granted = [];
$result = $conn->query('SELECT RoleID, PermissionID FROM role_permissions');

while ($row = $result->fetch_assoc()) {
  $granted[(int) $row['RoleID']][(int) $row['PermissionID']] = true;
}

require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';
?>

<div class="container mt-4 mb-5">

  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
      <h2 class="mb-1">Phân quyền vai trò</h2>
      <p class="text-secondary mb-0">
        Tích chọn quyền cho từng vai trò. Thay đổi có hiệu lực ngay ở lần tải trang tiếp theo của người dùng.
      </p>
    </div>
    <a href="/admin/users/" class="btn btn-outline-primary">Quản lý tài khoản</a>
  </div>

  <?php if ($message !== ''): ?>
    <div class="alert alert-success"><?= $h($message) ?></div>
  <?php endif; ?>

  <?php if ($error !== ''): ?>
    <div class="alert alert-danger"><?= $h($error) ?></div>
  <?php endif; ?>

  <form method="POST" action="/admin/roles/">
    <?= auth_csrf_field() ?>

    <div class="card border-0 shadow-sm">
      <div class="table-responsive">
        <table class="table table-bordered align-middle mb-0">
          <thead class="table-dark">
            <tr>
              <th>Chức năng</th>
              <th>Quyền</th>
              <?php foreach ($roles as $role): ?>
                <th class="text-center" style="min-width: 140px;">
                  <?= $h($role['RoleName']) ?><br>
                  <small class="fw-normal opacity-75">
                    <?= (int) $role['UserCount'] ?> tài khoản
                  </small>
                </th>
              <?php endforeach; ?>
            </tr>
          </thead>
          <tbody>
            <?php $lastModule = null; ?>
            <?php foreach ($permissions as $perm): ?>
              <tr>
                <td class="fw-semibold">
                  <?= $perm['ModuleName'] !== $lastModule ? $h($perm['ModuleName']) : '' ?>
                  <?php $lastModule = $perm['ModuleName']; ?>
                </td>
                <td>
                  <?= $h($perm['PermissionName']) ?><br>
                  <code class="small"><?= $h($perm['PermissionCode']) ?></code>
                </td>
                <?php foreach ($roles as $role): ?>
                  <?php
                  $roleID = (int) $role['RoleID'];
                  $permID = (int) $perm['PermissionID'];
                  $isAdminRole = $role['RoleCode'] === AUTH_ADMIN_ROLE;
                  ?>
                  <td class="text-center">
                    <input
                      class="form-check-input"
                      type="checkbox"
                      name="perm[<?= $roleID ?>][]"
                      value="<?= $permID ?>"
                      aria-label="<?= $h($role['RoleName'] . ' - ' . $perm['PermissionName']) ?>"
                      <?= $isAdminRole || isset($granted[$roleID][$permID]) ? 'checked' : '' ?>
                      <?= $isAdminRole ? 'disabled' : '' ?>>
                  </td>
                <?php endforeach; ?>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mt-3">
      <small class="text-secondary">
        Vai trò <strong>Quản trị viên</strong> luôn có toàn quyền và không thể chỉnh sửa.
      </small>
      <button type="submit" class="btn btn-primary">Lưu phân quyền</button>
    </div>
  </form>
</div>

<?php
require_once '/var/www/src/includes/admin/footer.php';
$conn->close();
