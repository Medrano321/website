<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
$u = require_admin(); $pdo = db(); $canEdit = can_edit_records($u);
$sy = $_GET['sy'] ?? CURRENT_SCHOOL_YEAR; $sem = $_GET['sem'] ?? 'First Sem.';
if (!preg_match('/^\d{4}-\d{4}$/', $sy)) $sy = CURRENT_SCHOOL_YEAR; if (!in_array($sem, SEMESTERS, true)) $sem = 'First Sem.';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!$canEdit) { flash('error', 'Only the Registrar or Super Admin can do that.'); redirect('admin/clearance.php'); }
    $a = post('action'); $psy = post('school_year'); $psem = post('semester');
    if ($a === 'init_term' && preg_match('/^\d{4}-\d{4}$/', $psy) && in_array($psem, SEMESTERS, true)) {
        $n = $pdo->prepare('INSERT IGNORE INTO clearance_records (student_id, requirement_id, school_year, semester)
            SELECT e.student_id, q.id, e.school_year, e.semester FROM enrollments e CROSS JOIN clearance_requirements q
            WHERE e.school_year=? AND e.semester=? AND e.status="Enrolled" AND q.is_active=1');
        $n->execute([$psy, $psem]);
        log_activity($u['id'], 'clearance_initialized', "$psy $psem"); flash('success', $n->rowCount() . ' clearance record(s) created for enrolled students.');
        redirect("admin/clearance.php?sy=$psy&sem=" . urlencode($psem));
    } elseif ($a === 'add_req') {
        $n = post('name'); $o = post('office');
        if ($n === '' || $o === '') flash('error', 'Enter the requirement and the responsible office.');
        else try { $pdo->prepare('INSERT INTO clearance_requirements (name, office) VALUES (?,?)')->execute([$n, $o]); flash('success', 'Requirement added. Use "Create clearance records" to apply it to students.'); }
             catch (PDOException $e) { flash('error', 'That requirement already exists.'); }
    } elseif ($a === 'toggle_req') {
        $pdo->prepare('UPDATE clearance_requirements SET is_active=1-is_active WHERE id=?')->execute([(int)post('req_id')]); flash('success', 'Requirement updated.');
    }
    redirect('admin/clearance.php?sy=' . $sy . '&sem=' . urlencode($sem));
}

$q = trim($_GET['q'] ?? ''); $f = $_GET['f'] ?? '';
$w = ['1=1']; $args = [$sy, $sem];
if ($q !== '') { $w[] = '(s.student_no LIKE ? OR s.family_name LIKE ? OR s.given_name LIKE ?)'; array_push($args, "%$q%", "%$q%", "%$q%"); }
$st = $pdo->prepare('SELECT s.id, s.student_no, s.family_name, s.given_name, s.year_level, COUNT(cr.id) total, COALESCE(SUM(cr.status="Cleared"),0) cleared, COALESCE(SUM(cr.status="For Verification"),0) fv, COALESCE(SUM(cr.status="Not Cleared"),0) nc
  FROM students s LEFT JOIN clearance_records cr ON cr.student_id=s.id AND cr.school_year=? AND cr.semester=? AND cr.requirement_id IN (SELECT id FROM clearance_requirements WHERE is_active=1)
  WHERE ' . implode(' AND ', $w) . ' GROUP BY s.id ORDER BY s.family_name, s.given_name LIMIT 500');
$st->execute($args); $all = $st->fetchAll(); $rows = [];
foreach ($all as $r) {
    $r['overall'] = $r['total'] == 0 ? 'Not Started' : ($r['cleared'] == $r['total'] ? 'Cleared' : ($r['nc'] > 0 ? 'Not Cleared' : ($r['fv'] > 0 ? 'For Verification' : 'Pending')));
    if ($f === 'incomplete' && !in_array($r['overall'], ['Pending','For Verification','Not Cleared'], true)) continue;
    if ($f === 'cleared' && $r['overall'] !== 'Cleared') continue;
    $rows[] = $r;
}
$reqs = $pdo->query('SELECT * FROM clearance_requirements ORDER BY id')->fetchAll();
portal_start('Academic Clearance', 'admin', 'clearance'); ?>
<div class="card">
  <form method="get" class="row no-print" style="align-items:end">
    <div><label>School Year</label><select name="sy"><?php foreach (sy_options() as $o) echo '<option' . ($o === $sy ? ' selected' : '') . ">$o</option>"; ?></select></div>
    <div><label>Semester</label><select name="sem"><?php foreach (SEMESTERS as $o) echo '<option' . ($o === $sem ? ' selected' : '') . ">$o</option>"; ?></select></div>
    <div><label>Search</label><input type="text" name="q" value="<?= e($q) ?>"></div>
    <div><label>Show</label><select name="f"><option value="">All students</option><option value="incomplete"<?= $f === 'incomplete' ? ' selected' : '' ?>>Incomplete clearances</option><option value="cleared"<?= $f === 'cleared' ? ' selected' : '' ?>>Fully cleared</option></select></div>
    <div><button class="btn">Filter</button> <button type="button" class="btn" onclick="window.print()">Print</button></div>
  </form>
  <?php if ($canEdit): ?><form method="post" class="no-print" style="margin-bottom:10px"><?= csrf_field() ?><input type="hidden" name="action" value="init_term"><input type="hidden" name="school_year" value="<?= e($sy) ?>"><input type="hidden" name="semester" value="<?= e($sem) ?>">
    <button class="btn btn-green btn-sm">Create clearance records for all enrolled students (<?= e($sy . ' ' . $sem) ?>)</button></form><?php endif; ?>
  <div class="table-wrap"><table><tr><th>Student No.</th><th>Name</th><th>Year</th><th>Cleared</th><th>Overall</th><th class="no-print"></th></tr>
  <?php foreach ($rows as $r): ?><tr><td><?= e($r['student_no']) ?></td><td><?= e($r['family_name'] . ', ' . $r['given_name']) ?></td><td><?= e($r['year_level']) ?></td>
    <td><?= (int)$r['cleared'] ?> / <?= (int)$r['total'] ?></td><td><?= badge($r['overall']) ?></td>
    <td class="no-print"><a class="btn btn-sm" href="clearance_view.php?student=<?= (int)$r['id'] ?>&sy=<?= e($sy) ?>&sem=<?= urlencode($sem) ?>">Open</a></td></tr>
  <?php endforeach; if (!$rows) echo '<tr><td colspan="6">No students match.</td></tr>'; ?></table></div></div>
<div class="card no-print" style="margin-top:16px"><h3>Clearance Requirements</h3>
  <div class="table-wrap"><table><tr><th>Requirement</th><th>Responsible office</th><th>Status</th><th></th></tr>
  <?php foreach ($reqs as $x): ?><tr><td><?= e($x['name']) ?></td><td><?= e($x['office']) ?></td><td><?= badge($x['is_active'] ? 'Active' : 'Inactive') ?></td>
    <td><?php if ($canEdit): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_req"><input type="hidden" name="req_id" value="<?= (int)$x['id'] ?>"><button class="btn btn-sm"><?= $x['is_active'] ? 'Deactivate' : 'Activate' ?></button></form><?php endif; ?></td></tr><?php endforeach; ?></table></div>
  <?php if ($canEdit): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="add_req"><div class="row">
    <div><label>Requirement</label><input type="text" name="name" maxlength="100" required></div><div><label>Responsible office</label><input type="text" name="office" maxlength="100" required></div></div>
    <button class="btn btn-sm btn-green">+ Add Requirement</button></form><?php endif; ?></div>
<?php portal_end();
