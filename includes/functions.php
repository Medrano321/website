<?php
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function url(string $p = ''): string { return BASE_URL . '/' . ltrim($p, '/'); }
function redirect(string $p): never { header('Location: ' . url($p)); exit; }

/* ---------- CSRF ---------- */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check(): void {
    $ok = isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
    if (!$ok) { http_response_code(419); exit('Invalid or expired form. Go back, refresh the page, and try again.'); }
}

/* ---------- Flash messages ---------- */
function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function flash_render(): string {
    $out = '';
    foreach ($_SESSION['flash'] ?? [] as [$t, $m]) $out .= '<div class="alert alert-' . e($t) . '">' . e($m) . '</div>';
    unset($_SESSION['flash']);
    return $out;
}

/* ---------- Input helpers ---------- */
function post(string $k, string $d = ''): string { return trim((string)($_POST[$k] ?? $d)); }
function old(string $k): string { return e($_SESSION['old'][$k] ?? ''); }

/* ---------- Auth ---------- */
const ADMIN_ROLES = ['super_admin', 'registrar', 'staff'];

function current_user(): ?array { return $_SESSION['user'] ?? null; }

function require_login(array $roles, string $loginPage): array {
    $u = current_user();
    if (!$u || !in_array($u['role'], $roles, true)) redirect($loginPage);
    // inactivity timeout: 30 minutes
    if (time() - ($_SESSION['last'] ?? time()) > 1800) {
        session_unset(); session_destroy(); session_start();
        flash('warning', 'Your session expired. Please log in again.');
        redirect($loginPage);
    }
    $_SESSION['last'] = time();
    return $u;
}
function require_admin(array $roles = ADMIN_ROLES): array { return require_login($roles, 'authentication/admin_login.php'); }
function require_student(): array { return require_login(['student'], 'authentication/student_login.php'); }

function log_activity(?int $userId, string $action, string $details = ''): void {
    $st = db()->prepare('INSERT INTO activity_logs (user_id, action, details, ip_address) VALUES (?,?,?,?)');
    $st->execute([$userId, $action, $details, $_SERVER['REMOTE_ADDR'] ?? '']);
}

/* ---------- Login throttling (5 failed attempts / 15 min per username+IP) ---------- */
function login_locked(string $key): bool {
    $a = $_SESSION['attempts'][$key] ?? ['n' => 0, 't' => 0];
    if ($a['n'] >= 5 && time() - $a['t'] < 900) return true;
    if (time() - $a['t'] >= 900) unset($_SESSION['attempts'][$key]);
    return false;
}
function login_fail(string $key): void {
    $a = $_SESSION['attempts'][$key] ?? ['n' => 0, 't' => 0];
    $_SESSION['attempts'][$key] = ['n' => $a['n'] + 1, 't' => time()];
}

/* ---------- Status badge ---------- */
function badge(string $status): string {
    $map = ['Approved'=>'green','Released'=>'green','Cleared'=>'green','Active'=>'green',
            'Rejected'=>'red','Not Cleared'=>'red','Inactive'=>'red',
            'For Compliance'=>'amber','For Verification'=>'amber',
            'Under Review'=>'blue','Processing'=>'blue'];
    return '<span class="badge badge-' . ($map[$status] ?? 'gray') . '">' . e($status) . '</span>';
}

/* ---------- Secure file upload ---------- */
function save_upload(array $file, string $subdir, array $allowedExt = ['pdf','jpg','jpeg','png']): ?array {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Upload failed. Please try again.');
    if ($file['size'] > MAX_UPLOAD_BYTES) throw new RuntimeException('File is too large (max 3 MB).');
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) throw new RuntimeException('Only ' . strtoupper(implode(', ', $allowedExt)) . ' files are allowed.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $okMime = ['application/pdf','image/jpeg','image/png'];
    if (!in_array($mime, $okMime, true)) throw new RuntimeException('Invalid file type.');
    $dir = UPLOAD_DIR . $subdir . '/';
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $stored = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . $stored)) throw new RuntimeException('Could not save the file.');
    return ['original' => basename($file['name']), 'stored' => $subdir . '/' . $stored, 'mime' => $mime, 'size' => $file['size']];
}

/* ---------- Misc helpers (Phase 3) ---------- */
function random_password(int $len = 10): string {
    $a = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789'; $p = '';
    for ($i = 0; $i < $len; $i++) $p .= $a[random_int(0, strlen($a) - 1)];
    return $p;
}
function can_edit_records(array $u): bool { return in_array($u['role'], ['super_admin', 'registrar'], true); }
const YEAR_LEVELS = ['1st Year','2nd Year','3rd Year','4th Year','5th Year'];
const SEMESTERS = ['First Sem.','Second Sem.','Summer'];
function csv_safe($v): string { $v = (string)$v; return ($v !== '' && strpos("=+-@\t\r", $v[0]) !== false) ? "'" . $v : $v; }
function sy_options(): array { $y = (int)date('Y'); $o = []; for ($i = $y + 1; $i >= $y - 5; $i--) $o[] = ($i - 1) . '-' . $i; return $o; }

/* ---------- Phase 4 helpers ---------- */
function serve_file(string $stored, string $name, string $mime, bool $download = false): never {
    $base = realpath(UPLOAD_DIR); $path = realpath(UPLOAD_DIR . $stored);
    if (!$base || !$path || strpos($path, $base) !== 0 || !is_file($path)) { http_response_code(404); exit('File not found.'); }
    header('Content-Type: ' . $mime);
    header('Content-Disposition: ' . ($download ? 'attachment' : 'inline') . '; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $name) . '"');
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: ' . filesize($path));
    readfile($path); exit;
}
const REQUEST_STATUSES = ['Pending','Processing','Approved','For Compliance','Released','Rejected'];
const OPEN_REQUEST_STATUSES = ['Pending','Processing','For Compliance','Approved'];
