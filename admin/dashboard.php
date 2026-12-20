<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
$u = require_admin(); $pdo = db();
$one = fn(string $sql) => (int)$pdo->query($sql)->fetchColumn();
$stats = [
  'Registered Students'    => $one('SELECT COUNT(*) FROM students'),
  'Total Applications'     => $one('SELECT COUNT(*) FROM applications'),
  'New Applications'       => $one("SELECT COUNT(*) FROM applications WHERE status='Submitted'"),
  'Pending Applications'   => $one("SELECT COUNT(*) FROM applications WHERE status IN ('Pending','Under Review','For Compliance')"),
  'Document Requests'      => $one('SELECT COUNT(*) FROM document_requests'),
  'Pending Requests'       => $one("SELECT COUNT(*) FROM document_requests WHERE status IN ('Pending','Processing','For Compliance')"),
  'Released Documents'     => $one("SELECT COUNT(*) FROM document_requests WHERE status='Released'"),
  'Pending Clearances'     => $one("SELECT COUNT(DISTINCT student_id) FROM clearance_records WHERE status<>'Cleared'"),
];
$pairs = function (string $sql, array $order = []) use ($pdo) {
    $m = $pdo->query($sql)->fetchAll(PDO::FETCH_KEY_PAIR);
    if ($order) { $l = $order; $v = array_map(fn($k) => (int)($m[$k] ?? 0), $order); } else { $l = array_keys($m); $v = array_map('intval', array_values($m)); }
    return [$l, $v];
};
[$aL, $aV] = $pairs('SELECT status, COUNT(*) FROM applications GROUP BY status', ['Submitted','Pending','Under Review','For Compliance','Approved','Rejected']);
[$rL, $rV] = $pairs('SELECT status, COUNT(*) FROM document_requests GROUP BY status', REQUEST_STATUSES);
[$cL, $cV] = $pairs("SELECT c.code, COUNT(*) FROM students s JOIN courses c ON c.id=s.course_id GROUP BY c.id ORDER BY c.code");
$months = []; for ($i = 5; $i >= 0; $i--) $months[date('Y-m', strtotime("first day of -$i month"))] = date('M Y', strtotime("first day of -$i month"));
$m = $pdo->query("SELECT DATE_FORMAT(submitted_at,'%Y-%m') ym, COUNT(*) FROM applications GROUP BY ym")->fetchAll(PDO::FETCH_KEY_PAIR);
$mL = array_values($months); $mV = array_map(fn($k) => (int)($m[$k] ?? 0), array_keys($months));
$recent = $pdo->query('SELECT a.reference_no, a.status, a.submitted_at, p.family_name, p.given_name FROM applications a JOIN applicants p ON p.id=a.applicant_id ORDER BY a.id DESC LIMIT 6')->fetchAll();
$chart = fn($t, $l, $v) => '<canvas class="chart" data-type="' . $t . '" data-labels=\'' . e(json_encode($l)) . '\' data-values=\'' . e(json_encode($v)) . '\'></canvas>';
portal_start('Admin Dashboard', 'admin', 'dashboard'); ?>
<div class="stats"><?php foreach ($stats as $l => $v): ?><div class="stat"><b><?= $v ?></b><span><?= e($l) ?></span></div><?php endforeach; ?></div>
<div class="grid g2">
  <div class="card"><h3>Applications by Status</h3><?= $chart('bar', $aL, $aV) ?></div>
  <div class="card"><h3>Document Requests by Status</h3><?= $chart('doughnut', $rL, $rV) ?></div>
  <div class="card"><h3>Applications per Month</h3><?= $chart('bar', $mL, $mV) ?></div>
  <div class="card"><h3>Students per Course</h3><?= $chart('bar', $cL, $cV) ?></div>
</div>
<div class="card" style="margin-top:16px"><h3>Recent Applications</h3><div class="table-wrap"><table>
  <tr><th>Ref. No.</th><th>Applicant</th><th>Submitted</th><th>Status</th></tr>
  <?php foreach ($recent as $r) echo '<tr><td>' . e($r['reference_no']) . '</td><td>' . e($r['family_name'] . ', ' . $r['given_name']) . '</td><td>' . e(date('M d, Y', strtotime($r['submitted_at']))) . '</td><td>' . badge($r['status']) . '</td></tr>';
  if (!$recent) echo '<tr><td colspan="4">No applications yet.</td></tr>'; ?></table></div></div>
<script src="<?= url('assets/js/charts.js') ?>"></script>
<?php portal_end();
