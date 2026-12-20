<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
$u = require_admin();
$id = (int)($_GET['id'] ?? 0);
$pdo = db();
$load = function () use ($pdo, $id) {
    $st = $pdo->prepare('SELECT a.*, p.*, a.id AS app_id, a.status AS app_status, c.name AS course_name, c.major
        FROM applications a JOIN applicants p ON p.id=a.applicant_id JOIN courses c ON c.id=a.course_id WHERE a.id=?');
    $st->execute([$id]); return $st->fetch();
};
$app = $load();
if (!$app) { flash('error', 'Application not found.'); redirect('admin/applications.php'); }
$canDecide = in_array($u['role'], ['super_admin', 'registrar'], true);
$studentQ = $pdo->prepare('SELECT * FROM students WHERE applicant_id=?'); $studentQ->execute([$app['applicant_id']]);
$student = $studentQ->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post('action');

    if ($action === 'status') {
        $new = post('status'); $remarks = post('remarks');
        $allowed = ['Pending','Under Review','For Compliance','Approved','Rejected'];
        if (!in_array($new, $allowed, true)) { flash('error', 'Invalid status.'); }
        elseif (in_array($new, ['Approved','Rejected'], true) && !$canDecide) { flash('error', 'Only the Registrar or Super Admin can approve or reject applications.'); }
        elseif (in_array($new, ['For Compliance','Rejected'], true) && $remarks === '') { flash('error', 'Please enter remarks/instructions for this status.'); }
        elseif ($student && $new !== 'Approved') { flash('error', 'This applicant is already registered as a student; status cannot be changed.'); }
        else {
            $pdo->prepare('UPDATE applications SET status=?, remarks=?, reviewed_by=? WHERE id=?')->execute([$new, $remarks !== '' ? $remarks : null, $u['id'], $id]);
            log_activity($u['id'], 'application_status', $app['reference_no'] . ' -> ' . $new);
            flash('success', 'Status updated to ' . $new . '.');
        }
        redirect('admin/application_view.php?id=' . $id);
    }

    if ($action === 'register') {
        if (!$canDecide) { flash('error', 'You are not allowed to register students.'); redirect('admin/application_view.php?id=' . $id); }
        if ($app['app_status'] !== 'Approved') { flash('error', 'Only approved applications can be registered.'); redirect('admin/application_view.php?id=' . $id); }
        if ($student) { flash('error', 'Already registered.'); redirect('admin/application_view.php?id=' . $id); }
        $year = post('year_level'); $section = post('section'); $custom = post('student_no');
        if (!in_array($year, ['1st Year','2nd Year','3rd Year','4th Year','5th Year'], true)) { flash('error', 'Select a year level.'); redirect('admin/application_view.php?id=' . $id); }
        if ($custom !== '' && !preg_match('/^\d{4}-\d{3,6}$/', $custom)) { flash('error', 'Student number format should look like 2026-0002.'); redirect('admin/application_view.php?id=' . $id); }
        $dup = $pdo->prepare('SELECT student_no FROM students WHERE family_name=? AND given_name=? AND birth_date=?');
        $dup->execute([$app['family_name'], $app['given_name'], $app['birth_date']]);
        if ($d = $dup->fetch()) { flash('error', 'A student with the same name and birth date already exists (' . $d['student_no'] . '). Duplicate record not created.'); redirect('admin/application_view.php?id=' . $id); }
        try {
            $pdo->beginTransaction();
            if ($custom !== '') {
                $c = $pdo->prepare('SELECT 1 FROM students WHERE student_no=?'); $c->execute([$custom]);
                if ($c->fetch()) throw new RuntimeException('That student number is already used.');
                $no = $custom;
            } else {
                $y = date('Y');
                $last = $pdo->prepare("SELECT student_no FROM students WHERE student_no LIKE ? ORDER BY student_no DESC LIMIT 1 FOR UPDATE");
                $last->execute([$y . '-%']);
                $n = $last->fetchColumn();
                $no = $y . '-' . str_pad((string)(($n ? (int)substr($n, 5) : 0) + 1), 4, '0', STR_PAD_LEFT);
            }
            $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789'; $temp = '';
            for ($i = 0; $i < 10; $i++) $temp .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            $full = $app['given_name'] . ' ' . $app['family_name'];
            $pdo->prepare('INSERT INTO users (username,password_hash,full_name,email,role) VALUES (?,?,?,?,"student")')
                ->execute([$no, password_hash($temp, PASSWORD_DEFAULT), $full, $app['email']]);
            $uid = (int)$pdo->lastInsertId();
            $addr = trim(implode(', ', array_filter([$app['purok_sitio'], $app['barangay'], $app['city_municipality'], $app['province'], $app['zip_code']])));
            $pdo->prepare('INSERT INTO students (user_id,applicant_id,student_no,lrn,family_name,given_name,middle_name,name_ext,sex,birth_date,email,contact_no,address,course_id,year_level,section,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,"Regular")')
                ->execute([$uid,$app['applicant_id'],$no,$app['lrn'],$app['family_name'],$app['given_name'],$app['middle_name'],$app['name_ext'],$app['sex'],$app['birth_date'],$app['email'],$app['contact_no'],$addr,$app['course_id'],$year,$section !== '' ? $section : null]);
            $pdo->commit();
            log_activity($u['id'], 'student_registered', $no . ' from ' . $app['reference_no']);
            flash('success', "Student registered. Student No.: $no — Temporary password: $temp (shown only once; give it to the student, who should change it).");
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash('error', $ex instanceof RuntimeException ? $ex->getMessage() : 'Could not register the student.');
        }
        redirect('admin/application_view.php?id=' . $id);
    }
}

$files = $pdo->prepare('SELECT * FROM application_files WHERE application_id=?'); $files->execute([$id]); $files = $files->fetchAll();
$edu = $pdo->prepare('SELECT * FROM applicant_education WHERE applicant_id=?'); $edu->execute([$app['applicant_id']]); $edu = $edu->fetchAll();
$row = fn($l, $v) => '<tr><th style="width:38%">' . e($l) . '</th><td>' . e($v ?? '—') . '</td></tr>';
portal_start('Application ' . $app['reference_no'], 'admin', 'applications'); ?>
<p><a href="applications.php">&larr; Back to applications</a> &nbsp; <button class="btn btn-sm no-print" onclick="window.print()">Print</button></p>
<div class="grid g2">
  <div class="card"><h3>Applicant <?= badge($app['app_status']) ?></h3><table>
    <?= $row('Name', trim($app['family_name'] . ', ' . $app['given_name'] . ' ' . $app['middle_name'] . ' ' . $app['name_ext'])) ?>
    <?= $row('Sex / Civil status', $app['sex'] . ' / ' . $app['civil_status']) ?>
    <?= $row('Date / place of birth', date('M d, Y', strtotime($app['birth_date'])) . ' — ' . $app['place_of_birth']) ?>
    <?= $row('Religion / citizenship', ($app['religion'] ?: '—') . ' / ' . $app['citizenship']) ?>
    <?= $row('Address', implode(', ', array_filter([$app['purok_sitio'], $app['barangay'], $app['city_municipality'], $app['province'], $app['zip_code']]))) ?>
    <?= $row('Contact / email', $app['contact_no'] . ' / ' . $app['email']) ?>
    <?= $row('PWD', $app['is_pwd'] ? 'Yes — ' . $app['disability'] : 'No') ?>
    <?= $row('LRN', $app['lrn']) ?>
    <?= $row('Father', trim(($app['father_given_name'] ?? '') . ' ' . ($app['father_middle_name'] ?? '') . ' ' . ($app['father_family_name'] ?? '') . ' ' . ($app['father_name_ext'] ?? '')) ?: null) ?>
    <?= $row('Mother (maiden)', trim(($app['mother_given_name'] ?? '') . ' ' . ($app['mother_middle_name'] ?? '') . ' ' . ($app['mother_family_name'] ?? '')) ?: null) ?>
    <?= $row("Parent's contact", $app['parent_contact_no']) ?>
  </table></div>
  <div>
    <div class="card"><h3>Application</h3><table>
      <?= $row('Reference No.', $app['reference_no']) ?><?= $row('Student type', $app['student_type']) ?>
      <?= $row('Course', $app['course_name'] . ($app['major'] ? ' — ' . $app['major'] : '')) ?>
      <?= $row('School year / semester', $app['school_year'] . ' / ' . $app['semester']) ?>
      <?= $row('Submitted', date('M d, Y h:i A', strtotime($app['submitted_at']))) ?>
      <?= $row('Remarks', $app['remarks']) ?></table></div>
    <div class="card" style="margin-top:16px"><h3>Preliminary Education</h3><table>
      <?php foreach ($edu as $x) echo '<tr><th>' . e($x['level']) . '</th><td>' . e($x['school_name'] . ' — ' . $x['school_address'] . ' (' . $x['academic_year'] . ')') . '</td></tr>'; if (!$edu) echo '<tr><td>None provided.</td></tr>'; ?></table></div>
    <div class="card" style="margin-top:16px"><h3>Uploaded Requirements</h3>
      <?php foreach ($files as $f): ?><p><?= e($f['requirement']) ?>: <a target="_blank" href="file.php?id=<?= (int)$f['id'] ?>"><?= e($f['original_name']) ?></a></p><?php endforeach; if (!$files) echo '<p>No files uploaded.</p>'; ?></div>
  </div>
</div>

<div class="card no-print" style="margin-top:16px"><h3>Update Status</h3>
  <?php if ($student): ?><div class="alert alert-success">Registered as student <b><?= e($student['student_no']) ?></b>.</div>
  <?php else: ?>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="status">
    <div class="row"><div><label>New status</label><select name="status">
      <?php foreach (['Pending','Under Review','For Compliance','Approved','Rejected'] as $s) echo '<option' . ($s === $app['app_status'] ? ' selected' : '') . '>' . $s . '</option>'; ?></select></div>
    <div style="grid-column:span 2"><label>Remarks / instructions (required for For Compliance and Rejected; shown to the applicant)</label><textarea name="remarks" rows="2"><?= e($app['remarks']) ?></textarea></div></div>
    <button class="btn">Save Status</button>
    <?php if (!$canDecide) echo '<small style="color:var(--muted)"> Approve/Reject requires the Registrar or Super Admin role.</small>'; ?>
  </form>
  <?php endif; ?>
</div>

<?php if (!$student && $app['app_status'] === 'Approved' && $canDecide): ?>
<div class="card no-print" style="margin-top:16px"><h3>Register as Official Student</h3>
  <p style="color:var(--muted)">Do this only after the applicant completes the college's registration process. This creates the student record and a student portal account (username = student number).</p>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="register">
    <div class="row">
      <div><label>Year level</label><select name="year_level" required><option value="">Select</option><?php foreach (['1st Year','2nd Year','3rd Year','4th Year','5th Year'] as $y) echo '<option' . ($y === $app['year_level'] ? ' selected' : '') . '>' . $y . '</option>'; ?></select></div>
      <div><label>Section</label><input type="text" name="section" maxlength="20"></div>
      <div><label>Student No. (leave blank to auto-generate)</label><input type="text" name="student_no" placeholder="e.g. 2026-0002"></div>
    </div>
    <button class="btn btn-green">Register Student &amp; Create Account</button>
  </form></div>
<?php endif; ?>
<?php portal_end();
