<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
$u = require_student();
$st = db()->prepare('SELECT s.*, c.name AS course FROM students s JOIN courses c ON c.id=s.course_id WHERE s.user_id=?');
$st->execute([$u['id']]); $s = $st->fetch();
if (!$s) { flash('error', 'No student record is linked to this account. Contact the Registrar\'s Office.'); redirect('authentication/logout.php'); }
$q = function (string $sql, array $p) { $x = db()->prepare($sql); $x->execute($p); return $x; };
$enr = $q('SELECT * FROM enrollments WHERE student_id=? ORDER BY id DESC LIMIT 1', [$s['id']])->fetch();
$pending = (int)$q("SELECT COUNT(*) FROM document_requests WHERE student_id=? AND status IN ('Pending','Processing','For Compliance')", [$s['id']])->fetchColumn();
$term = $q('SELECT school_year, semester FROM clearance_records WHERE student_id=? ORDER BY school_year DESC, FIELD(semester,"Summer","Second Sem.","First Sem.") LIMIT 1', [$s['id']])->fetch() ?: ['school_year' => '', 'semester' => ''];
$cw = 'FROM clearance_records cr JOIN clearance_requirements q ON q.id=cr.requirement_id AND q.is_active=1 WHERE cr.student_id=? AND cr.school_year=? AND cr.semester=?';
$tot = (int)$q("SELECT COUNT(*) $cw", [$s['id'], $term['school_year'], $term['semester']])->fetchColumn();
$cl  = (int)$q("SELECT COUNT(*) $cw AND cr.status='Cleared'", [$s['id'], $term['school_year'], $term['semester']])->fetchColumn();
$clearance = ($tot > 0 && $tot === $cl) ? 'Cleared' : 'Pending';
$recent = $q('SELECT r.request_no, d.name, r.status, r.requested_at FROM document_requests r JOIN document_types d ON d.id=r.document_type_id WHERE r.student_id=? ORDER BY r.id DESC LIMIT 5', [$s['id']])->fetchAll();
$news = db()->query('SELECT title, body, created_at FROM announcements WHERE is_active=1 ORDER BY id DESC LIMIT 3')->fetchAll();
portal_start('Student Dashboard', 'student', 'dashboard'); ?>
<h2>Welcome, <?= e($s['given_name']) ?>!</h2>
<p style="color:var(--muted)"><?= e($s['family_name'] . ', ' . $s['given_name']) ?> • Student No. <b><?= e($s['student_no']) ?></b> • <?= e($s['course']) ?> • <?= e($s['year_level']) ?></p>
<div class="stats">
  <div class="stat"><b style="font-size:1.2rem"><?= e($enr['status'] ?? 'Not enrolled') ?></b><span>Enrollment <?= $enr ? '(' . e($enr['school_year'] . ' ' . $enr['semester']) . ')' : '' ?></span></div>
  <div class="stat"><b><?= $pending ?></b><span>Pending document requests</span></div>
  <div class="stat"><b style="font-size:1.2rem"><?= e($clearance) ?></b><span>Academic clearance (<?= $cl ?>/<?= $tot ?> verified)</span></div>
</div>
<div class="grid g2">
  <div class="card"><h3>Recent Transactions</h3><div class="table-wrap"><table>
    <tr><th>Request</th><th>Document</th><th>Status</th></tr>
    <?php foreach ($recent as $r): ?><tr><td><?= e($r['request_no']) ?></td><td><?= e($r['name']) ?></td><td><?= badge($r['status']) ?></td></tr><?php endforeach; ?>
    <?php if (!$recent) echo '<tr><td colspan="3">No transactions yet.</td></tr>'; ?></table></div></div>
  <div class="card"><h3>Announcements</h3>
    <?php foreach ($news as $n): ?><p><b><?= e($n['title']) ?></b><br><small><?= e(date('M d, Y', strtotime($n['created_at']))) ?></small><br><?= e($n['body']) ?></p><?php endforeach; ?></div>
</div>
<?php portal_end();
