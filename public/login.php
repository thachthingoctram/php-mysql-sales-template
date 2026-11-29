<?php

require_once '/var/www/src/config/session.php';
require_once '/var/www/src/config/database.php';
require_once '/var/www/src/config/auth.php';

$pageTitle = 'Đăng nhập';

if (isset($_SESSION['customer_id'])) {
  header('Location: /');
  exit;
}

$email = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  $email =
    trim($_POST['email'] ?? '');

  $password =
    $_POST['password'] ?? '';

  if ($email === '' || $password === '') {

    $errorMessage =
      'Vui lòng nhập email và mật khẩu.';
  } elseif (!filter_var(
    $email,
    FILTER_VALIDATE_EMAIL
  )) {

    $errorMessage =
      'Email không hợp lệ.';
  } elseif (auth_is_staff_email($email)) {

    /*
     * Email thuộc tài khoản nhân viên (admin / bán hàng / kho):
     * đăng nhập vào trang quản trị theo đúng vai trò.
     */
    $errorMessage =
      auth_attempt($email, $password) ?? '';

    if ($errorMessage === '') {
      header('Location: /admin/');
      exit;
    }
  } else {

    $sql = "
            SELECT
                CustomerID,
                CustomerName,
                Email,
                PasswordHash
            FROM customers
            WHERE Email = ?
        ";

    $stmt =
      $conn->prepare($sql);

    $stmt->bind_param(
      's',
      $email
    );

    $stmt->execute();

    $result =
      $stmt->get_result();

    $customer =
      $result->fetch_assoc();

    $result->free();
    $stmt->close();

    if (
      $customer
      && !empty($customer['PasswordHash'])
      && password_verify(
        $password,
        $customer['PasswordHash']
      )
    ) {

      session_regenerate_id(true);

      $_SESSION['customer_id'] =
        (int) $customer['CustomerID'];

      $_SESSION['customer_name'] =
        $customer['CustomerName'];

      header('Location: /');
      exit;
    } else {

      $errorMessage =
        'Email hoặc mật khẩu không đúng.';
    }
  }
}

require_once '/var/www/src/includes/frontend/header.php';
require_once '/var/www/src/includes/frontend/navbar.php';

?>

<div class="container py-4">

  <div class="row justify-content-center">

    <div class="col-md-7 col-lg-5">
      <div class="card auth-card">
        <div class="card-body p-4 p-md-5">
          <div class="auth-icon">👋</div>

          <h1 class="h3 mb-1 text-center">
            Đăng nhập
          </h1>
          <p class="text-secondary text-center mb-4">Chào mừng bạn quay lại Sales Store</p>

          <?php if (isset($_GET['registered'])): ?>

            <div class="alert alert-success">
              Đăng ký thành công.
              Bạn có thể đăng nhập.
            </div>

          <?php endif; ?>

          <?php if ($errorMessage !== ''): ?>

            <div class="alert alert-danger">
              <?= htmlspecialchars($errorMessage) ?>
            </div>

          <?php endif; ?>

          <form method="post">

            <div class="mb-3">

              <label
                for="email"
                class="form-label">
                Email
              </label>

              <input
                type="email"
                class="form-control"
                id="email"
                name="email"
                value="<?= htmlspecialchars($email) ?>"
                required>

            </div>

            <div class="mb-3">

              <label
                for="password"
                class="form-label">
                Mật khẩu
              </label>

              <input
                type="password"
                class="form-control"
                id="password"
                name="password"
                required>

            </div>

            <button
              type="submit"
              class="btn btn-primary w-100 py-2">
              Đăng nhập
            </button>

          </form>
        </div>
      </div>

    </div>

  </div>

</div>

<?php

require_once '/var/www/src/includes/frontend/footer.php';

$conn->close();
