<?php
$title = 'Apply for Admission';
require_once __DIR__ . '/../includes/functions.php';

$requirements = [   // sample list – confirm with Registrar
  'psa'       => 'PSA Birth Certificate',
  'card'      => 'Report Card / Form 138',
  'goodmoral' => 'Certificate of Good Moral Character',
  'photo'     => '2x2 ID Photo',
];
$courses = db()->query('SELECT * FROM courses WHERE is_active=1 ORDER BY name')->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $_SESSION['old'] = $_POST;
    $req = ['student_type','course_id','family_name','given_name','sex','civil_status','birth_date','place_of_birth','citizenship','barangay','city_municipality','province','contact_no','email'];
    foreach ($req as $f) if (post($f) === '') $errors[] = 'Please fill in all required fields (' . str_replace('_',' ',$f) . ').';
    $errors = array_unique($errors);

    if (!filter_var(post('email'), FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if (!preg_match('/^[0-9+\-\s]{7,20}$/', post('contact_no'))) $errors[] = 'Enter a valid contact number.';
    if (!in_array(post('student_type'), ['New','Transferee','Shiftee','Continuing','Returnee'], true)) $errors[] = 'Invalid student type.';
    if (!in_array(post('sex'), ['Male','Female','LGBTQIA++'], true)) $errors[] = 'Invalid sex selection.';
    $bd = DateTime::createFromFormat('Y-m-d', post('birth_date'));
    if (!$bd || $bd > new DateTime('-10 years')) $errors[] = 'Enter a valid date of birth.';
    if (empty($_POST['consent'])) $errors[] = 'You must give consent to the processing of your personal information.';
    if (empty($_POST['confirm'])) $errors[] = 'Please confirm the accuracy of your application.';
    $course = db()->prepare('SELECT id FROM courses WHERE id=? AND is_active=1');
    $course->execute([(int)post('course_id')]);
    if (!$course->fetch()) $errors[] = 'Select a valid course.';

    if (!$errors) {
        $dup = db()->prepare("SELECT 1 FROM applications a JOIN applicants p ON p.id=a.applicant_id
            WHERE p.family_name=? AND p.given_name=? AND p.birth_date=? AND a.school_year=? AND a.status NOT IN ('Rejected') LIMIT 1");
        $dup->execute([post('family_name'), post('given_name'), post('birth_date'), CURRENT_SCHOOL_YEAR]);
        if ($dup->fetch()) $errors[] = 'An application for this applicant already exists for this school year. Use the Track Application page.';
    }

    $uploaded = [];
    if (!$errors) {
        try {
            foreach ($requirements as $key => $lbl)
                if (isset($_FILES[$key]) && ($f = save_upload($_FILES[$key], 'applications'))) $uploaded[$lbl] = $f;
        } catch (RuntimeException $ex) { $errors[] = $ex->getMessage(); }
    }

    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $pwd = post('is_pwd') === '1' ? 1 : 0;
            $n = fn($k) => post($k) !== '' ? post($k) : null;
            $pdo->prepare('INSERT INTO applicants (family_name,given_name,middle_name,name_ext,sex,civil_status,birth_date,place_of_birth,religion,citizenship,purok_sitio,barangay,city_municipality,province,zip_code,contact_no,email,is_pwd,disability,father_family_name,father_given_name,father_middle_name,father_name_ext,mother_family_name,mother_given_name,mother_middle_name,parent_contact_no,lrn) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([post('family_name'),post('given_name'),$n('middle_name'),$n('name_ext'),post('sex'),post('civil_status'),post('birth_date'),post('place_of_birth'),$n('religion'),post('citizenship'),$n('purok_sitio'),post('barangay'),post('city_municipality'),post('province'),$n('zip_code'),post('contact_no'),post('email'),$pwd,$pwd ? $n('disability') : null,$n('father_family_name'),$n('father_given_name'),$n('father_middle_name'),$n('father_name_ext'),$n('mother_family_name'),$n('mother_given_name'),$n('mother_middle_name'),$n('parent_contact_no'),$n('lrn')]);
            $aid = (int)$pdo->lastInsertId();

            $edu = $pdo->prepare('INSERT INTO applicant_education (applicant_id,level,school_name,school_address,academic_year) VALUES (?,?,?,?,?)');
            foreach (['elem'=>'Elementary','jhs'=>'Junior High School / ALS','shs'=>'Senior High School','college'=>'College'] as $p => $lvl)
                if (post($p.'_school') !== '') $edu->execute([$aid,$lvl,post($p.'_school'),post($p.'_address'),post($p.'_year')]);

            $pin = (string)random_int(100000, 999999);
            do { $ref = 'TCC-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
                 $c = $pdo->prepare('SELECT 1 FROM applications WHERE reference_no=?'); $c->execute([$ref]); } while ($c->fetch());
            $pdo->prepare('INSERT INTO applications (reference_no,applicant_id,course_id,student_type,school_year,semester,year_level,tracking_pin_hash,consent_given) VALUES (?,?,?,?,?,?,?,?,1)')
                ->execute([$ref,$aid,(int)post('course_id'),post('student_type'),CURRENT_SCHOOL_YEAR,'First Sem.','1st Year',password_hash($pin, PASSWORD_DEFAULT)]);
            $appId = (int)$pdo->lastInsertId();

            $fs = $pdo->prepare('INSERT INTO application_files (application_id,requirement,original_name,stored_path,mime_type,file_size) VALUES (?,?,?,?,?,?)');
            foreach ($uploaded as $lbl => $f) $fs->execute([$appId,$lbl,$f['original'],$f['stored'],$f['mime'],$f['size']]);
            $pdo->commit();
            log_activity(null, 'application_submitted', $ref);
            unset($_SESSION['old']);
            $_SESSION['submitted'] = ['ref' => $ref, 'pin' => $pin];
            redirect('public/apply.php?done=1');
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            foreach ($uploaded as $f) @unlink(UPLOAD_DIR . $f['stored']);
            $errors[] = 'Could not save your application. Please try again.';
        }
    }
}

require __DIR__ . '/../includes/public_header.php';

if (isset($_GET['done']) && !empty($_SESSION['submitted'])):
    $s = $_SESSION['submitted']; unset($_SESSION['submitted']); ?>
<div class="form-card" style="text-align:center">
  <h2>Application submitted!</h2>
  <p>Please write down or screenshot these. You need <b>both</b> to track your application.</p>
  <div class="card" style="display:inline-block;text-align:left">
    <p>Reference No.: <b style="font-size:1.3rem"><?= e($s['ref']) ?></b></p>
    <p>Tracking PIN: <b style="font-size:1.3rem"><?= e($s['pin']) ?></b></p>
  </div>
  <p>This PIN is shown only once. Submitting an application does not create a student account.</p>
  <a class="btn" href="<?= url('public/track.php') ?>">Track my application</a>
</div>
<?php require __DIR__ . '/../includes/public_footer.php'; exit; endif;
$sel = fn($k, $v) => (($_SESSION['old'][$k] ?? '') === $v) ? 'selected' : '';
$chk = fn($k, $v) => (($_SESSION['old'][$k] ?? '') === $v) ? 'checked' : '';
?>
<div class="form-card">
  <h2>Online Student Application</h2>
  <p style="color:var(--muted)">School Year <?= e(CURRENT_SCHOOL_YEAR) ?>. Fields marked * are required.</p>
  <?php foreach ($errors as $er) echo '<div class="alert alert-error">' . e($er) . '</div>'; ?>
  <div class="steps"><span>1 Personal</span><span>2 Contact</span><span>3 Family</span><span>4 Education</span><span>5 Program</span><span>6 Requirements</span><span>7 Review</span></div>

  <form id="applyForm" method="post" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>

    <div class="step"><fieldset><legend>Personal Information</legend>
      <div class="row">
        <div><label>Family Name *</label><input type="text" name="family_name" required maxlength="60" value="<?= old('family_name') ?>"></div>
        <div><label>Given Name *</label><input type="text" name="given_name" required maxlength="60" value="<?= old('given_name') ?>"></div>
        <div><label>Middle Name</label><input type="text" name="middle_name" maxlength="60" value="<?= old('middle_name') ?>"></div>
        <div><label>Name Ext. (e.g. Jr., III)</label><input type="text" name="name_ext" maxlength="10" value="<?= old('name_ext') ?>"></div>
      </div>
      <div class="row">
        <div><label>Date of Birth *</label><input type="date" name="birth_date" required value="<?= old('birth_date') ?>"></div>
        <div><label>Age</label><input type="text" id="age" readonly></div>
        <div><label>Place of Birth (City/Municipality, Province) *</label><input type="text" name="place_of_birth" required value="<?= old('place_of_birth') ?>"></div>
      </div>
      <div class="row">
        <div><label>Religion</label><input type="text" name="religion" value="<?= old('religion') ?>"></div>
        <div><label>Citizenship *</label><input type="text" name="citizenship" required value="<?= old('citizenship') ?: 'Filipino' ?>"></div>
        <div><label>Sex *</label><select name="sex" required><option value="">Select</option>
          <?php foreach (['Male','Female','LGBTQIA++'] as $o) echo "<option {$sel('sex',$o)}>$o</option>"; ?></select></div>
        <div><label>Civil Status *</label><select name="civil_status" required><option value="">Select</option>
          <?php foreach (['Single','Married','Widowed','Separated','Single Mom','Single Dad'] as $o) echo "<option {$sel('civil_status',$o)}>$o</option>"; ?></select></div>
      </div>
      <div class="row">
        <div><label>P.W.D.?</label><div class="radio-group">
          <label><input type="radio" name="is_pwd" value="0" <?= $chk('is_pwd','1') ? '' : 'checked' ?>> No</label>
          <label><input type="radio" name="is_pwd" value="1" <?= $chk('is_pwd','1') ?>> Yes</label></div></div>
        <div><label>If yes, state disability</label><input type="text" name="disability" disabled maxlength="150"></div>
        <div><label>LRN (if available)</label><input type="text" name="lrn" maxlength="20" value="<?= old('lrn') ?>"></div>
      </div>
    </fieldset></div>

    <div class="step"><fieldset><legend>Contact Information</legend>
      <div class="row">
        <div><label>Purok/Sitio</label><input type="text" name="purok_sitio" value="<?= old('purok_sitio') ?>"></div>
        <div><label>Barangay *</label><input type="text" name="barangay" required value="<?= old('barangay') ?>"></div>
        <div><label>City/Municipality *</label><input type="text" name="city_municipality" required value="<?= old('city_municipality') ?>"></div>
        <div><label>Province *</label><input type="text" name="province" required value="<?= old('province') ?>"></div>
        <div><label>Zip Code</label><input type="text" name="zip_code" maxlength="10" value="<?= old('zip_code') ?>"></div>
      </div>
      <div class="row">
        <div><label>Student's Contact No. *</label><input type="tel" name="contact_no" required value="<?= old('contact_no') ?>"></div>
        <div><label>Email Address *</label><input type="email" name="email" required value="<?= old('email') ?>"></div>
      </div>
    </fieldset></div>

    <div class="step"><fieldset><legend>Family / Parent Information</legend>
      <p style="margin:0 0 8px;font-weight:600">Father's Name</p>
      <div class="row">
        <div><label>Family Name</label><input type="text" name="father_family_name" value="<?= old('father_family_name') ?>"></div>
        <div><label>Given Name</label><input type="text" name="father_given_name" value="<?= old('father_given_name') ?>"></div>
        <div><label>Middle Name</label><input type="text" name="father_middle_name" value="<?= old('father_middle_name') ?>"></div>
        <div><label>Name Ext.</label><input type="text" name="father_name_ext" maxlength="10" value="<?= old('father_name_ext') ?>"></div>
      </div>
      <p style="margin:0 0 8px;font-weight:600">Mother's Maiden Name</p>
      <div class="row">
        <div><label>Family Name</label><input type="text" name="mother_family_name" value="<?= old('mother_family_name') ?>"></div>
        <div><label>Given Name</label><input type="text" name="mother_given_name" value="<?= old('mother_given_name') ?>"></div>
        <div><label>Middle Name</label><input type="text" name="mother_middle_name" value="<?= old('mother_middle_name') ?>"></div>
        <div><label>Parent's Contact No.</label><input type="tel" name="parent_contact_no" value="<?= old('parent_contact_no') ?>"></div>
      </div>
    </fieldset></div>

    <div class="step"><fieldset><legend>Preliminary Education (complete name of school, do not abbreviate)</legend>
      <?php foreach (['elem'=>'Elementary','jhs'=>'Junior High School / Alternative Learning System (ALS)','shs'=>'Senior High School'] as $p => $lbl): ?>
      <p style="margin:6px 0;font-weight:600"><?= $lbl ?></p>
      <div class="row">
        <div><label>School Name</label><input type="text" name="<?= $p ?>_school" value="<?= old($p.'_school') ?>"></div>
        <div><label>School's Address (City/Municipality, Province)</label><input type="text" name="<?= $p ?>_address" value="<?= old($p.'_address') ?>"></div>
        <div><label>Academic Year</label><input type="text" name="<?= $p ?>_year" placeholder="e.g. 2021-2022" value="<?= old($p.'_year') ?>"></div>
      </div>
      <?php endforeach; ?>
      <div id="collegeEdu"><p style="margin:6px 0;font-weight:600">College (for Transferees only)</p>
      <div class="row">
        <div><label>School Name</label><input type="text" name="college_school"></div>
        <div><label>School's Address</label><input type="text" name="college_address"></div>
        <div><label>Academic Year</label><input type="text" name="college_year"></div>
      </div></div>
    </fieldset></div>

    <div class="step"><fieldset><legend>Intended Course / Program</legend>
      <div class="row">
        <div><label>Student Type *</label><select name="student_type" required>
          <?php foreach (['New','Transferee','Shiftee','Continuing','Returnee'] as $o) echo "<option {$sel('student_type',$o)}>$o</option>"; ?></select></div>
        <div><label>Course / Program *</label><select name="course_id" required><option value="">Select</option>
          <?php foreach ($courses as $c): ?><option value="<?= $c['id'] ?>" <?= $sel('course_id',(string)$c['id']) ?>><?= e($c['name'] . ($c['major'] ? ' – Major: '.$c['major'] : '')) ?></option><?php endforeach; ?></select></div>
        <div><label>School Year</label><input type="text" value="<?= e(CURRENT_SCHOOL_YEAR) ?>" readonly></div>
      </div>
    </fieldset></div>

    <div class="step"><fieldset><legend>Application Requirements (PDF, JPG or PNG, max 3 MB each)</legend>
      <div class="row">
      <?php foreach ($requirements as $k => $lbl): ?>
        <div><label><?= e($lbl) ?></label><input type="file" name="<?= $k ?>" accept=".pdf,.jpg,.jpeg,.png"></div>
      <?php endforeach; ?>
      </div>
      <p style="color:var(--muted);font-size:.85rem">Missing a file? You can still submit; the Registrar's Office may mark your application "For Compliance".</p>
    </fieldset></div>

    <div class="step"><fieldset><legend>Review and Confirmation</legend>
      <div id="review" class="table-wrap"></div>
      <div class="consent" style="margin-top:14px">
        <label style="display:flex;gap:8px;color:var(--text);font-weight:500"><input type="checkbox" name="consent" value="1" required>
        I give my consent to <?= e(COLLEGE_NAME) ?> to process, release, and retain my personal information in accordance with the Data Privacy Act of 2012 during my stay in the College.</label>
        <label style="display:flex;gap:8px;color:var(--text);font-weight:500;margin-top:8px"><input type="checkbox" name="confirm" value="1" required>
        I confirm that all information provided is true and correct.</label>
      </div>
    </fieldset></div>

    <div class="nav-btns">
      <button type="button" class="btn" data-prev style="background:#7a8896">Back</button>
      <span>
        <button type="button" class="btn" data-next>Next</button>
        <button type="submit" class="btn btn-green" id="submitBtn">Submit Application</button>
      </span>
    </div>
  </form>
</div>
<script>
// show Next on steps 1-6, Submit only on the last step; hide Back on first step
document.addEventListener('DOMContentLoaded',()=>{
  const tabs=[...document.querySelectorAll('.steps span')], f=document.getElementById('applyForm');
  const upd=()=>{const i=tabs.findIndex(t=>t.classList.contains('on')),last=i===tabs.length-1;
    f.querySelector('[data-next]').style.display=last?'none':'';f.querySelector('#submitBtn').style.display=last?'':'none';
    f.querySelector('[data-prev]').style.visibility=i===0?'hidden':'visible';};
  new MutationObserver(upd).observe(document.querySelector('.steps'),{subtree:true,attributes:true,attributeFilter:['class']});upd();
});
</script>
<?php unset($_SESSION['old']); require __DIR__ . '/../includes/public_footer.php'; ?>
