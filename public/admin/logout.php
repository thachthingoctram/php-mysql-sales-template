<?php
require_once '/var/www/src/config/auth.php';

// Chỉ đăng xuất bằng POST có CSRF token để tránh bị đăng xuất qua link giả
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !auth_csrf_valid()) {
  header('Location: /admin/');
  exit;
}

auth_logout();

header('Location: /admin/login.php?logged_out=1');
exit;
