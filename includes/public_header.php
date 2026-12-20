<?php require_once __DIR__ . '/functions.php';
$page = basename($_SERVER['SCRIPT_NAME'], '.php'); $title = $title ?? 'Home'; ?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | <?= APP_NAME ?> – <?= COLLEGE_NAME ?></title>
<link rel="icon" href="<?= url('assets/images/logo.png') ?>">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
<script src="<?= url('assets/js/app.js') ?>" defer></script>
</head><body>
<div class="topbar"><div class="container"><?= e(COLLEGE_NAME) ?> • <?= e(COLLEGE_ADDRESS) ?></div></div>
<header class="navbar"><div class="container">
  <a class="brand" href="<?= url('index.php') ?>"><img src="<?= url('assets/images/logo.png') ?>" alt="TCC logo">
    <span><b><?= APP_NAME ?></b><small><?= e(COLLEGE_NAME) ?> • Registrar's Office</small></span></a>
  <button class="menu-toggle" aria-label="Menu">☰</button>
  <nav class="menu">
    <a href="<?= url('index.php#home') ?>">Home</a>
    <a href="<?= url('index.php#about') ?>">About RegiCore</a>
    <a href="<?= url('index.php#admission') ?>">Admission Information</a>
    <a href="<?= url('index.php#requirements') ?>">Requirements</a>
    <a href="<?= url('index.php#contact') ?>">Contact</a>
    <a href="<?= url('public/track.php') ?>" class="<?= $page==='track'?'active':'' ?>">Track Application</a>
    <a href="<?= url('authentication/student_login.php') ?>">Student Login</a>
    <a href="<?= url('public/apply.php') ?>" class="cta">Apply for Admission</a>
  </nav>
</div></header>
