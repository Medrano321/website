<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/student_ctx.php';
$u = require_student(); $s = current_student($u);
$st = db()->prepare('SELECT d.*, r.request_no FROM uploaded_documents d LEFT JOIN document_requests r ON r.id=d.request_id WHERE d.student_id=? AND d.released_at IS NOT NULL ORDER BY d.released_at DESC');
$st->execute([$s['id']]); $rows = $st->fetchAll();
portal_start('Digital Documents', 'student', 'documents'); ?>
<div class="card"><h3>My Released Documents</h3><div class="table-wrap"><table>
  <tr><th>Document</th><th>Category</th><th>Request No.</th><th>Released</th><th>Size</th><th></th></tr>
  <?php foreach ($rows as $r): ?><tr><td><?= e($r['original_name']) ?></td><td><?= e($r['category']) ?></td><td><?= e($r['request_no'] ?: '—') ?></td>
    <td><?= e(date('M d, Y h:i A', strtotime($r['released_at']))) ?></td><td><?= round($r['file_size'] / 1024) ?> KB</td>
    <td><a class="btn btn-sm btn-green" href="download.php?id=<?= (int)$r['id'] ?>">Download</a></td></tr>
  <?php endforeach; if (!$rows) echo '<tr><td colspan="6">No released documents yet. Submit a request under Document Requests.</td></tr>'; ?></table></div>
  <p style="color:var(--muted);font-size:.85rem">Digital copies are for your personal use. Official copies may still require pickup at the Registrar's Office.</p></div>
<?php portal_end();
