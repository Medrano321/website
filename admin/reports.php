<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
$u = require_admin(); $pdo = db();

$REPORTS = [
  'masterlist'   => ['Student Masterlist',            ['course', 'year']],
  'enrollment'   => ['Enrollment Report',             ['sy', 'sem', 'enr_status', 'course']],
  'applications' => ['Admission Application Report',  ['app_status', 'course', 'from', 'to']],
  'requests'     => ['Document Request Report',       ['req_status', 'doctype', 'from', 'to']],
  'clearance'    => ['Academic Clearance Report',     ['sy', 'sem', 'clr_status']],
  'summary'      => ['Transaction Summary',           ['from', 'to']],
];
$type = $_GET['type'] ?? 'masterlist'; if (!isset($REPORTS[$type])) $type = 'masterlist';
[$title, $fields] = $REPORTS[$type];

$sy = $_GET['sy'] ?? CURRENT_SCHOOL_YEAR; if (!preg_match('/^\d{4}-\d{4}$/', $sy)) $sy = CURRENT_SCHOOL_YEAR;
$sem = $_GET['sem'] ?? 'First Sem.'; if (!in_array($sem, SEMESTERS, true)) $sem = 'First Sem.';
$course = (int)($_GET['course'] ?? 0); $year = in_array($_GET['year'] ?? '', YEAR_LEVELS, true) ? $_GET['year'] : '';
$enrS = in_array($_GET['enr_status'] ?? '', ['Enrolled','Pending','Dropped','Graduated'], true) ? $_GET['enr_status'] : '';
$appS = in_array($_GET['app_status'] ?? '', ['Submitted','Pending','Under Review','For Compliance','Approved','Rejected'], true) ? $_GET['app_status'] : '';
$reqS = in_array($_GET['req_status'] ?? '', REQUEST_STATUSES, true) ? $_GET['req_status'] : '';
$clrS = in_array($_GET['clr_status'] ?? '', ['Cleared','Pending','For Verification','Not Cleared','Not Started'], true) ? $_GET['clr_status'] : '';
$docT = (int)($_GET['doctype'] ?? 0);
$okDate = fn($d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d ?? '') ? $d : '';
$from = $okDate($_GET['from'] ?? ''); $to = $okDate($_GET['to'] ?? '');

$sections = [];   // each: [title, columns, rows]
$one = function (string $sql, array $a = []) use ($pdo) { $s = $pdo->prepare($sql); $s->execute($a); return $s->fetchAll(PDO::FETCH_NUM); };
$dateWhere = function (string $col, array &$args) use ($from, $to) { $w = ''; if ($from) { $w .= " AND DATE($col)>=?"; $args[] = $from; } if ($to) { $w .= " AND DATE($col)<=?"; $args[] = $to; } return $w; };

switch ($type) {
  case 'masterlist':
    $a = []; $w = '1=1'; if ($course) { $w .= ' AND s.course_id=?'; $a[] = $course; } if ($year) { $w .= ' AND s.year_level=?'; $a[] = $year; }
    $sections[] = ['', ['Student No.','Family Name','Given Name','Middle Name','Sex','Course','Year Level','Section','Status','Email','Contact'],
      $one("SELECT s.student_no,s.family_name,s.given_name,s.middle_name,s.sex,c.name,s.year_level,s.section,s.status,s.email,s.contact_no FROM students s JOIN courses c ON c.id=s.course_id WHERE $w ORDER BY s.family_name,s.given_name", $a)];
    break;
  case 'enrollment':
    $a = [$sy, $sem]; $w = 'e.school_year=? AND e.semester=?'; if ($enrS) { $w .= ' AND e.status=?'; $a[] = $enrS; } if ($course) { $w .= ' AND s.course_id=?'; $a[] = $course; }
    $sections[] = ['', ['Student No.','Name','Course','Year Level','Section','Units','Status'],
      $one("SELECT s.student_no, CONCAT(s.family_name,', ',s.given_name), c.name, e.year_level, e.section, e.total_units, e.status FROM enrollments e JOIN students s ON s.id=e.student_id JOIN courses c ON c.id=s.course_id WHERE $w ORDER BY s.family_name,s.given_name", $a)];
    break;
  case 'applications':
    $a = []; $w = '1=1'; if ($appS) { $w .= ' AND a.status=?'; $a[] = $appS; } if ($course) { $w .= ' AND a.course_id=?'; $a[] = $course; } $w .= $dateWhere('a.submitted_at', $a);
    $sections[] = ['', ['Reference No.','Applicant','Student Type','Course','Email','Contact','Submitted','Status'],
      $one("SELECT a.reference_no, CONCAT(p.family_name,', ',p.given_name), a.student_type, c.name, p.email, p.contact_no, DATE_FORMAT(a.submitted_at,'%Y-%m-%d'), a.status FROM applications a JOIN applicants p ON p.id=a.applicant_id JOIN courses c ON c.id=a.course_id WHERE $w ORDER BY a.id DESC", $a)];
    break;
  case 'requests':
    $a = []; $w = '1=1'; if ($reqS) { $w .= ' AND r.status=?'; $a[] = $reqS; } if ($docT) { $w .= ' AND r.document_type_id=?'; $a[] = $docT; } $w .= $dateWhere('r.requested_at', $a);
    $sections[] = ['', ['Request No.','Student No.','Student','Document','Purpose','Requested','Status'],
      $one("SELECT r.request_no, s.student_no, CONCAT(s.family_name,', ',s.given_name), d.name, r.purpose, DATE_FORMAT(r.requested_at,'%Y-%m-%d'), r.status FROM document_requests r JOIN students s ON s.id=r.student_id JOIN document_types d ON d.id=r.document_type_id WHERE $w ORDER BY r.id DESC", $a)];
    break;
  case 'clearance':
    $rows = $one('SELECT s.student_no, CONCAT(s.family_name,", ",s.given_name), c.name, s.year_level, COUNT(cr.id), COALESCE(SUM(cr.status="Cleared"),0), COALESCE(SUM(cr.status="For Verification"),0), COALESCE(SUM(cr.status="Not Cleared"),0)
      FROM students s JOIN courses c ON c.id=s.course_id LEFT JOIN clearance_records cr ON cr.student_id=s.id AND cr.school_year=? AND cr.semester=? AND cr.requirement_id IN (SELECT id FROM clearance_requirements WHERE is_active=1)
      GROUP BY s.id ORDER BY s.family_name,s.given_name', [$sy, $sem]);
    $out = [];
    foreach ($rows as $r) {
        [$no, $nm, $cn, $yl, $tot, $cl, $fv, $nc] = $r;
        $ov = $tot == 0 ? 'Not Started' : ($cl == $tot ? 'Cleared' : ($nc > 0 ? 'Not Cleared' : ($fv > 0 ? 'For Verification' : 'Pending')));
        if ($clrS && $clrS !== $ov) continue;
        $out[] = [$no, $nm, $cn, $yl, "$cl / $tot", $ov];
    }
    $sections[] = ['', ['Student No.','Name','Course','Year Level','Requirements Cleared','Overall Status'], $out];
    break;
  case 'summary':
    $a = []; $d = $dateWhere('a.submitted_at', $a);
    $sections[] = ['Admission applications by status', ['Status','Count'], $one("SELECT a.status, COUNT(*) FROM applications a WHERE 1=1 $d GROUP BY a.status ORDER BY FIELD(a.status,'Submitted','Pending','Under Review','For Compliance','Approved','Rejected')", $a)];
    $a = []; $d = $dateWhere('r.requested_at', $a);
    $sections[] = ['Document requests by status', ['Status','Count'], $one("SELECT r.status, COUNT(*) FROM document_requests r WHERE 1=1 $d GROUP BY r.status ORDER BY FIELD(r.status,'Pending','Processing','Approved','For Compliance','Released','Rejected')", $a)];
    $a = []; $d = $dateWhere('r.requested_at', $a);
    $sections[] = ['Document requests by type', ['Document','Requests','Released'], $one("SELECT t.name, COUNT(*), COALESCE(SUM(r.status='Released'),0) FROM document_requests r JOIN document_types t ON t.id=r.document_type_id WHERE 1=1 $d GROUP BY t.id ORDER BY COUNT(*) DESC", $a)];
    $a = []; $d = $dateWhere('s.created_at', $a);
    $sections[] = ['Students registered in period', ['Course','New Students'], $one("SELECT c.name, COUNT(*) FROM students s JOIN courses c ON c.id=s.course_id WHERE 1=1 $d GROUP BY c.id ORDER BY c.name", $a)];
    $a = []; $d = $dateWhere('e.created_at', $a);
    $sections[] = ['Enrollment records created in period', ['Status','Count'], $one("SELECT e.status, COUNT(*) FROM enrollments e WHERE 1=1 $d GROUP BY e.status", $a)];
    break;
}

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="' . $type . '_report_' . date('Ymd') . '.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, [$title . ' — ' . COLLEGE_NAME]); fputcsv($o, ['Generated ' . date('Y-m-d H:i') . ' by ' . $u['name']]); fputcsv($o, []);
    foreach ($sections as [$t, $cols, $rows]) { if ($t) fputcsv($o, [$t]); fputcsv($o, $cols); foreach ($rows as $r) fputcsv($o, array_map('csv_safe', $r)); fputcsv($o, []); }
    log_activity($u['id'], 'report_exported', $type); exit;
}
$courses = $pdo->query('SELECT id,name FROM courses ORDER BY name')->fetchAll();
$dtypes = $pdo->query('SELECT id,name FROM document_types ORDER BY name')->fetchAll();
$has = fn($f) => in_array($f, $fields, true);
$opt = fn($list, $cur) => implode('', array_map(fn($x) => '<option' . ($x === $cur ? ' selected' : '') . '>' . e($x) . '</option>', $list));
$qs = http_build_query($_GET); $desc = [];
if ($has('sy')) $desc[] = "$sy $sem"; if ($from || $to) $desc[] = 'Period: ' . ($from ?: 'start') . ' to ' . ($to ?: 'today');
portal_start('Reports', 'admin', 'reports'); ?>
<div class="card no-print" style="margin-bottom:16px">
  <form method="get"><div class="row" style="align-items:end">
    <div><label>Report</label><select name="type" onchange="this.form.submit()"><?php foreach ($REPORTS as $k => [$t]) echo '<option value="' . $k . '"' . ($k === $type ? ' selected' : '') . '>' . e($t) . '</option>'; ?></select></div>
    <?php if ($has('sy')): ?><div><label>School Year</label><select name="sy"><?= $opt(sy_options(), $sy) ?></select></div><div><label>Semester</label><select name="sem"><?= $opt(SEMESTERS, $sem) ?></select></div><?php endif; ?>
    <?php if ($has('course')): ?><div><label>Course</label><select name="course"><option value="">All</option><?php foreach ($courses as $c) echo '<option value="' . $c['id'] . '"' . ($c['id'] == $course ? ' selected' : '') . '>' . e($c['name']) . '</option>'; ?></select></div><?php endif; ?>
    <?php if ($has('year')): ?><div><label>Year level</label><select name="year"><option value="">All</option><?= $opt(YEAR_LEVELS, $year) ?></select></div><?php endif; ?>
    <?php if ($has('enr_status')): ?><div><label>Status</label><select name="enr_status"><option value="">All</option><?= $opt(['Enrolled','Pending','Dropped','Graduated'], $enrS) ?></select></div><?php endif; ?>
    <?php if ($has('app_status')): ?><div><label>Status</label><select name="app_status"><option value="">All</option><?= $opt(['Submitted','Pending','Under Review','For Compliance','Approved','Rejected'], $appS) ?></select></div><?php endif; ?>
    <?php if ($has('req_status')): ?><div><label>Status</label><select name="req_status"><option value="">All</option><?= $opt(REQUEST_STATUSES, $reqS) ?></select></div><?php endif; ?>
    <?php if ($has('doctype')): ?><div><label>Document</label><select name="doctype"><option value="">All</option><?php foreach ($dtypes as $t) echo '<option value="' . $t['id'] . '"' . ($t['id'] == $docT ? ' selected' : '') . '>' . e($t['name']) . '</option>'; ?></select></div><?php endif; ?>
    <?php if ($has('clr_status')): ?><div><label>Overall status</label><select name="clr_status"><option value="">All</option><?= $opt(['Cleared','Pending','For Verification','Not Cleared','Not Started'], $clrS) ?></select></div><?php endif; ?>
    <?php if ($has('from')): ?><div><label>From</label><input type="date" name="from" value="<?= e($from) ?>"></div><div><label>To</label><input type="date" name="to" value="<?= e($to) ?>"></div><?php endif; ?>
  </div><button class="btn">Generate</button> <button type="button" class="btn btn-green" onclick="window.print()">Print</button> <a class="btn" style="background:#5d6b7a" href="reports.php?<?= e($qs) ?>&export=csv">Export CSV</a></form></div>

<div class="card"><h2 style="margin-top:0"><?= e($title) ?></h2>
  <p class="filters-note"><?= e(implode(' • ', $desc)) ?><?= $desc ? ' • ' : '' ?>Generated <?= date('M d, Y h:i A') ?> by <?= e($u['name']) ?></p>
  <?php foreach ($sections as [$t, $cols, $rows]): ?>
    <?php if ($t) echo '<h3>' . e($t) . '</h3>'; ?>
    <div class="table-wrap"><table><tr><?php foreach ($cols as $c) echo '<th>' . e($c) . '</th>'; ?></tr>
    <?php foreach ($rows as $r) { echo '<tr>'; foreach ($r as $v) echo '<td>' . e($v ?? '—') . '</td>'; echo '</tr>'; }
          if (!$rows) echo '<tr><td colspan="' . count($cols) . '">No records for the selected filters.</td></tr>'; ?></table></div>
    <p class="filters-note"><?= count($rows) ?> record(s)</p>
  <?php endforeach; ?></div>
<?php portal_end();
