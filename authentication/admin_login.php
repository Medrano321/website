<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/login_handler.php';
if (($u = current_user()) && ('admin' === 'student' ? $u['role'] === 'student' : in_array($u['role'], ADMIN_ROLES, true)))
    redirect('admin/dashboard.php');
$error = handle_login('admin');
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Registrar Staff Login | <?= APP_NAME ?></title><link rel="icon" href="<?= url('assets/images/logo.png') ?>">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>"></head><body>
<div class="login-wrap"><div class="login-box">
  <img src="<?= url('assets/images/logo.png') ?>" alt="logo">
  <h2 style="margin:8px 0 2px"><?= APP_NAME ?></h2><p style="color:var(--muted);margin-top:0">Registrar Staff Login</p>
  <?= flash_render() ?>
  <?php if ($error) echo '<div class="alert alert-error">' . e($error) . '</div>'; ?>
  <form method="post" autocomplete="off"><?= csrf_field() ?>
    <label>Username</label><input type="text" name="username" required autofocus>
    <label style="margin-top:10px">Password</label><input type="password" name="password" required>
    <button class="btn">Log In</button>
  </form>
  <p style="margin-top:16px;font-size:.85rem"><a href="../index.php">&larr; Back to website</a></p>
</div></div></body></html>
