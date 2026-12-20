<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/student_ctx.php';
$u = require_student(); $s = current_student($u);
// Ownership + release check: a student can only fetch their own released documents.
$st = db()->prepare('SELECT * FROM uploaded_documents WHERE id=? AND student_id=? AND released_at IS NOT NULL');
$st->execute([(int)($_GET['id'] ?? 0), $s['id']]); $d = $st->fetch();
if (!$d) { http_response_code(404); exit('Document not found.'); }
log_activity($u['id'], 'document_downloaded', (string)$d['id']);
serve_file($d['stored_path'], $d['original_name'], $d['mime_type'], true);
