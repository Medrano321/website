<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/layout.php';
$u = require_admin(['super_admin', 'registrar']);
$pdo = db(); $id = (int)($_GET['id'] ?? 0); $s = null;
if ($id) { $st = $pdo->prepare('SELECT * FROM students WHERE id=?'); $st->execute([$id]); $s = $st->fetch();
  if (!$s) { flash('error', 'Student not found.'); redirect('admin/students.php'); } }
$courses = $pdo->query('SELECT id,name,major FROM courses WHERE is_active=1 ORDER BY name')->fetchAll();
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $f = [];
    foreach (['student_no','family_name','given_name','middle_name','name_ext','sex','birth_date','email','contact_no','address','lrn','section','year_level','status'] as $k) $f[$k] = post($k);
    $f['course_id'] = (int)post('course_id');
    foreach (['student_no','family_name','given_name','sex','birth_date','year_level'] as $k) if ($f[$k] === '') $err[] = 'Please fill in all required fields.';
    if ($f['student_no'] !== '' && !preg_match('/^\d{4}-\d{3,6}$/', $f['student_no'])) $err[] = 'Student number format should look like 2026-0002.';
    if (!in_array($f['sex'], ['Male','Female','LGBTQIA++'], true)) $err[] = 'Select a valid sex.';
    if (!in_array($f['year_level'], YEAR_LEVELS, true)) $err[] = 'Select a valid year level.';
    if (!in_array($f['status'], ['Regular','Irregular'], true)) $err[] = 'Select Regular or Irregular.';
    if (!DateTime::createFromFormat('Y-m-d', $f['birth_date'])) $err[] = 'Enter a valid birth date.';
    if ($f['email'] !== '' && !filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Enter a valid email.';
    $c = $pdo->prepare('SELECT 1 FROM courses WHERE id=?'); $c->execute([$f['course_id']]); if (!$c->fetch()) $err[] = 'Select a course.';
    if (!$err) {
        $d = $pdo->prepare('SELECT id FROM students WHERE (student_no=? OR (family_name=? AND given_name=? AND birth_date=?)) AND id<>?');
        $d->execute([$f['student_no'], $f['family_name'], $f['given_name'], $f['birth_date'], $id]);
        if ($d->fetch()) $err[] = 'Duplicate record: that student number, or a student with the same name and birth date, already exists.';
    }
    if (!$err) {
        $n = fn($v) => $v !== '' ? $v : null;
        try {
            $pdo->beginTransaction();
            if ($s) {
                $pdo->prepare('UPDATE students SET student_no=?,lrn=?,family_name=?,given_name=?,middle_name=?,name_ext=?,sex=?,birth_date=?,email=?,contact_no=?,address=?,course_id=?,year_level=?,section=?,status=? WHERE id=?')
                    ->execute([$f['student_no'],$n($f['lrn']),$f['family_name'],$f['given_name'],$n($f['middle_name']),$n($f['name_ext']),$f['sex'],$f['birth_date'],$n($f['email']),$n($f['contact_no']),$n($f['address']),$f['course_id'],$f['year_level'],$n($f['section']),$f['status'],$id]);
                if ($s['user_id']) $pdo->prepare('UPDATE users SET username=?, full_name=?, email=? WHERE id=?')
                    ->execute([$f['student_no'], $f['given_name'] . ' ' . $f['family_name'], $n($f['email']), $s['user_id']]);
                log_activity($u['id'], 'student_edited', $f['student_no']);
                flash('success', 'Student record updated.'); $go = $id;
            } else {
                $uid = null; $temp = '';
                if (!empty($_POST['create_account'])) {
                    $temp = random_password();
                    $pdo->prepare('INSERT INTO users (username,password_hash,full_name,email,role) VALUES (?,?,?,?,"student")')
                        ->execute([$f['student_no'], password_hash($temp, PASSWORD_DEFAULT), $f['given_name'] . ' ' . $f['family_name'], $n($f['email'])]);
                    $uid = (int)$pdo->lastInsertId();
                }
                $pdo->prepare('INSERT INTO students (user_id,student_no,lrn,family_name,given_name,middle_name,name_ext,sex,birth_date,email,contact_no,address,course_id,year_level,section,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
                    ->execute([$uid,$f['student_no'],$n($f['lrn']),$f['family_name'],$f['given_name'],$n($f['middle_name']),$n($f['name_ext']),$f['sex'],$f['birth_date'],$n($f['email']),$n($f['contact_no']),$n($f['address']),$f['course_id'],$f['year_level'],$n($f['section']),$f['status']]);
                $go = (int)$pdo->lastInsertId();
                log_activity($u['id'], 'student_added', $f['student_no']);
                flash('success', 'Student added.' . ($temp ? " Username: {$f['student_no']} — Temporary password: $temp (shown only once)." : ''));
            }
            $pdo->commit(); redirect('admin/student_view.php?id=' . $go);
        } catch (PDOException $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); $err[] = 'Could not save (the student number or username may already be in use).'; }
    }
    $s = array_merge($s ?? [], $f);
}
$v = fn($k, $d = '') => e($s[$k] ?? $d);
portal_start($id ? 'Edit Student' : 'Add Student', 'admin', 'students'); ?>
<div class="card" style="max-width:900px">
  <?php foreach (array_unique($err) as $x) echo '<div class="alert alert-error">' . e($x) . '</div>'; ?>
  <form method="post"><?= csrf_field() ?>
    <div class="row">
      <div><label>Student No. *</label><input type="text" name="student_no" required value="<?= $v('student_no') ?>" placeholder="2026-0002"></div>
      <div><label>LRN</label><input type="text" name="lrn" maxlength="20" value="<?= $v('lrn') ?>"></div>
    </div>
    <div class="row">
      <div><label>Family Name *</label><input type="text" name="family_name" required value="<?= $v('family_name') ?>"></div>
      <div><label>Given Name *</label><input type="text" name="given_name" required value="<?= $v('given_name') ?>"></div>
      <div><label>Middle Name</label><input type="text" name="middle_name" value="<?= $v('middle_name') ?>"></div>
      <div><label>Name Ext.</label><input type="text" name="name_ext" maxlength="10" value="<?= $v('name_ext') ?>"></div>
    </div>
    <div class="row">
      <div><label>Sex *</label><select name="sex" required><option value="">Select</option><?php foreach (['Male','Female','LGBTQIA++'] as $o) echo '<option' . (($s['sex'] ?? '') === $o ? ' selected' : '') . '>' . $o . '</option>'; ?></select></div>
      <div><label>Date of Birth *</label><input type="date" name="birth_date" required value="<?= $v('birth_date') ?>"></div>
      <div><label>Email</label><input type="email" name="email" value="<?= $v('email') ?>"></div>
      <div><label>Contact No.</label><input type="tel" name="contact_no" value="<?= $v('contact_no') ?>"></div>
    </div>
    <div class="row"><div><label>Address</label><input type="text" name="address" value="<?= $v('address') ?>"></div></div>
    <div class="row">
      <div><label>Course *</label><select name="course_id" required><option value="">Select</option><?php foreach ($courses as $c) echo '<option value="' . $c['id'] . '"' . ((int)($s['course_id'] ?? 0) === (int)$c['id'] ? ' selected' : '') . '>' . e($c['name'] . ($c['major'] ? ' – ' . $c['major'] : '')) . '</option>'; ?></select></div>
      <div><label>Year Level *</label><select name="year_level" required><option value="">Select</option><?php foreach (YEAR_LEVELS as $y) echo '<option' . (($s['year_level'] ?? '') === $y ? ' selected' : '') . '>' . $y . '</option>'; ?></select></div>
      <div><label>Section</label><input type="text" name="section" maxlength="20" value="<?= $v('section') ?>"></div>
      <div><label>Status</label><select name="status"><?php foreach (['Regular','Irregular'] as $o) echo '<option' . (($s['status'] ?? 'Regular') === $o ? ' selected' : '') . '>' . $o . '</option>'; ?></select></div>
    </div>
    <?php if (!$id): ?><label style="display:flex;gap:8px;align-items:center;color:var(--text)"><input type="checkbox" name="create_account" value="1" checked> Create a student portal account (username = student number)</label><?php endif; ?>
    <p><button class="btn btn-green">Save</button> <a class="btn" style="background:#7a8896" href="<?= $id ? 'student_view.php?id=' . $id : 'students.php' ?>">Cancel</a></p>
  </form>
</div>
<?php portal_end();
