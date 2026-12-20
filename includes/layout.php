<?php
// Usage: portal_start('Title', 'admin'|'student', 'activeKey'); ... portal_end();
function portal_start(string $title, string $portal, string $active = ''): void {
    $u = current_user();
    $items = $portal === 'admin'
      ? ['dashboard'=>'Dashboard','applications'=>'Applications','students'=>'Student Records','enrollment'=>'Enrollment','requests'=>'Document Requests','clearance'=>'Clearance','documents'=>'Documents','reports'=>'Reports','announcements'=>'Announcements','users'=>'Users','logs'=>'Activity Logs']
      : ['dashboard'=>'Dashboard','profile'=>'My Profile','enrollment'=>'Enrollment','requests'=>'Document Requests','clearance'=>'Clearance','documents'=>'Digital Documents'];
    $superOnly = ['users', 'logs'];
    ?><!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | <?= APP_NAME ?></title><link rel="icon" href="<?= url('assets/images/logo.png') ?>">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>"></head><body>
<div class="app"><aside class="sidebar">
  <div class="brand"><img src="<?= url('assets/images/logo.png') ?>" alt=""><span><b><?= APP_NAME ?></b><small><?= $portal === 'admin' ? 'Registrar Portal' : 'Student Portal' ?></small></span></div>
  <?php foreach ($items as $k => $lbl): if (in_array($k, $superOnly, true) && $u['role'] !== 'super_admin') continue; ?>
    <a href="<?= url("$portal/$k.php") ?>" class="<?= $active === $k ? 'active' : '' ?>"><?= e($lbl) ?></a>
  <?php endforeach; ?>
  <a href="<?= url('authentication/logout.php') ?>">Log out</a>
</aside><div class="main">
  <div class="top"><b><?= e($title) ?></b><span><a href="<?= url('authentication/change_password.php') ?>" style="margin-right:12px;font-size:.85rem">Change password</a><?= e($u['name']) ?> <small style="color:var(--muted)">(<?= e(str_replace('_',' ',$u['role'])) ?>)</small></span></div>
  <div class="content">
  <div class="print-head"><img src="<?= url('assets/images/logo.png') ?>" alt=""><div><b><?= e(COLLEGE_NAME) ?></b><br>Registrar's Office &bull; <?= APP_NAME ?><br><?= e(COLLEGE_ADDRESS) ?></div></div>
  <?= flash_render() ?>
<?php }
function portal_end(): void { echo '</div></div></div></body></html>'; }
