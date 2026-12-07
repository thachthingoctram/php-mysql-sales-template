<?php
/*
 * Menu chỉ hiển thị các mục mà người dùng có quyền xem.
 * (Ẩn menu chỉ là giao diện; mỗi trang vẫn tự kiểm tra quyền.)
 */
require_once '/var/www/src/config/auth.php';

$navUser = auth_user();
$navPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

$navItems = [
  ['href' => '/admin/index.php',   'label' => 'Trang chủ', 'icon' => 'speedometer2',          'perm' => 'dashboard.view',  'match' => '/admin/index.php'],
  ['href' => '/admin/categories/', 'label' => 'Danh mục', 'icon' => 'tags',           'perm' => 'categories.view', 'match' => '/admin/categories/'],
  ['href' => '/admin/products/',   'label' => 'Sản phẩm', 'icon' => 'box-seam',           'perm' => 'products.view',   'match' => '/admin/products/'],
  ['href' => '/admin/customer/',   'label' => 'Khách hàng', 'icon' => 'people', 'perm' => 'customers.view',  'match' => '/admin/customer/'],
  ['href' => '/admin/orders/',     'label' => 'Đơn hàng', 'icon' => 'receipt',           'perm' => 'orders.view',     'match' => '/admin/orders/'],
  ['href' => '/admin/shippers/',   'label' => 'Vận chuyển', 'icon' => 'truck',         'perm' => 'shippers.view',   'match' => '/admin/shippers/'],
  ['href' => '/admin/users/',      'label' => 'Tài khoản', 'icon' => 'person-gear',          'perm' => 'users.manage',    'match' => '/admin/users/'],
];
?>
<nav class="navbar navbar-expand-xl store-navbar admin-navbar">
  <div class="container-fluid px-3 px-xxl-4">
    <a class="navbar-brand" href="/admin/">
      <span class="brand-logo">🛍️</span>
      <span>Sales <span class="text-gradient">Admin</span></span>
    </a>

    <button
      class="navbar-toggler border-0"
      type="button"
      data-bs-toggle="collapse"
      data-bs-target="#mainNavbar"
      aria-label="Mở menu">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="mainNavbar">
      <ul class="navbar-nav mx-xl-auto">
        <?php foreach ($navItems as $item): ?>
          <?php if (can($item['perm'])): ?>
            <?php $active = str_starts_with($navPath, $item['match']); ?>
            <li class="nav-item">
              <a class="nav-link<?= $active ? ' active' : '' ?>" href="<?= $item['href'] ?>">
                <i class="bi bi-<?= $item['icon'] ?>"></i>
                <?= htmlspecialchars($item['label']) ?>
              </a>
            </li>
          <?php endif; ?>
        <?php endforeach; ?>

        <?php if (is_admin_role()): ?>
          <li class="nav-item">
            <a class="nav-link<?= str_starts_with($navPath, '/admin/roles/') ? ' active' : '' ?>"
              href="/admin/roles/">
              <i class="bi bi-shield-lock"></i>
              Phân quyền
            </a>
          </li>
        <?php endif; ?>
      </ul>

      <?php if ($navUser): ?>
        <div class="d-flex align-items-center gap-2 mt-3 mt-xl-0 flex-shrink-0">
          <a href="/admin/profile.php" class="nav-user" title="Tài khoản của tôi">
            <span class="nav-avatar"><?= htmlspecialchars(mb_strtoupper(mb_substr($navUser['FullName'], 0, 1))) ?></span>
            <span class="d-flex flex-column lh-sm">
              <span class="fw-semibold"><?= htmlspecialchars($navUser['FullName']) ?></span>
              <span class="nav-user-role"><?= htmlspecialchars($navUser['RoleName']) ?></span>
            </span>
          </a>

          <form method="POST" action="/admin/logout.php" class="m-0">
            <?= auth_csrf_field() ?>
            <button type="submit" class="btn btn-outline-secondary btn-sm nav-logout" title="Đăng xuất">
              <i class="bi bi-box-arrow-right"></i>
              <span class="logout-text">Đăng xuất</span>
            </button>
          </form>
        </div>
      <?php endif; ?>
    </div>
  </div>
</nav>