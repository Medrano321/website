<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
$u = require_admin();
$q = trim($_GET['q'] ?? ''); $course = (int)($_GET['course'] ?? 0); $year = $_GET['year'] ?? '';
$w = ['1=1']; $args = [];
if ($q !== '') { $w[] = '(s.student_no LIKE ? OR s.family_name LIKE ? OR s.given_name LIKE ? OR s.email LIKE ?)'; array_push($args, ...array_fill(0, 4, "%$q%")); }
if ($course) { $w[] = 's.course_id=?'; $args[] = $course; }
if (in_array($year, YEAR_LEVELS, true)) { $w[] = 's.year_level=?'; $args[] = $year; }
$st = db()->prepare('SELECT s.*, c.name course, u.is_active FROM students s JOIN courses c ON c.id=s.course_id LEFT JOIN users u ON u.id=s.user_id WHERE ' . implode(' AND ', $w) . ' ORDER BY s.family_name, s.given_name LIMIT 500');
$st->execute($args); $rows = $st->fetchAll();
$courses = db()->query('SELECT id,name FROM courses ORDER BY name')->fetchAll();
portal_start('Student Records', 'admin', 'students'); ?>
<div class="card">
  <form method="get" class="row no-print" style="align-items:end">
    <div><label>Search (student no., name, email)</label><input type="text" name="q" value="<?= e($q) ?>"></div>
    <div><label>Course</label><select name="course"><option value="">All</option><?php foreach ($courses as $c) echo '<option value="' . $c['id'] . '"' . ($c['id'] == $course ? ' selected' : '') . '>' . e($c['name']) . '</option>'; ?></select></div>
    <div><label>Year level</label><select name="year"><option value="">All</option><?php foreach (YEAR_LEVELS as $y) echo '<option' . ($y === $year ? ' selected' : '') . '>' . $y . '</option>'; ?></select></div>
    <div><button class="btn">Filter</button> <a class="btn" style="background:#7a8896" href="students.php">Reset</a>
      <?php if (can_edit_records($u)) echo ' <a class="btn btn-green" href="student_form.php">+ Add Student</a>'; ?></div>
  </form>
  <div class="table-wrap"><table>
    <tr><th>Student No.</th><th>Name</th><th>Course</th><th>Year / Section</th><th>Status</th><th>Account</th><th></th></tr>
    <?php foreach ($rows as $r): ?><tr>
      <td><?= e($r['student_no']) ?></td><td><?= e($r['family_name'] . ', ' . $r['given_name'] . ' ' . $r['middle_name']) ?></td>
      <td><?= e($r['course']) ?></td><td><?= e($r['year_level'] . ($r['section'] ? ' / ' . $r['section'] : '')) ?></td>
      <td><?= e($r['status']) ?></td><td><?= badge($r['is_active'] ? 'Active' : 'Inactive') ?></td>
      <td><a class="btn btn-sm" href="student_view.php?id=<?= (int)$r['id'] ?>">Open</a></td></tr>
    <?php endforeach; if (!$rows) echo '<tr><td colspan="7">No students found.</td></tr>'; ?>
  </table></div>
</div>
<?php portal_end();
