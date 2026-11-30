<?php
$u = current_user();
$currentPage = basename($_SERVER['SCRIPT_NAME']);
$navActive = fn($file, $extra = true) => ($currentPage === $file && $extra) ? ' class="active"' : '';
// Maintenance mode: admin/staff ke ilawa sab ko notice
if (setting('maintenance_mode') === '1' && !is_admin() && !in_array($currentPage, ['login.php'], true)) {
    http_response_code(503);
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . e(setting('site_name')) . '</title>'
       . '<link rel="stylesheet" href="' . url('assets/css/style.css') . '"></head><body><div class="container" style="min-height:100vh;display:grid;place-items:center;text-align:center">'
       . '<div><h1>We\'ll be back soon</h1><p class="muted">' . e(setting('site_name')) . ' is under maintenance. Please check back shortly.</p></div></div></body></html>';
    exit;
}
?>
<!DOCTYPE html>
<html lang="en" data-base="<?= e(BASE_URL) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e(($pageTitle ?? '') ? $pageTitle . ' | ' . setting('site_name') : (setting('meta_title') ?: setting('site_name') . ' - ' . setting('site_tagline'))) ?></title>
<meta name="description" content="<?= e($metaDesc ?? setting('site_tagline')) ?>">
<?php if (!empty($noindex)): ?><meta name="robots" content="noindex, nofollow"><?php endif; ?>
<?php
$__title = ($pageTitle ?? '') ? $pageTitle . ' | ' . setting('site_name') : (setting('meta_title') ?: setting('site_name') . ' - ' . setting('site_tagline'));
if (!isset($canonical)) {
    $__q = array_diff_key($_GET, array_flip(['sort', 'utm_source', 'utm_medium', 'utm_campaign', 'fbclid', 'gclid', 'state_slug', 'slug', 'treatment']));
    $__p = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
    $canonical = site_base_url() . $__p . ($__q && !preg_match('#^/(provider|blog|page|treatment|providers)/#', $__p) ? '?' . http_build_query($__q) : '');
    if (preg_match('#\.php$#', $__p) && (isset($_GET['slug']) || isset($_GET['treatment']))) $canonical = site_base_url() . url(ltrim($__p, '/') . '?' . (isset($_GET['slug']) ? 'slug=' . urlencode($_GET['slug']) : 'treatment=' . urlencode($_GET['treatment'])));
}
$__canon = $canonical;
$__img = $ogImage ?? (setting('site_logo') ? img_url(setting('site_logo')) : '');
if ($__img !== '' && !preg_match('#^https?://#', $__img)) $__img = site_base_url() . $__img;
?>
<link rel="canonical" href="<?= e($__canon) ?>">
<meta property="og:site_name" content="<?= e(setting('site_name')) ?>">
<meta property="og:title" content="<?= e($__title) ?>">
<meta property="og:description" content="<?= e($metaDesc ?? setting('site_tagline')) ?>">
<meta property="og:type" content="<?= e($ogType ?? 'website') ?>">
<meta property="og:url" content="<?= e($__canon) ?>">
<?php if ($__img): ?><meta property="og:image" content="<?= e($__img) ?>"><?php endif; ?>
<meta name="twitter:card" content="<?= $__img ? 'summary_large_image' : 'summary' ?>">
<?php foreach ((array)($jsonLd ?? []) as $__ld): ?><script type="application/ld+json"><?= json_encode($__ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
<?php endforeach; ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>?v=5">
<link rel="stylesheet" href="<?= url('assets/css/theme.css') ?>?v=5">
<style>:root{--primary:<?= e(setting('primary_color', '#0e5c63')) ?>;--accent:<?= e(setting('accent_color', '#f97316')) ?>;--dark:<?= e(setting('dark_color', '#1f2d41')) ?>;}</style>
<?php if (setting('favicon')): ?><link rel="icon" href="<?= img_url(setting('favicon')) ?>"><?php else: ?>
<link rel="icon" type="image/svg+xml" href="<?= url('assets/brand/favicon.svg') ?>"><link rel="icon" type="image/png" sizes="32x32" href="<?= url('assets/brand/favicon-32.png') ?>"><link rel="apple-touch-icon" href="<?= url('assets/brand/apple-touch-icon.png') ?>"><?php endif; ?>
<meta name="theme-color" content="<?= e(setting('primary_color', '#0e5c63')) ?>">
<?php if (preg_match('/^G-[A-Z0-9]+$/', setting('google_analytics'))): ?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?= e(setting('google_analytics')) ?>"></script>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','<?= e(setting('google_analytics')) ?>');</script>
<?php endif; ?>
</head>
<body>
<?php if (!empty($_SESSION['impersonator_id'])): ?>
<div class="impersonate-bar"><i class="fa-solid fa-user-secret"></i> Aap member ke taur par logged in hain. <a href="<?= url('admin/stop_impersonate.php') ?>">Admin par wapas jayein</a></div>
<?php endif; ?>
<?php if (setting('demo_mode') === '1'): ?>
<div class="demo-bar"><i class="fa-solid fa-flask"></i> Demo site — provider listings, reviews and people shown here are fictional samples, not real healthcare providers.</div>
<?php endif; ?>
<div class="topbar">
  <div class="container">
    <div class="tb-left"><i class="fa-regular fa-envelope"></i> <?= e(setting('contact_email')) ?><?php if (setting('contact_phone')): ?> &nbsp;·&nbsp; <i class="fa-solid fa-phone"></i> <?= e(setting('contact_phone')) ?><?php endif; ?></div>
    <div class="tb-links">
      <?php foreach (['facebook_url' => 'fa-facebook-f', 'instagram_url' => 'fa-instagram', 'linkedin_url' => 'fa-linkedin-in', 'twitter_url' => 'fa-x-twitter'] as $k => $ic): if (setting($k)): ?><a href="<?= e(setting($k)) ?>" target="_blank" rel="noopener" aria-label="<?= e($k) ?>"><i class="fa-brands <?= $ic ?>"></i></a><?php endif; endforeach; ?>
      <a href="<?= url('contact.php') ?>">Contact</a>
    </div>
  </div>
</div>
<header class="site-header">
  <div class="container nav-wrap">
    <?= site_logo_html() ?>
    <button class="nav-toggle" onclick="document.querySelector('.main-nav').classList.toggle('open')" aria-label="Menu"><i class="fa-solid fa-bars"></i></button>
    <nav class="main-nav">
      <?php foreach (menu('header') as $mi): $isAct = $mi['url'] !== '' && str_ends_with($_SERVER['REQUEST_URI'], ltrim($mi['url'], '/')); ?>
        <a href="<?= e(link_url($mi['url'])) ?>"<?= $isAct ? ' class="active"' : '' ?>><?= e($mi['label']) ?></a>
      <?php endforeach; ?>
      <span class="nav-sep"></span>
      <?php if ($u): ?>
        <a href="<?= url('logout.php') ?>">Logout</a>
        <a class="btn" href="<?= url(dashboard_url($u)) ?>"><i class="fa-solid fa-gauge"></i> <?= $u['role'] === 'user' ? 'My Account' : 'Dashboard' ?></a>
      <?php else: ?>
        <a class="nav-login" href="<?= url('login.php') ?>"<?= $navActive('login.php') ?>><i class="fa-solid fa-right-to-bracket"></i> Login</a>
        <?php if (setting('allow_registration', '1') === '1'): ?><a class="btn" href="<?= url('join.php') ?>"><i class="fa-solid fa-plus"></i> List Your Practice</a><?php endif; ?>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main>
<div class="container flash-wrap"><?= show_flash() ?></div>
