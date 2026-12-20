<?php
$title = 'Track Application';
require_once __DIR__ . '/../includes/functions.php';
$app = null; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $ref = strtoupper(post('reference_no')); $pin = post('pin');
    $key = 'track:' . ($_SERVER['REMOTE_ADDR'] ?? '');
    if (login_locked($key)) {
        $error = 'Too many attempts. Please wait 15 minutes and try again.';
    } else {
        $st = db()->prepare('SELECT a.*, p.family_name, p.given_name, c.name AS course
            FROM applications a JOIN applicants p ON p.id=a.applicant_id JOIN courses c ON c.id=a.course_id WHERE a.reference_no=?');
        $st->execute([$ref]);
        $row = $st->fetch();
        if ($row && password_verify($pin, $row['tracking_pin_hash'])) { $app = $row; unset($_SESSION['attempts'][$key]); }
        else { login_fail($key); $error = 'Reference number or PIN is incorrect.'; }
    }
}
$instructions = [
  'Submitted' => 'Your application was received and is waiting to be checked.',
  'Pending' => 'Your application is in the queue for review.',
  'Under Review' => 'The Registrar\'s Office is reviewing your application and requirements.',
  'For Compliance' => 'Additional requirements are needed. Please follow the remarks below and visit or contact the Registrar\'s Office.',
  'Approved' => 'Congratulations! Proceed with the college\'s registration process at the Registrar\'s Office. Your student account will be created by the office.',
  'Rejected' => 'Your application was not approved. See remarks below or contact the Registrar\'s Office.',
];
require __DIR__ . '/../includes/public_header.php'; ?>
<div class="form-card" style="max-width:620px">
  <h2>Track Your Application</h2>
  <?php if ($error) echo '<div class="alert alert-error">' . e($error) . '</div>'; ?>
  <?php if ($app): ?>
    <table>
      <tr><th>Reference No.</th><td><?= e($app['reference_no']) ?></td></tr>
      <tr><th>Applicant</th><td><?= e($app['given_name'] . ' ' . $app['family_name']) ?></td></tr>
      <tr><th>Course</th><td><?= e($app['course']) ?></td></tr>
      <tr><th>Submitted</th><td><?= e(date('M d, Y h:i A', strtotime($app['submitted_at']))) ?></td></tr>
      <tr><th>Status</th><td><?= badge($app['status']) ?></td></tr>
    </table>
    <div class="alert alert-info"><?= e($instructions[$app['status']] ?? '') ?></div>
    <?php if ($app['remarks']): ?><div class="alert alert-warning"><b>Remarks:</b> <?= nl2br(e($app['remarks'])) ?></div><?php endif; ?>
  <?php endif; ?>
  <form method="post"><?= csrf_field() ?>
    <div class="row"><div><label>Reference Number</label><input type="text" name="reference_no" required placeholder="TCC-2026-XXXXXX"></div>
    <div><label>Tracking PIN</label><input type="password" name="pin" required inputmode="numeric" maxlength="6"></div></div>
    <button class="btn">Check Status</button>
  </form>
</div>
<?php require __DIR__ . '/../includes/public_footer.php'; ?>
