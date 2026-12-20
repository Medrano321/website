<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/student_ctx.php';
$u = require_student(); $s = current_student($u); $pdo = db();
$en = $pdo->prepare('SELECT * FROM enrollments WHERE student_id=? ORDER BY school_year DESC, FIELD(semester,"Summer","Second Sem.","First Sem.")'); $en->execute([$s['id']]); $enrs = $en->fetchAll();
$sel = (int)($_GET['id'] ?? ($enrs[0]['id'] ?? 0)); $cur = null;
foreach ($enrs as $x) if ((int)$x['id'] === $sel) $cur = $x;
$subs = [];
if ($cur) { $q = $pdo->prepare('SELECT * FROM academic_records WHERE enrollment_id=? ORDER BY id'); $q->execute([$cur['id']]); $subs = $q->fetchAll(); }
portal_start('Enrollment Information', 'student', 'enrollment'); ?>
<?php if (!$cur): ?><div class="card">No enrollment record yet. Please contact the Registrar's Office.</div><?php else: ?>
<div class="stats"><div class="stat"><b style="font-size:1.2rem"><?= e($cur['school_year']) ?></b><span>Academic year</span></div>
  <div class="stat"><b style="font-size:1.2rem"><?= e($cur['semester']) ?></b><span>Semester</span></div>
  <div class="stat"><b style="font-size:1.2rem"><?= e($cur['year_level']) ?></b><span><?= e($s['course']) ?></span></div>
  <div class="stat"><b style="font-size:1.2rem"><?= e($cur['status']) ?></b><span>Enrollment status</span></div></div>
<div class="card"><h3>Subjects Enrolled</h3><div class="table-wrap"><table><tr><th>Code</th><th>Descriptive Title</th><th>Units</th><th>Grade</th></tr>
  <?php foreach ($subs as $r) echo '<tr><td>' . e($r['subject_code']) . '</td><td>' . e($r['descriptive_title']) . '</td><td>' . (int)$r['units'] . '</td><td>' . e($r['grade'] ?: '—') . '</td></tr>'; ?>
  <tr><th colspan="2">Total units (<?= count($subs) ?> subjects)</th><th><?= (int)$cur['total_units'] ?></th><th></th></tr></table></div></div>
<?php if (count($enrs) > 1): ?><div class="card" style="margin-top:16px"><h3>Other Terms</h3>
  <?php foreach ($enrs as $x) echo '<a class="btn btn-sm" style="margin:2px" href="?id=' . (int)$x['id'] . '">' . e($x['school_year'] . ' ' . $x['semester']) . '</a>'; ?></div><?php endif; endif; ?>
<?php portal_end();
