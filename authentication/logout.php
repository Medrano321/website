<?php
require_once __DIR__ . '/../includes/functions.php';
$role = $_SESSION['user']['role'] ?? '';
if (isset($_SESSION['user'])) log_activity((int)$_SESSION['user']['id'], 'logout');
$_SESSION = [];
if (ini_get('session.use_cookies')) { $p = session_get_cookie_params(); setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']); }
session_destroy();
header('Location: ' . url($role === 'student' ? 'authentication/student_login.php' : 'authentication/admin_login.php'));
exit;
