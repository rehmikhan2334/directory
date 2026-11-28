<?php
$u = current_user();
$currentPage = basename($_SERVER['SCRIPT_NAME']);
$navActive = fn($file, $extra = true) => ($currentPage === $file && $extra) ? ' class="active"' : '';
$curType = $_GET['type'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e(($pageTitle ?? '') ? $pageTitle . ' | ' . setting('site_name') : setting('site_name') . ' - ' . setting('site_tagline')) ?></title>
<meta name="description" content="<?= e($metaDesc ?? setting('site_tagline')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>?v=2">
<style>:root{--primary:<?= e(setting('primary_color', '#4f46e5')) ?>;}</style>
</head>
<body>
<?php if (!empty($_SESSION['impersonator_id'])): ?>
<div class="impersonate-bar"><i class="fa-solid fa-user-secret"></i> Aap member ke taur par logged in hain. <a href="<?= url('admin/stop_impersonate.php') ?>">Admin par wapas jayein</a></div>
<?php endif; ?>
<header class="site-header">
  <div class="container nav-wrap">
    <a class="logo" href="<?= url('index.php') ?>"><span class="logo-mark"><i class="fa-solid fa-location-dot"></i></span> <?= e(setting('site_name')) ?></a>
    <button class="nav-toggle" onclick="document.querySelector('.main-nav').classList.toggle('open')" aria-label="Menu"><i class="fa-solid fa-bars"></i></button>
    <nav class="main-nav">
      <a href="<?= url('search.php') ?>"<?= $navActive('search.php') ?>>Explore</a>
      <a href="<?= url('posts.php?type=event') ?>"<?= $navActive('posts.php', $curType === 'event') ?>>Events</a>
      <a href="<?= url('posts.php?type=coupon') ?>"<?= $navActive('posts.php', $curType === 'coupon') ?>>Deals</a>
      <a href="<?= url('posts.php?type=job') ?>"<?= $navActive('posts.php', $curType === 'job') ?>>Jobs</a>
      <a href="<?= url('posts.php?type=blog') ?>"<?= $navActive('posts.php', $curType === 'blog') ?>>Blog</a>
      <a href="<?= url('quote.php') ?>"<?= $navActive('quote.php') ?>>Get Quotes</a>
      <span class="nav-sep"></span>
      <?php if ($u): ?>
        <a href="<?= url('logout.php') ?>">Logout</a>
        <a class="btn" href="<?= url($u['role'] === 'admin' ? 'admin/index.php' : 'account/index.php') ?>"><i class="fa-solid fa-gauge"></i> Dashboard</a>
      <?php else: ?>
        <a href="<?= url('login.php') ?>"<?= $navActive('login.php') ?>>Sign In</a>
        <a class="btn" href="<?= url('plans.php') ?>"><i class="fa-solid fa-plus"></i> List Your Business</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main>
<div class="container flash-wrap"><?= show_flash() ?></div>
