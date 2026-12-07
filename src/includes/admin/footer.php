<?php
/* Footer admin — cùng kiểu với footer trang khách hàng (store-footer) */
$footerCan = function (string $perm): bool {
  return function_exists('can') && function_exists('auth_user') && auth_user() && can($perm);
};
?>
<footer class="app-footer store-footer admin-footer pt-5 pb-3">

  <div class="container">

    <div class="row g-4">

      <div class="col-md-5">
        <div class="d-flex align-items-center gap-2 mb-3">
          <span class="brand-logo">🛍️</span>
          <span class="h5 mb-0 text-white">Sales Admin</span>
        </div>
        <p class="mb-0 opacity-75">
          Trang quản trị hệ thống bán hàng — quản lý sản phẩm, đơn hàng,
          khách hàng và vận chuyển.
        </p>
      </div>

      <div class="col-6 col-md-3">
        <div class="footer-title">Quản lý</div>
        <ul class="list-unstyled mb-0 d-grid gap-2">
          <li><a href="/admin/">Trang chủ quản trị</a></li>
          <?php if ($footerCan('orders.view')): ?>
            <li><a href="/admin/orders/">Đơn hàng</a></li>
          <?php endif; ?>
          <?php if ($footerCan('products.view')): ?>
            <li><a href="/admin/products/">Sản phẩm</a></li>
          <?php endif; ?>
        </ul>
      </div>

      <div class="col-6 col-md-4">
        <div class="footer-title">Liên kết</div>
        <ul class="list-unstyled mb-0 d-grid gap-2">
          <li><a href="/" target="_blank" rel="noopener">Xem cửa hàng</a></li>
          <li><a href="/admin/profile.php">Tài khoản của tôi</a></li>
        </ul>
      </div>

    </div>

    <div class="footer-bottom mt-4 pt-3 text-center small opacity-75">
      © <?= date('Y') ?> Hệ thống quản lý bán hàng
    </div>

  </div>

</footer>

</body>

</html>