<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
$u = require_admin(); $pdo = db();
$canEdit = can_edit_records($u);
$ENR = ['Enrolled','Pending','Dropped','Graduated'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!$canEdit) { flash('error', 'You are not allowed to manage enrollment.'); redirect('admin/enrollment.php'); }
    $sid = (int)post('student_id'); $sy = post('school_year'); $sem = post('semester'); $yl = post('year_level'); $status = post('status');
    $stu = $pdo->prepare('SELECT * FROM students WHERE id=?'); $stu->execute([$sid]); $stu = $stu->fetch();
    if (!$stu || !preg_match('/^\d{4}-\d{4}$/', $sy) || !in_array($sem, SEMESTERS, true) || !in_array($yl, YEAR_LEVELS, true) || !in_array($status, $ENR, true)) {
        flash('error', 'Please complete the form correctly.');
    } else {
        try {
            $pdo->prepare('INSERT INTO enrollments (student_id,school_year,semester,year_level,section,status) VALUES (?,?,?,?,?,?)')
                ->execute([$sid, $sy, $sem, $yl, post('section') !== '' ? post('section') : $stu['section'], $status]);
            $nid = (int)$pdo->lastInsertId();
            log_activity($u['id'], 'enrollment_added', $stu['student_no'] . " $sy $sem");
            flash('success', 'Enrollment record created. Now add the subject load.');
            redirect('admin/enrollment_view.php?id=' . $nid);
        } catch (PDOException $ex) { flash('error', 'This student already has an enrollment record for that school year and semester.'); }
    }
    redirect('admin/enrollment.php');
}

$sy = $_GET['sy'] ?? ''; $sem = $_GET['sem'] ?? ''; $status = $_GET['status'] ?? ''; $q = trim($_GET['q'] ?? '');
$w = ['1=1']; $args = [];
if ($sy !== '') { $w[] = 'e.school_year=?'; $args[] = $sy; }
if (in_array($sem, SEMESTERS, true)) { $w[] = 'e.semester=?'; $args[] = $sem; }
if (in_array($status, $ENR, true)) { $w[] = 'e.status=?'; $args[] = $status; }
if ($q !== '') { $w[] = '(s.student_no LIKE ? OR s.family_name LIKE ? OR s.given_name LIKE ?)'; array_push($args, "%$q%", "%$q%", "%$q%"); }
$sql = 'SELECT e.*, s.student_no, s.family_name, s.given_name, c.name course FROM enrollments e JOIN students s ON s.id=e.student_id JOIN courses c ON c.id=s.course_id WHERE ' . implode(' AND ', $w) . ' ORDER BY e.school_year DESC, s.family_name, s.given_name LIMIT 1000';
$st = $pdo->prepare($sql); $st->execute($args); $rows = $st->fetchAll();

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="enrollment_report_' . date('Ymd') . '.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['Student No.','Family Name','Given Name','Course','School Year','Semester','Year Level','Section','Units','Status']);
    foreach ($rows as $r) fputcsv($o, array_map('csv_safe', [$r['student_no'],$r['family_name'],$r['given_name'],$r['course'],$r['school_year'],$r['semester'],$r['year_level'],$r['section'],$r['total_units'],$r['status']]));
    exit;
}
$students = $canEdit ? $pdo->query('SELECT id,student_no,family_name,given_name,year_level,section FROM students ORDER BY family_name,given_name')->fetchAll() : [];
$preset = (int)($_GET['student'] ?? 0);
$qs = http_build_query(array_filter(['sy' => $sy, 'sem' => $sem, 'status' => $status, 'q' => $q]));
portal_start('Enrollment Management', 'admin', 'enrollment'); ?>
<?php if ($canEdit): ?>
<div class="card no-print" style="margin-bottom:16px"><h3>Add Enrollment</h3>
  <form method="post"><?= csrf_field() ?>
    <div class="row">
      <div><label>Student</label><select name="student_id" required><option value="">Select student</option>
        <?php foreach ($students as $s) echo '<option value="' . $s['id'] . '"' . ($s['id'] == $preset ? ' selected' : '') . '>' . e($s['student_no'] . ' — ' . $s['family_name'] . ', ' . $s['given_name']) . '</option>'; ?></select></div>
      <div><label>School Year</label><select name="school_year"><?php foreach (sy_options() as $o) echo '<option' . ($o === CURRENT_SCHOOL_YEAR ? ' selected' : '') . '>' . $o . '</option>'; ?></select></div>
      <div><label>Semester</label><select name="semester"><?php foreach (SEMESTERS as $o) echo "<option>$o</option>"; ?></select></div>
      <div><label>Year Level</label><select name="year_level"><?php foreach (YEAR_LEVELS as $o) echo "<option>$o</option>"; ?></select></div>
      <div><label>Section (blank = student's)</label><input type="text" name="section" maxlength="20"></div>
      <div><label>Status</label><select name="status"><?php foreach ($ENR as $o) echo '<option' . ($o === 'Enrolled' ? ' selected' : '') . ">$o</option>"; ?></select></div>
    </div>
    <button class="btn btn-green">Create Enrollment</button>
  </form></div>
<?php endif; ?>
<div class="card"><h3>Enrolled Students / Enrollment Report</h3>
  <form method="get" class="row no-print" style="align-items:end">
    <div><label>Search</label><input type="text" name="q" value="<?= e($q) ?>"></div>
    <div><label>School Year</label><select name="sy"><option value="">All</option><?php foreach (sy_options() as $o) echo '<option' . ($o === $sy ? ' selected' : '') . ">$o</option>"; ?></select></div>
    <div><label>Semester</label><select name="sem"><option value="">All</option><?php foreach (SEMESTERS as $o) echo '<option' . ($o === $sem ? ' selected' : '') . ">$o</option>"; ?></select></div>
    <div><label>Status</label><select name="status"><option value="">All</option><?php foreach ($ENR as $o) echo '<option' . ($o === $status ? ' selected' : '') . ">$o</option>"; ?></select></div>
    <div><button class="btn">Filter</button> <a class="btn" style="background:#7a8896" href="enrollment.php">Reset</a>
      <a class="btn" href="enrollment.php?<?= e($qs) ?>&export=csv">CSV</a> <button type="button" class="btn" onclick="window.print()">Print</button></div>
  </form>
  <p><b><?= count($rows) ?></b> record(s)</p>
  <div class="table-wrap"><table>
    <tr><th>Student No.</th><th>Name</th><th>Course</th><th>Term</th><th>Year / Sec.</th><th>Units</th><th>Status</th><th class="no-print"></th></tr>
    <?php foreach ($rows as $r): ?><tr><td><?= e($r['student_no']) ?></td><td><?= e($r['family_name'] . ', ' . $r['given_name']) ?></td><td><?= e($r['course']) ?></td>
      <td><?= e($r['school_year'] . ' ' . $r['semester']) ?></td><td><?= e($r['year_level'] . ($r['section'] ? ' / ' . $r['section'] : '')) ?></td><td><?= (int)$r['total_units'] ?></td><td><?= e($r['status']) ?></td>
      <td class="no-print"><a class="btn btn-sm" href="enrollment_view.php?id=<?= (int)$r['id'] ?>">Open</a></td></tr>
    <?php endforeach; if (!$rows) echo '<tr><td colspan="8">No enrollment records found.</td></tr>'; ?></table></div></div>
<?php portal_end();
