<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
$u = require_admin(); $pdo = db();
$q = trim($_GET['q'] ?? ''); $status = $_GET['status'] ?? ''; $type = (int)($_GET['type'] ?? 0);
$w = ['1=1']; $args = [];
if ($q !== '') { $w[] = '(r.request_no LIKE ? OR s.student_no LIKE ? OR s.family_name LIKE ? OR s.given_name LIKE ?)'; array_push($args, ...array_fill(0, 4, "%$q%")); }
if (in_array($status, REQUEST_STATUSES, true)) { $w[] = 'r.status=?'; $args[] = $status; }
if ($type) { $w[] = 'r.document_type_id=?'; $args[] = $type; }
$st = $pdo->prepare('SELECT r.*, d.name type_name, s.student_no, s.family_name, s.given_name FROM document_requests r JOIN document_types d ON d.id=r.document_type_id JOIN students s ON s.id=r.student_id WHERE ' . implode(' AND ', $w) . ' ORDER BY FIELD(r.status,"Pending","Processing","For Compliance","Approved","Released","Rejected"), r.id DESC LIMIT 500');
$st->execute($args); $rows = $st->fetchAll();
$types = $pdo->query('SELECT id,name FROM document_types ORDER BY name')->fetchAll();
portal_start('Document Requests', 'admin', 'requests'); ?>
<div class="card">
  <form method="get" class="row no-print" style="align-items:end">
    <div><label>Search (request no., student no., name)</label><input type="text" name="q" value="<?= e($q) ?>"></div>
    <div><label>Status</label><select name="status"><option value="">All</option><?php foreach (REQUEST_STATUSES as $x) echo '<option' . ($x === $status ? ' selected' : '') . ">$x</option>"; ?></select></div>
    <div><label>Document</label><select name="type"><option value="">All</option><?php foreach ($types as $t) echo '<option value="' . $t['id'] . '"' . ($t['id'] == $type ? ' selected' : '') . '>' . e($t['name']) . '</option>'; ?></select></div>
    <div><button class="btn">Filter</button> <a class="btn" style="background:#7a8896" href="requests.php">Reset</a></div>
  </form>
  <div class="table-wrap"><table>
    <tr><th>Request No.</th><th>Student</th><th>Document</th><th>Purpose</th><th>Requested</th><th>Status</th><th></th></tr>
    <?php foreach ($rows as $r): ?><tr><td><?= e($r['request_no']) ?></td><td><?= e($r['student_no'] . ' — ' . $r['family_name'] . ', ' . $r['given_name']) ?></td>
      <td><?= e($r['type_name']) ?></td><td><?= e($r['purpose']) ?></td><td><?= e(date('M d, Y', strtotime($r['requested_at']))) ?></td><td><?= badge($r['status']) ?></td>
      <td><a class="btn btn-sm" href="request_view.php?id=<?= (int)$r['id'] ?>">Open</a></td></tr>
    <?php endforeach; if (!$rows) echo '<tr><td colspan="7">No requests found.</td></tr>'; ?></table></div></div>
<?php portal_end();
