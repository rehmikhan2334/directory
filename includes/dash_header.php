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
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>?v=2">
<style>:root{--primary:<?= e(setting('primary_color', '#4f46e5')) ?>;}</style>
</head>
<body class="dash-body">
<?php if (!empty($_SESSION['impersonator_id'])): ?>
<div class="impersonate-bar"><i class="fa-solid fa-user-secret"></i> Aap member ke taur par logged in hain. <a href="<?= url('admin/stop_impersonate.php') ?>">Admin par wapas jayein</a></div>
<?php endif; ?>
<div class="dash">
  <aside class="dash-side" id="dashSide">
    <a class="logo" href="<?= url('index.php') ?>"><span class="logo-mark"><i class="fa-solid fa-location-dot"></i></span> <?= e(setting('site_name')) ?></a>
    <div class="dash-area"><?= e($area) ?></div>
    <nav>
      <?php foreach ($menu as $file => [$icon, $label]): ?>
        <a class="<?= $current === $file ? 'active' : '' ?>" href="<?= e($file) ?>"><i class="<?= e($icon) ?>"></i> <?= e($label) ?></a>
      <?php endforeach; ?>
      <div class="nav-label">General</div>
      <a href="<?= url('index.php') ?>" target="_blank"><i class="fa-solid fa-arrow-up-right-from-square"></i> View Website</a>
      <a href="<?= url('logout.php') ?>"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
    </nav>
    <div class="dash-user">
      <div class="avatar"><?= e(mb_strtoupper(mb_substr($u['name'], 0, 1))) ?></div>
      <div><b style="color:#fff"><?= e($u['name']) ?></b><br><span style="color:#64748b"><?= e($u['email']) ?></span></div>
    </div>
  </aside>
  <div class="dash-main">
    <div class="dash-top">
      <button class="nav-toggle" onclick="document.getElementById('dashSide').classList.toggle('open')" aria-label="Menu"><i class="fa-solid fa-bars"></i></button>
      <h1><?= e($pageTitle ?? 'Dashboard') ?></h1>
      <a class="btn btn-sm btn-light" href="<?= url('index.php') ?>" target="_blank"><i class="fa-solid fa-globe"></i> <span>Website</span></a>
    </div>
    <div class="dash-content">
      <?= show_flash() ?>
