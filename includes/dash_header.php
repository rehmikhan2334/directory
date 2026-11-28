<?php
// Dashboard layout (admin + member dono ke liye). $menu aur $area set karke include karein.
$u = current_user();
$current = basename($_SERVER['SCRIPT_NAME']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e(($pageTitle ?? 'Dashboard') . ' | ' . setting('site_name')) ?></title>
<meta name="robots" content="noindex">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
<style>:root{--primary:<?= e(setting('primary_color', '#4f46e5')) ?>;}</style>
</head>
<body class="dash-body">
<?php if (!empty($_SESSION['impersonator_id'])): ?>
<div class="impersonate-bar">Aap member ke taur par logged in hain. <a href="<?= url('admin/stop_impersonate.php') ?>">Admin par wapas jayein</a></div>
<?php endif; ?>
<div class="dash">
  <aside class="dash-side" id="dashSide">
    <a class="logo" href="<?= url('index.php') ?>"><i class="fa-solid fa-compass"></i> <?= e(setting('site_name')) ?></a>
    <div class="dash-area"><?= e($area) ?></div>
    <nav>
      <?php foreach ($menu as $file => [$icon, $label]): ?>
        <a class="<?= $current === $file ? 'active' : '' ?>" href="<?= e($file) ?>"><i class="<?= e($icon) ?>"></i> <?= e($label) ?></a>
      <?php endforeach; ?>
      <a href="<?= url('index.php') ?>" target="_blank"><i class="fa-solid fa-arrow-up-right-from-square"></i> View Site</a>
      <a href="<?= url('logout.php') ?>"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
    </nav>
  </aside>
  <div class="dash-main">
    <div class="dash-top">
      <button class="nav-toggle" onclick="document.getElementById('dashSide').classList.toggle('open')" aria-label="Menu"><i class="fa-solid fa-bars"></i></button>
      <h1><?= e($pageTitle ?? 'Dashboard') ?></h1>
      <span class="muted"><i class="fa-solid fa-user"></i> <?= e($u['name']) ?></span>
    </div>
    <div class="dash-content">
      <?= show_flash() ?>
