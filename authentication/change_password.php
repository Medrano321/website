<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
$u = current_user(); if (!$u) redirect('authentication/student_login.php');
$portal = $u['role'] === 'student' ? 'student' : 'admin'; $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $row = db()->prepare('SELECT password_hash FROM users WHERE id=?'); $row->execute([$u['id']]); $hash = $row->fetchColumn();
    $new = $_POST['new_password'] ?? '';
    if (!password_verify($_POST['current_password'] ?? '', $hash)) $err = 'Your current password is incorrect.';
    elseif (strlen($new) < 8 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new)) $err = 'The new password must be at least 8 characters and include a letter and a number.';
    elseif ($new !== ($_POST['confirm_password'] ?? '')) $err = 'The new passwords do not match.';
    else {
        db()->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($new, PASSWORD_DEFAULT), $u['id']]);
        session_regenerate_id(true); log_activity($u['id'], 'password_changed');
        flash('success', 'Password changed.'); redirect($portal . '/dashboard.php');
    }
}
portal_start('Change Password', $portal, ''); ?>
<div class="card" style="max-width:460px"><?php if ($err) echo '<div class="alert alert-error">' . e($err) . '</div>'; ?>
  <form method="post"><?= csrf_field() ?>
    <label>Current password</label><input type="password" name="current_password" required autocomplete="current-password">
    <label style="margin-top:10px">New password (8+ characters, with a letter and a number)</label><input type="password" name="new_password" required autocomplete="new-password">
    <label style="margin-top:10px">Confirm new password</label><input type="password" name="confirm_password" required autocomplete="new-password">
    <p><button class="btn">Change Password</button></p></form></div>
<?php portal_end();
