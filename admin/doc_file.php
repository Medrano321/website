<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$st = db()->prepare('SELECT * FROM uploaded_documents WHERE id=?'); $st->execute([(int)($_GET['id'] ?? 0)]); $d = $st->fetch();
if (!$d) { http_response_code(404); exit('File not found.'); }
serve_file($d['stored_path'], $d['original_name'], $d['mime_type']);
