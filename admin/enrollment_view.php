<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
$u = require_admin(); $pdo = db(); $id = (int)($_GET['id'] ?? 0); $canEdit = can_edit_records($u);
$load = function () use ($pdo, $id) {
    $st = $pdo->prepare('SELECT e.*, s.student_no, s.family_name, s.given_name, s.middle_name, c.name course, c.major FROM enrollments e JOIN students s ON s.id=e.student_id JOIN courses c ON c.id=s.course_id WHERE e.id=?');
    $st->execute([$id]); return $st->fetch();
};
$en = $load();
if (!$en) { flash('error', 'Enrollment not found.'); redirect('admin/enrollment.php'); }
$recalc = fn() => $pdo->prepare('UPDATE enrollments SET total_units=(SELECT COALESCE(SUM(units),0) FROM academic_records WHERE enrollment_id=?) WHERE id=?')->execute([$id, $id]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!$canEdit) { flash('error', 'You are not allowed to manage enrollment.'); redirect('admin/enrollment_view.php?id=' . $id); }
    $a = post('action');
    if ($a === 'update') {
        if (in_array(post('status'), ['Enrolled','Pending','Dropped','Graduated'], true) && in_array(post('year_level'), YEAR_LEVELS, true)) {
            $pdo->prepare('UPDATE enrollments SET status=?, year_level=?, section=? WHERE id=?')->execute([post('status'), post('year_level'), post('section') ?: null, $id]);
            log_activity($u['id'], 'enrollment_updated', $en['student_no'] . ' -> ' . post('status')); flash('success', 'Enrollment updated.');
        } else flash('error', 'Invalid values.');
    } elseif ($a === 'add_subject') {
        $code = post('subject_code'); $title = post('descriptive_title'); $units = (int)post('units');
        if ($code === '' || $title === '' || $units < 0 || $units > 12) flash('error', 'Enter a subject code, title, and units (0–12).');
        else { $pdo->prepare('INSERT INTO academic_records (enrollment_id,subject_code,descriptive_title,units) VALUES (?,?,?,?)')->execute([$id, $code, $title, $units]); $recalc(); flash('success', 'Subject added.'); }
    } elseif ($a === 'delete_subject') {
        $pdo->prepare('DELETE FROM academic_records WHERE id=? AND enrollment_id=?')->execute([(int)post('record_id'), $id]); $recalc(); flash('success', 'Subject removed.');
    } elseif ($a === 'grade') {
        $g = post('grade');
        if (strlen($g) > 6) flash('error', 'Grade is too long.');
        else { $pdo->prepare('UPDATE academic_records SET grade=? WHERE id=? AND enrollment_id=?')->execute([$g !== '' ? $g : null, (int)post('record_id'), $id]); flash('success', 'Grade saved.'); }
    }
    redirect('admin/enrollment_view.php?id=' . $id);
}
$subs = $pdo->prepare('SELECT * FROM academic_records WHERE enrollment_id=? ORDER BY id'); $subs->execute([$id]); $subs = $subs->fetchAll();
portal_start('Enrollment / Study Load', 'admin', 'enrollment'); ?>
<p class="no-print"><a href="enrollment.php">&larr; Back to enrollment</a> &nbsp; <button class="btn btn-sm" onclick="window.print()">Print study load</button></p>
<div class="card"><h3><?= e($en['family_name'] . ', ' . $en['given_name'] . ' ' . $en['middle_name']) ?> <small>(<?= e($en['student_no']) ?>)</small></h3>
  <p><?= e($en['course'] . ($en['major'] ? ' — Major: ' . $en['major'] : '')) ?><br>
  School Year <b><?= e($en['school_year']) ?></b> • <b><?= e($en['semester']) ?></b> • <?= e($en['year_level']) ?> • Section <?= e($en['section'] ?: '—') ?> • <?= e($en['status']) ?></p>
  <?php if ($canEdit): ?><form method="post" class="no-print"><?= csrf_field() ?><input type="hidden" name="action" value="update">
    <div class="row"><div><label>Status</label><select name="status"><?php foreach (['Enrolled','Pending','Dropped','Graduated'] as $o) echo '<option' . ($o === $en['status'] ? ' selected' : '') . ">$o</option>"; ?></select></div>
    <div><label>Year level</label><select name="year_level"><?php foreach (YEAR_LEVELS as $o) echo '<option' . ($o === $en['year_level'] ? ' selected' : '') . ">$o</option>"; ?></select></div>
    <div><label>Section</label><input type="text" name="section" maxlength="20" value="<?= e($en['section']) ?>"></div></div>
    <button class="btn btn-sm">Update</button></form><?php endif; ?></div>
<div class="card" style="margin-top:16px"><h3>Subjects Enrolled</h3><div class="table-wrap"><table>
  <tr><th>Code</th><th>Descriptive Title</th><th>Units</th><th>Grade</th><th class="no-print"></th></tr>
  <?php foreach ($subs as $r): ?><tr><td><?= e($r['subject_code']) ?></td><td><?= e($r['descriptive_title']) ?></td><td><?= (int)$r['units'] ?></td>
    <td><?php if ($canEdit): ?><form method="post" style="display:flex;gap:6px" class="no-print"><?= csrf_field() ?><input type="hidden" name="action" value="grade"><input type="hidden" name="record_id" value="<?= (int)$r['id'] ?>">
      <input type="text" name="grade" maxlength="6" style="width:80px" value="<?= e($r['grade']) ?>"><button class="btn btn-sm">Save</button></form><span class="print-only"><?= e($r['grade']) ?></span>
      <?php else: echo e($r['grade'] ?: '—'); endif; ?></td>
    <td class="no-print"><?php if ($canEdit): ?><form method="post" onsubmit="return confirm('Remove this subject?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete_subject"><input type="hidden" name="record_id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-red">Remove</button></form><?php endif; ?></td></tr>
  <?php endforeach; if (!$subs) echo '<tr><td colspan="5">No subjects yet.</td></tr>'; ?>
  <tr><th colspan="2">Total units enrolled / No. of subjects: <?= count($subs) ?></th><th><?= (int)$en['total_units'] ?></th><th colspan="2"></th></tr></table></div>
  <?php if ($canEdit): ?><form method="post" class="no-print" style="margin-top:12px"><?= csrf_field() ?><input type="hidden" name="action" value="add_subject">
    <div class="row"><div><label>Subject Code</label><input type="text" name="subject_code" maxlength="20" required></div>
    <div style="grid-column:span 2"><label>Descriptive Title</label><input type="text" name="descriptive_title" maxlength="150" required></div>
    <div><label>Units</label><input type="number" name="units" min="0" max="12" value="3" required></div></div>
    <button class="btn btn-green btn-sm">+ Add Subject</button></form><?php endif; ?></div>
<?php portal_end();
