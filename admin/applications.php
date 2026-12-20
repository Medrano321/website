<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
$u = require_admin();
$statuses = ['Submitted','Pending','Under Review','For Compliance','Approved','Rejected'];
$q = trim($_GET['q'] ?? ''); $status = $_GET['status'] ?? '';
$where = ['1=1']; $args = [];
if ($q !== '') { $where[] = '(a.reference_no LIKE ? OR p.family_name LIKE ? OR p.given_name LIKE ? OR p.email LIKE ?)'; array_push($args, "%$q%", "%$q%", "%$q%", "%$q%"); }
if (in_array($status, $statuses, true)) { $where[] = 'a.status=?'; $args[] = $status; }
$st = db()->prepare('SELECT a.id,a.reference_no,a.status,a.student_type,a.submitted_at,p.family_name,p.given_name,p.middle_name,c.name course,
   (SELECT COUNT(*) FROM students s WHERE s.applicant_id=a.applicant_id) registered
   FROM applications a JOIN applicants p ON p.id=a.applicant_id JOIN courses c ON c.id=a.course_id
   WHERE ' . implode(' AND ', $where) . ' ORDER BY a.id DESC LIMIT 200');
$st->execute($args); $rows = $st->fetchAll();
portal_start('Admission Applications', 'admin', 'applications'); ?>
<div class="card">
  <form method="get" class="row no-print" style="align-items:end">
    <div><label>Search (name, reference no., email)</label><input type="text" name="q" value="<?= e($q) ?>"></div>
    <div><label>Status</label><select name="status"><option value="">All</option>
      <?php foreach ($statuses as $s) echo '<option' . ($s === $status ? ' selected' : '') . '>' . e($s) . '</option>'; ?></select></div>
    <div><button class="btn">Filter</button> <a class="btn" style="background:#7a8896" href="applications.php">Reset</a></div>
  </form>
  <div class="table-wrap"><table>
    <tr><th>Ref. No.</th><th>Applicant</th><th>Course</th><th>Type</th><th>Submitted</th><th>Status</th><th></th></tr>
    <?php foreach ($rows as $r): ?><tr>
      <td><?= e($r['reference_no']) ?></td>
      <td><?= e($r['family_name'] . ', ' . $r['given_name'] . ' ' . $r['middle_name']) ?></td>
      <td><?= e($r['course']) ?></td><td><?= e($r['student_type']) ?></td>
      <td><?= e(date('M d, Y', strtotime($r['submitted_at']))) ?></td>
      <td><?= badge($r['status']) ?><?= $r['registered'] ? ' <span class="badge badge-green">Registered</span>' : '' ?></td>
      <td><a class="btn btn-sm" href="application_view.php?id=<?= (int)$r['id'] ?>">Open</a></td></tr>
    <?php endforeach; if (!$rows) echo '<tr><td colspan="7">No applications found.</td></tr>'; ?>
  </table></div>
</div>
<?php portal_end();
