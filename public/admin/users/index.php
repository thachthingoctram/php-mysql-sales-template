<?php
require_once '/var/www/src/config/auth.php';
require_permission('users.manage');

$pageTitle = 'Quản lý tài khoản';

$h = fn($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');

$message = $_SESSION['user_message'] ?? '';
unset($_SESSION['user_message']);

$keyword = trim($_GET['keyword'] ?? '');
$roleFilter = (int) ($_GET['role_id'] ?? 0);

$sql = "
    SELECT
        u.UserID, u.FullName, u.Email, u.IsActive, u.LastLoginAt,
        r.RoleID, r.RoleCode, r.RoleName,
        CONCAT(e.LastName, ' ', e.FirstName) AS EmployeeName
    FROM users u
    INNER JOIN roles r ON r.RoleID = u.RoleID
    LEFT JOIN employees e ON e.EmployeeID = u.EmployeeID
    WHERE (? = '' OR u.FullName LIKE ? OR u.Email LIKE ?)
      AND (? = 0 OR u.RoleID = ?)
    ORDER BY u.UserID
";

$search = '%' . $keyword . '%';
$stmt = $conn->prepare($sql);
$stmt->bind_param('sssii', $keyword, $search, $search, $roleFilter, $roleFilter);
$stmt->execute();
$users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$roles = $conn->query('SELECT RoleID, RoleName FROM roles ORDER BY RoleID')
  ->fetch_all(MYSQLI_ASSOC);

$currentUserID = (int) auth_user()['UserID'];

require_once '/var/www/src/includes/admin/header.php';
require_once '/var/www/src/includes/admin/navbar.php';
?>

<div class="container mt-4 mb-5">

  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <h2 class="mb-0">Quản lý tài khoản</h2>

    <div class="d-flex gap-2">
      <?php if (is_admin_role()): ?>
        <a href="/admin/roles/" class="btn btn-outline-primary">Phân quyền vai trò</a>
      <?php endif; ?>
      <a href="/admin/users/create.php" class="btn btn-primary">Thêm tài khoản</a>
    </div>
  </div>

  <?php if ($message !== ''): ?>
    <div class="alert alert-info alert-dismissible fade show">
      <?= $h($message) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
    </div>
  <?php endif; ?>

  <div class="card border-0 shadow-sm">
    <div class="card-body">

      <form method="GET" action="/admin/users/" class="row g-2 mb-4">
        <div class="col-md-5">
          <input type="text" name="keyword" class="form-control"
            placeholder="Tìm theo tên hoặc email..." value="<?= $h($keyword) ?>">
        </div>
        <div class="col-md-3">
          <select name="role_id" class="form-select">
            <option value="0">-- Tất cả vai trò --</option>
            <?php foreach ($roles as $role): ?>
              <option value="<?= (int) $role['RoleID'] ?>"
                <?= (int) $role['RoleID'] === $roleFilter ? 'selected' : '' ?>>
                <?= $h($role['RoleName']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-auto">
          <button type="submit" class="btn btn-primary">Lọc</button>
          <a href="/admin/users/" class="btn btn-outline-secondary">Làm mới</a>
        </div>
      </form>

      <div class="table-responsive">
        <table class="table table-bordered table-striped align-middle mb-0">
          <thead class="table-dark">
            <tr>
              <th>ID</th>
              <th>Họ tên</th>
              <th>Email</th>
              <th>Vai trò</th>
              <th>Nhân viên</th>
              <th>Trạng thái</th>
              <th>Đăng nhập gần nhất</th>
              <th style="width: 150px;">Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$users): ?>
              <tr>
                <td colspan="8" class="text-center text-muted py-4">Không có tài khoản.</td>
              </tr>
            <?php endif; ?>

            <?php foreach ($users as $u): ?>
              <?php
              $isSelf = (int) $u['UserID'] === $currentUserID;
              // Chỉ admin mới được sửa / xóa tài khoản admin
              $canTouch = is_admin_role() || $u['RoleCode'] !== AUTH_ADMIN_ROLE;
              ?>
              <tr>
                <td><?= (int) $u['UserID'] ?></td>
                <td>
                  <?= $h($u['FullName']) ?>
                  <?php if ($isSelf): ?>
                    <span class="badge bg-secondary">Bạn</span>
                  <?php endif; ?>
                </td>
                <td><?= $h($u['Email']) ?></td>
                <td>
                  <span class="badge <?= $u['RoleCode'] === AUTH_ADMIN_ROLE ? 'bg-danger' : 'bg-primary' ?>">
                    <?= $h($u['RoleName']) ?>
                  </span>
                </td>
                <td><?= $h($u['EmployeeName'] ?? '—') ?></td>
                <td>
                  <?php if ((int) $u['IsActive']): ?>
                    <span class="badge bg-success">Hoạt động</span>
                  <?php else: ?>
                    <span class="badge bg-secondary">Đã khóa</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?= $u['LastLoginAt'] ? $h(date('d/m/Y H:i', strtotime($u['LastLoginAt']))) : '—' ?>
                </td>
                <td>
                  <?php if ($canTouch): ?>
                    <a href="/admin/users/edit.php?id=<?= (int) $u['UserID'] ?>"
                      class="btn btn-sm btn-warning">Sửa</a>

                    <?php if (!$isSelf): ?>
                      <form method="POST" action="/admin/users/delete.php" class="d-inline"
                        onsubmit="return confirm('Xóa tài khoản này?');">
                        <?= auth_csrf_field() ?>
                        <input type="hidden" name="user_id" value="<?= (int) $u['UserID'] ?>">
                        <button type="submit" class="btn btn-sm btn-danger">Xóa</button>
                      </form>
                    <?php endif; ?>
                  <?php else: ?>
                    <span class="text-muted small">Không có quyền</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

    </div>
  </div>
</div>

<?php
require_once '/var/www/src/includes/admin/footer.php';
$conn->close();
