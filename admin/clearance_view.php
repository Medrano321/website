<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
$u = require_admin(); $pdo = db();
$sid = (int)($_GET['student'] ?? 0); $sy = $_GET['sy'] ?? CURRENT_SCHOOL_YEAR; $sem = $_GET['sem'] ?? 'First Sem.';
if (!preg_match('/^\d{4}-\d{4}$/', $sy) || !in_array($sem, SEMESTERS, true)) { $sy = CURRENT_SCHOOL_YEAR; $sem = 'First Sem.'; }
$s = $pdo->prepare('SELECT s.*, c.name course FROM students s JOIN courses c ON c.id=s.course_id WHERE s.id=?'); $s->execute([$sid]); $s = $s->fetch();
if (!$s) { flash('error', 'Student not found.'); redirect('admin/clearance.php'); }
$self = "admin/clearance_view.php?student=$sid&sy=$sy&sem=" . urlencode($sem);
$CL = ['Pending','For Verification','Cleared','Not Cleared'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $a = post('action');
    if ($a === 'update') {
        $new = post('status'); $rem = post('remarks');
        if (!in_array($new, $CL, true)) flash('error', 'Invalid status.');
        elseif ($new === 'Not Cleared' && $rem === '') flash('error', 'Add remarks explaining what the student must settle.');
        else {
            $r = $pdo->prepare('UPDATE clearance_records SET status=?, remarks=?, verified_by=? WHERE id=? AND student_id=? AND school_year=? AND semester=?');
            $r->execute([$new, $rem !== '' ? $rem : null, $u['id'], (int)post('record_id'), $sid, $sy, $sem]);
            log_activity($u['id'], 'clearance_updated', $s['student_no'] . " rec " . (int)post('record_id') . " -> $new"); flash('success', 'Clearance updated.');
        }
    } elseif ($a === 'init' && can_edit_records($u)) {
        $n = $pdo->prepare('INSERT IGNORE INTO clearance_records (student_id, requirement_id, school_year, semester) SELECT ?, id, ?, ? FROM clearance_requirements WHERE is_active=1');
        $n->execute([$sid, $sy, $sem]); flash('success', $n->rowCount() . ' record(s) created.');
    }
    redirect($self);
}
$st = $pdo->prepare('SELECT cr.*, q.name, q.office, v.full_name verifier FROM clearance_records cr JOIN clearance_requirements q ON q.id=cr.requirement_id AND q.is_active=1 LEFT JOIN users v ON v.id=cr.verified_by WHERE cr.student_id=? AND cr.school_year=? AND cr.semester=? ORDER BY q.id');
$st->execute([$sid, $sy, $sem]); $recs = $st->fetchAll();
$all = $recs && count(array_filter($recs, fn($r) => $r['status'] === 'Cleared')) === count($recs);
portal_start('Clearance: ' . $s['student_no'], 'admin', 'clearance'); ?>
<p class="no-print"><a href="clearance.php?sy=<?= e($sy) ?>&sem=<?= urlencode($sem) ?>">&larr; Back to clearance list</a> <button class="btn btn-sm" onclick="window.print()">Print</button></p>
<div class="card"><h3><?= e($s['family_name'] . ', ' . $s['given_name']) ?> <small>(<?= e($s['student_no']) ?>)</small></h3>
  <p><?= e($s['course'] . ' • ' . $s['year_level']) ?> • <?= e($sy . ' ' . $sem) ?> &nbsp; Overall: <?= badge($all ? 'Cleared' : ($recs ? 'Pending' : 'Not Started')) ?>
  <?= $recs && !$all ? '<br><small style="color:var(--muted)">The student is fully cleared only when every requirement is verified as Cleared.</small>' : '' ?></p></div>
<div class="card" style="margin-top:16px"><h3>Requirements</h3>
  <?php if (!$recs): ?><p>No clearance records for this term yet.</p>
    <?php if (can_edit_records($u)): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="init"><button class="btn btn-green btn-sm">Create clearance records for this student</button></form><?php endif; ?>
  <?php else: ?><div class="table-wrap"><table><tr><th>Requirement</th><th>Office</th><th>Status</th><th class="no-print">Update (status / remarks)</th></tr>
  <?php foreach ($recs as $r): ?><tr><td><?= e($r['name']) ?></td><td><?= e($r['office']) ?></td>
    <td><?= badge($r['status']) ?><?= $r['remarks'] ? '<br><small>' . e($r['remarks']) . '</small>' : '' ?><?= $r['verifier'] ? '<br><small style="color:var(--muted)">by ' . e($r['verifier']) . '</small>' : '' ?></td>
    <td class="no-print"><form method="post" style="display:flex;gap:6px;flex-wrap:wrap"><?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="record_id" value="<?= (int)$r['id'] ?>">
      <select name="status" style="width:150px"><?php foreach ($CL as $x) echo '<option' . ($x === $r['status'] ? ' selected' : '') . ">$x</option>"; ?></select>
      <input type="text" name="remarks" maxlength="255" placeholder="Remarks" value="<?= e($r['remarks']) ?>" style="width:200px"><button class="btn btn-sm">Save</button></form></td></tr>
  <?php endforeach; ?></table></div><?php endif; ?></div>
<?php portal_end();
