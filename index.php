<?php $title = 'Home'; require __DIR__ . '/includes/public_header.php'; ?>
<section class="hero" id="home"><div class="container">
  <div style="flex:1;min-width:280px">
    <h1>Welcome to RegiCore</h1>
    <p>The official student records, enrollment, document request, and academic clearance system of <?= e(COLLEGE_NAME) ?>. Apply for admission, track your application, and manage your registrar transactions online.</p>
    <p><a class="btn btn-gold" href="<?= url('public/apply.php') ?>">APPLY FOR ADMISSION</a>
       <a class="btn btn-outline" href="<?= url('authentication/student_login.php') ?>">Student Login</a></p>
  </div>
  <img src="<?= url('assets/images/logo.png') ?>" alt="Talisay City College seal">
</div></section>

<section class="block" id="about"><div class="container">
  <h2>About RegiCore</h2>
  <div class="grid g3">
    <div class="card"><h3>Online Admission</h3><p>Submit your application and upload requirements without lining up. Track progress with your reference number.</p></div>
    <div class="card"><h3>Student Portal</h3><p>View your enrollment information, request official documents, and monitor your academic clearance.</p></div>
    <div class="card"><h3>Registrar Tools</h3><p>Authorized personnel manage records, enrollment, requests, and reports from one secure system.</p></div>
  </div>
</div></section>

<section class="block alt" id="admission"><div class="container">
  <h2>Admission Information</h2>
  <div class="card">
    <ol>
      <li>Click <b>Apply for Admission</b> and complete the online application form.</li>
      <li>Upload your requirements and submit. Save your <b>reference number</b> and <b>tracking PIN</b>.</li>
      <li>Track your status on the <a href="<?= url('public/track.php') ?>">Track Application</a> page.</li>
      <li>If approved, proceed with the college's registration process at the Registrar's Office. Your student account is created by the Registrar's Office.</li>
    </ol>
  </div>
</div></section>

<section class="block" id="requirements"><div class="container">
  <h2>Admission Requirements</h2>
  <div class="card">
    <ul>
      <li>PSA Birth Certificate</li><li>Report Card / Form 138</li>
      <li>Certificate of Good Moral Character</li><li>2×2 ID photo</li>
    </ul>
    <p class="err" style="color:var(--muted)">Sample list — the Registrar's Office should confirm the official requirements and update this section and the application form.</p>
  </div>
</div></section>

<section class="block alt" id="contact"><div class="container">
  <h2>Contact Information</h2>
  <div class="card">
    <p><b><?= e(COLLEGE_NAME) ?></b><br><?= e(COLLEGE_ADDRESS) ?></p>
    <p>Registrar's Office – Email / phone: <i>(to be filled in by the college)</i></p>
  </div>
</div></section>
<?php require __DIR__ . '/includes/public_footer.php'; ?>
