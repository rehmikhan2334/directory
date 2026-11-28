<?php $u = current_user(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e(($pageTitle ?? '') ? $pageTitle . ' | ' . setting('site_name') : setting('site_name') . ' - ' . setting('site_tagline')) ?></title>
<meta name="description" content="<?= e($metaDesc ?? setting('site_tagline')) ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
<style>:root{--primary:<?= e(setting('primary_color', '#4f46e5')) ?>;}</style>
</head>
<body>
<?php if (!empty($_SESSION['impersonator_id'])): ?>
<div class="impersonate-bar">Aap member ke taur par logged in hain. <a href="<?= url('admin/stop_impersonate.php') ?>">Admin par wapas jayein</a></div>
<?php endif; ?>
<header class="site-header">
  <div class="container nav-wrap">
    <a class="logo" href="<?= url('index.php') ?>"><i class="fa-solid fa-compass"></i> <?= e(setting('site_name')) ?></a>
    <button class="nav-toggle" onclick="document.querySelector('.main-nav').classList.toggle('open')" aria-label="Menu"><i class="fa-solid fa-bars"></i></button>
    <nav class="main-nav">
      <a href="<?= url('search.php') ?>">Browse</a>
      <a href="<?= url('posts.php?type=blog') ?>">Articles</a>
      <a href="<?= url('posts.php?type=event') ?>">Events</a>
      <a href="<?= url('posts.php?type=job') ?>">Jobs</a>
      <a href="<?= url('quote.php') ?>">Get Quotes</a>
      <a href="<?= url('plans.php') ?>">Pricing</a>
      <?php if ($u): ?>
        <a class="btn btn-sm" href="<?= url($u['role'] === 'admin' ? 'admin/index.php' : 'account/index.php') ?>"><i class="fa-solid fa-gauge"></i> Dashboard</a>
        <a href="<?= url('logout.php') ?>">Logout</a>
      <?php else: ?>
        <a href="<?= url('login.php') ?>">Login</a>
        <a class="btn btn-sm" href="<?= url('plans.php') ?>">Join Now</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main>
<div class="container"><?= show_flash() ?></div>
