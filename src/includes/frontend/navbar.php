<?php

$cartCount = array_sum(
  $_SESSION['cart'] ?? []
);
$isLoggedIn = isset($_SESSION['customer_id']);

$customerName =
  $_SESSION['customer_name'] ?? '';

$navPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$isHome = $navPath === '/' || $navPath === '/index.php';
$isProducts = str_starts_with($navPath, '/products') || str_starts_with($navPath, '/product-detail');

?>

<nav class="navbar navbar-expand-lg store-navbar">

  <div class="container">

    <a class="navbar-brand" href="/">
      <span class="brand-logo">🛍️</span>
      <span>Sales <span class="text-gradient">Store</span></span>
    </a>

    <button
      class="navbar-toggler border-0"
      type="button"
      data-bs-toggle="collapse"
      data-bs-target="#storeNavbar"
      aria-label="Mở menu">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="storeNavbar">

      <ul class="navbar-nav ms-lg-4 me-auto">
        <li class="nav-item">
          <a class="nav-link<?= $isHome ? ' active' : '' ?>" href="/">
            <i class="bi bi-house-door me-1"></i>Trang chủ
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link<?= $isProducts ? ' active' : '' ?>" href="/products.php">
            <i class="bi bi-grid me-1"></i>Sản phẩm
          </a>
        </li>
      </ul>

      <div class="d-flex flex-wrap align-items-center gap-2 mt-3 mt-lg-0">

        <a class="btn btn-soft btn-sm cart-btn" href="/cart.php">
          <i class="bi bi-bag-heart me-1"></i>Giỏ hàng
          <?php if ((int) $cartCount > 0): ?>
            <span class="cart-count"><?= (int) $cartCount ?></span>
          <?php endif; ?>
        </a>

        <?php if ($isLoggedIn): ?>

          <span class="d-inline-flex align-items-center gap-2 px-2 fw-semibold">
            <span class="nav-avatar">
              <?= htmlspecialchars(mb_strtoupper(mb_substr($customerName, 0, 1))) ?>
            </span>
            <?= htmlspecialchars($customerName) ?>
          </span>

          <a class="btn btn-outline-secondary btn-sm" href="/logout.php">
            <i class="bi bi-box-arrow-right me-1"></i>Đăng xuất
          </a>

        <?php else: ?>

          <a class="btn btn-outline-primary btn-sm" href="/register.php">
            Đăng ký
          </a>

          <a class="btn btn-primary btn-sm" href="/login.php">
            <i class="bi bi-person me-1"></i>Đăng nhập
          </a>

        <?php endif; ?>

      </div>

    </div>

  </div>

</nav>