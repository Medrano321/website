<?php
// Shared login logic. $mode = 'student' or 'admin'
function handle_login(string $mode): string {
    $err = '';
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return $err;
    csrf_check();
    $username = post('username'); $key = $mode . ':' . strtolower($username) . ':' . ($_SERVER['REMOTE_ADDR'] ?? '');
    if (login_locked($key)) return 'Too many failed attempts. Try again in 15 minutes.';
    $st = db()->prepare('SELECT * FROM users WHERE username=?'); $st->execute([$username]);
    $u = $st->fetch();
    $roleOk = $u && (($mode === 'student') ? $u['role'] === 'student' : in_array($u['role'], ADMIN_ROLES, true));
    if ($u && $roleOk && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
        if (!$u['is_active']) return 'This account is deactivated. Contact the Registrar\'s Office.';
        session_regenerate_id(true);
        unset($_SESSION['attempts'][$key]);
        $_SESSION['user'] = ['id' => (int)$u['id'], 'username' => $u['username'], 'name' => $u['full_name'], 'role' => $u['role']];
        $_SESSION['last'] = time();
        db()->prepare('UPDATE users SET last_login=NOW() WHERE id=?')->execute([$u['id']]);
        log_activity((int)$u['id'], 'login', $mode);
        redirect($mode === 'student' ? 'student/dashboard.php' : 'admin/dashboard.php');
    }
    login_fail($key);
    log_activity(null, 'login_failed', $username);
    return 'Invalid username or password.';
}
