<?php
// Authenticated viewer for applicant requirement files
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$st = db()->prepare('SELECT * FROM application_files WHERE id=?'); $st->execute([(int)($_GET['id'] ?? 0)]); $f = $st->fetch();
$path = $f ? realpath(UPLOAD_DIR . $f['stored_path']) : false;
if (!$path || strpos($path, realpath(UPLOAD_DIR)) !== 0 || !is_file($path)) { http_response_code(404); exit('File not found.'); }
header('Content-Type: ' . $f['mime_type']);
header('Content-Disposition: inline; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $f['original_name']) . '"');
header('X-Content-Type-Options: nosniff');
header('Content-Length: ' . filesize($path));
readfile($path);
