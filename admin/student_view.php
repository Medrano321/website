<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
$u = require_admin(); $pdo = db(); $id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare('SELECT s.*, c.name course, c.major, us.is_active FROM students s JOIN courses c ON c.id=s.course_id LEFT JOIN users us ON us.id=s.user_id WHERE s.id=?');
$st->execute([$id]); $s = $st->fetch();
if (!$s) { flash('error', 'Student not found.'); redirect('admin/students.php'); }
$en = $pdo->prepare('SELECT * FROM enrollments WHERE student_id=? ORDER BY school_year DESC, FIELD(semester,"Summer","Second Sem.","First Sem.")'); $en->execute([$id]); $enrs = $en->fetchAll();
$sub = $pdo->prepare('SELECT a.*, e.school_year, e.semester FROM academic_records a JOIN enrollments e ON e.id=a.enrollment_id WHERE e.student_id=? ORDER BY e.school_year DESC, e.semester, a.subject_code'); $sub->execute([$id]); $subs = $sub->fetchAll();
$row = fn($l, $v) => '<tr><th style="width:38%">' . e($l) . '</th><td>' . e($v ?: '—') . '</td></tr>';
portal_start('Student: ' . $s['student_no'], 'admin', 'students'); ?>
<p class="no-print"><a href="students.php">&larr; Back to students</a>
  <?php if (can_edit_records($u)) echo ' &nbsp; <a class="btn btn-sm" href="student_form.php?id=' . $id . '">Edit</a> <a class="btn btn-sm btn-green" href="enrollment.php?student=' . $id . '">+ Enroll</a>'; ?>
  <button class="btn btn-sm" onclick="window.print()">Print</button></p>
<div class="grid g2">
  <div class="card"><h3><?= e($s['family_name'] . ', ' . $s['given_name'] . ' ' . $s['middle_name'] . ' ' . $s['name_ext']) ?></h3><table>
    <?= $row('Student No.', $s['student_no']) ?><?= $row('LRN', $s['lrn']) ?><?= $row('Sex', $s['sex']) ?>
    <?= $row('Date of birth', date('M d, Y', strtotime($s['birth_date']))) ?><?= $row('Email', $s['email']) ?>
    <?= $row('Contact', $s['contact_no']) ?><?= $row('Address', $s['address']) ?></table></div>
  <div class="card"><h3>Academic Information</h3><table>
    <?= $row('Course', $s['course']) ?><?= $row('Major', $s['major']) ?><?= $row('Year level', $s['year_level']) ?>
    <?= $row('Section', $s['section']) ?><?= $row('Status', $s['status']) ?>
    <tr><th>Portal account</th><td><?= $s['user_id'] ? badge($s['is_active'] ? 'Active' : 'Inactive') : 'None' ?></td></tr></table></div>
</div>
<div class="card" style="margin-top:16px"><h3>Enrollment History</h3><div class="table-wrap"><table>
  <tr><th>School Year</th><th>Semester</th><th>Year</th><th>Section</th><th>Units</th><th>Status</th><th></th></tr>
  <?php foreach ($enrs as $x): ?><tr><td><?= e($x['school_year']) ?></td><td><?= e($x['semester']) ?></td><td><?= e($x['year_level']) ?></td><td><?= e($x['section']) ?></td><td><?= (int)$x['total_units'] ?></td><td><?= e($x['status']) ?></td>
  <td><a class="btn btn-sm" href="enrollment_view.php?id=<?= (int)$x['id'] ?>">Open</a></td></tr><?php endforeach; if (!$enrs) echo '<tr><td colspan="7">No enrollment records yet.</td></tr>'; ?></table></div></div>
<div class="card" style="margin-top:16px"><h3>Academic Records (Subjects)</h3><div class="table-wrap"><table>
  <tr><th>Term</th><th>Code</th><th>Descriptive Title</th><th>Units</th><th>Grade</th></tr>
  <?php foreach ($subs as $x): ?><tr><td><?= e($x['school_year'] . ' ' . $x['semester']) ?></td><td><?= e($x['subject_code']) ?></td><td><?= e($x['descriptive_title']) ?></td><td><?= (int)$x['units'] ?></td><td><?= e($x['grade'] ?: '—') ?></td></tr><?php endforeach; if (!$subs) echo '<tr><td colspan="5">No subjects recorded.</td></tr>'; ?></table></div></div>
<?php portal_end();
