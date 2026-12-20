<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/student_ctx.php';
$u = require_student(); $s = current_student($u); $pdo = db();
$term = $pdo->prepare('SELECT school_year, semester FROM clearance_records WHERE student_id=? ORDER BY school_year DESC, FIELD(semester,"Summer","Second Sem.","First Sem.") LIMIT 1');
$term->execute([$s['id']]); $term = $term->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $term) {
    csrf_check();
    // Student may only flag their own Pending / Not Cleared item for verification; staff do the actual clearing.
    $r = $pdo->prepare('UPDATE clearance_records SET status="For Verification" WHERE id=? AND student_id=? AND status IN ("Pending","Not Cleared")');
    $r->execute([(int)post('record_id'), $s['id']]);
    flash($r->rowCount() ? 'success' : 'warning', $r->rowCount() ? 'Submitted for verification. The responsible office will review it.' : 'Nothing to submit for that item.');
    redirect('student/clearance.php');
}
$recs = [];
if ($term) { $st = $pdo->prepare('SELECT cr.*, q.name, q.office FROM clearance_records cr JOIN clearance_requirements q ON q.id=cr.requirement_id AND q.is_active=1 WHERE cr.student_id=? AND cr.school_year=? AND cr.semester=? ORDER BY q.id');
  $st->execute([$s['id'], $term['school_year'], $term['semester']]); $recs = $st->fetchAll(); }
$cleared = count(array_filter($recs, fn($r) => $r['status'] === 'Cleared'));
$overall = $recs && $cleared === count($recs) ? 'Cleared' : 'Not Cleared';
portal_start('Academic Clearance', 'student', 'clearance'); ?>
<?php if (!$recs): ?><div class="card">No clearance records yet. The Registrar's Office will set up your clearance for the term.</div>
<?php else: ?>
<div class="stats"><div class="stat"><b style="font-size:1.2rem"><?= $overall === 'Cleared' ? 'Cleared' : 'Not yet cleared' ?></b><span>Overall clearance • <?= e($term['school_year'] . ' ' . $term['semester']) ?></span></div>
  <div class="stat"><b><?= $cleared ?> / <?= count($recs) ?></b><span>Requirements cleared</span></div></div>
<div class="card"><h3>Clearance Requirements</h3><div class="table-wrap"><table><tr><th>Requirement</th><th>Office</th><th>Status</th><th>Remarks</th><th></th></tr>
  <?php foreach ($recs as $r): ?><tr><td><?= e($r['name']) ?></td><td><?= e($r['office']) ?></td><td><?= badge($r['status']) ?></td><td><?= e($r['remarks'] ?: '—') ?></td>
    <td><?php if (in_array($r['status'], ['Pending', 'Not Cleared'], true)): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="record_id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm">I've complied — submit for verification</button></form><?php endif; ?></td></tr>
  <?php endforeach; ?></table></div>
  <p style="color:var(--muted);font-size:.85rem">Only the responsible office can mark a requirement as Cleared.</p></div>
<?php endif; ?>
<?php portal_end();
