<?php
require_once '/var/www/src/config/auth.php';

$pageTitle = 'Đăng nhập quản trị';
$bodyClass = 'auth-page';

$redirect = auth_safe_redirect($_GET['redirect'] ?? $_POST['redirect'] ?? '');

if (auth_check()) {
  header('Location: ' . $redirect);
  exit;
}

$email = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = trim($_POST['email'] ?? '');
  $password = (string) ($_POST['password'] ?? '');

  if (!auth_csrf_valid()) {
    $errorMessage = 'Phiên làm việc đã hết hạn. Vui lòng thử lại.';
  } elseif ($email === '' || $password === '') {
    $errorMessage = 'Vui lòng nhập email và mật khẩu.';
  } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errorMessage = 'Email không hợp lệ.';
  } else {
    $errorMessage = auth_attempt($email, $password) ?? '';

    if ($errorMessage === '') {
      header('Location: ' . $redirect);
      exit;
    }
  }
}

require_once '/var/www/src/includes/admin/header.php';
?>

<div class="container py-5 my-auto">
  <div class="row justify-content-center">
    <div class="col-md-7 col-lg-5 col-xl-4">
      <div class="card auth-card">
        <div class="card-body p-4 p-md-5">

          <div class="auth-icon">🛍️</div>
          <h2 class="h4 fw-bold mb-1 text-center">Đăng nhập <span class="text-gradient">quản trị</span></h2>
          <p class="text-secondary mb-4 text-center">Dành cho nhân viên cửa hàng</p>

          <?php if (isset($_GET['logged_out'])): ?>
            <div class="alert alert-success">Bạn đã đăng xuất.</div>
          <?php endif; ?>

          <?php if ($errorMessage !== ''): ?>
            <div class="alert alert-danger">
              <?= htmlspecialchars($errorMessage) ?>
            </div>
          <?php endif; ?>

          <form method="post" action="/admin/login.php">
            <?= auth_csrf_field() ?>
            <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">

            <div class="mb-3">
              <label for="email" class="form-label">Email</label>
              <input
                type="email"
                class="form-control"
                id="email"
                name="email"
                value="<?= htmlspecialchars($email) ?>"
                autocomplete="username"
                required
                autofocus>
            </div>

            <div class="mb-4">
              <label for="password" class="form-label">Mật khẩu</label>
              <input
                type="password"
                class="form-control"
                id="password"
                name="password"
                autocomplete="current-password"
                required>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2">
              <i class="bi bi-box-arrow-in-right me-1"></i> Đăng nhập
            </button>
          </form>

          <div class="text-center mt-4">
            <a href="/" class="text-decoration-none">← Về cửa hàng</a>
          </div>

        </div>
      </div>
    </div>
  </div>
</div>

<?php
require_once '/var/www/src/includes/admin/footer.php';
$conn->close();
