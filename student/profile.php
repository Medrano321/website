<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/student_ctx.php';
$u = require_student(); $s = current_student($u);
$row = fn($l, $v) => '<tr><th style="width:38%">' . e($l) . '</th><td>' . e($v ?: '—') . '</td></tr>';
portal_start('My Profile', 'student', 'profile'); ?>
<div class="alert alert-info">Your official records can only be changed by the Registrar's Office. Visit the office if something needs correcting.</div>
<div class="grid g2">
  <div class="card"><h3>Personal Information</h3><table>
    <?= $row('Student No.', $s['student_no']) ?>
    <?= $row('Complete name', trim($s['family_name'] . ', ' . $s['given_name'] . ' ' . $s['middle_name'] . ' ' . $s['name_ext'])) ?>
    <?= $row('Sex', $s['sex']) ?><?= $row('Date of birth', date('M d, Y', strtotime($s['birth_date']))) ?>
    <?= $row('Email', $s['email']) ?><?= $row('Contact no.', $s['contact_no']) ?><?= $row('Address', $s['address']) ?></table></div>
  <div class="card"><h3>Academic Information</h3><table>
    <?= $row('Course', $s['course']) ?><?= $row('Major', $s['major']) ?><?= $row('Year level', $s['year_level']) ?>
    <?= $row('Section', $s['section']) ?><?= $row('Student status', $s['status']) ?><?= $row('LRN', $s['lrn']) ?></table></div>
</div>
<?php portal_end();
