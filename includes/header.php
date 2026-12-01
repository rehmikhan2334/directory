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
<link rel="stylesheet" href="<?= url('assets/css/theme.css') ?>?v=6">
<link rel="stylesheet" href="<?= url('assets/css/modern.css') ?>?v=2">
<link rel="stylesheet" href="<?= url('assets/css/ka.css') ?>?v=2">
<style>:root{--primary:<?= e(setting('primary_color', '#0e5c63')) ?>;--accent:<?= e(setting('accent_color', '#f97316')) ?>;--dark:<?= e(setting('dark_color', '#1f2d41')) ?>;--hero-photo:url('<?= str_replace(["'", '<', '\\'], '', html_entity_decode(img_url(setting('page_hero_image', stock_img(2437296, 1920))))) ?>');}</style>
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
<header class="site-header" id="siteHeader">
  <div class="container nav-wrap">
    <?= site_logo_html() ?>
    <button class="nav-toggle" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="mainNav"><span></span><span></span><span></span></button>
    <nav class="main-nav" id="mainNav" aria-label="Main">
      <?php
      $__self = basename($_SERVER['SCRIPT_NAME']);
      $__drop = [
          'search.php' => ['Find providers', [
              ['search.php', 'fa-solid fa-magnifying-glass', 'All providers', 'Search and filter the full directory'],
              ['search.php?sort=distance&near=1', 'fa-solid fa-location-crosshairs', 'Near me', 'Sort by distance from you'],
              ['locations.php', 'fa-solid fa-map-location-dot', 'Browse by location', 'States and popular cities'],
              ['categories.php', 'fa-solid fa-layer-group', 'Provider types', 'Clinics, therapists, retreats…'],
          ]],
          'treatments.php' => ['Conditions & treatments', array_map(fn($t) => ['search.php?treatment=' . $t['slug'], 'fa-solid fa-notes-medical', $t['name'], ''],
              db_all("SELECT name, slug FROM treatments ORDER BY sort_order, name LIMIT 8"))],
          'resources.php' => ['Learn', [
              ['resources.php', 'fa-solid fa-book-open', 'Resource library', 'Guides, articles and trusted links'],
              ['blog.php', 'fa-regular fa-newspaper', 'Blog', 'Plain-language guides'],
              ['how-it-works.php', 'fa-solid fa-route', 'How it works', 'For patients and providers'],
              ['faq.php', 'fa-regular fa-circle-question', 'FAQ', 'Common questions'],
              ['glossary.php', 'fa-solid fa-spell-check', 'Glossary', 'Terms explained simply'],
          ]],
      ];
      foreach (menu('header') as $mi):
          $base = strtok($mi['url'], '?');
          $isAct = $mi['url'] !== '' && ($__self === $base || (str_contains($mi['url'], '?') && str_ends_with($_SERVER['REQUEST_URI'] ?? '', ltrim($mi['url'], '/'))));
          if (isset($__drop[$base])): [$dTitle, $dItems] = $__drop[$base]; ?>
        <div class="nav-dd<?= $base === 'treatments.php' ? ' nav-dd-wide' : '' ?>">
          <a href="<?= e(link_url($mi['url'])) ?>" class="dd-trigger<?= $isAct ? ' active' : '' ?>" aria-haspopup="true"><?= e($mi['label']) ?> <i class="fa-solid fa-chevron-down"></i></a>
          <div class="dd-panel" role="menu">
            <div class="dd-title"><?= e($dTitle) ?></div>
            <div class="dd-grid">
              <?php foreach ($dItems as [$du, $di, $dl, $dd]): ?><a role="menuitem" href="<?= url($du) ?>"><span class="dd-ic"><i class="<?= $di ?>"></i></span><span><b><?= e($dl) ?></b><?php if ($dd): ?><small><?= e($dd) ?></small><?php endif; ?></span></a><?php endforeach; ?>
            </div>
            <?php if ($base === 'treatments.php'): ?><a class="dd-more" href="<?= url('treatments.php') ?>">All conditions &amp; treatment info <i class="fa-solid fa-arrow-right"></i></a><?php endif; ?>
          </div>
        </div>
          <?php else: ?>
        <a href="<?= e(link_url($mi['url'])) ?>"<?= $isAct ? ' class="active"' : '' ?>><?= e($mi['label']) ?></a>
          <?php endif; endforeach; ?>
      <span class="nav-sep"></span>
      <span class="nav-right">
      <?php if ($u):
          $__isMember = $u['role'] === 'member';
          $__prof = $__isMember ? db_one("SELECT company, logo, slug, verified FROM member_profiles WHERE user_id = ?", [(int)$u['id']]) : null;
          $__plan = $__isMember ? user_plan($u['id']) : null;
          $__av = $u['avatar'] ?: ($__prof['logo'] ?? '');
          $__first = strtok(trim($u['name']), ' ') ?: $u['name'];
          $__roleLabel = ['admin' => 'Administrator', 'staff' => 'Staff', 'member' => 'Provider', 'user' => 'Patient account'][$u['role']] ?? 'Member';
          $__notifUrl = $u['role'] === 'user' ? 'user/notifications.php' : ($__isMember ? 'account/notifications.php' : 'admin/index.php');
          $__n = in_array($u['role'], ['user', 'member'], true) ? (int)db_val("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL", [(int)$u['id']]) : 0;
          $__avHtml = $__av ? '<img src="' . img_url($__av) . '" alt="">' : '<span>' . e(mb_strtoupper(mb_substr($u['name'], 0, 1))) . '</span>'; ?>
        <?php if ($u['role'] !== 'admin' && $u['role'] !== 'staff'): ?>
          <a class="nav-bell" href="<?= url($__notifUrl) ?>" aria-label="Notifications<?= $__n ? " ($__n unread)" : '' ?>"><i class="fa-regular fa-bell"></i><?php if ($__n): ?><span><?= $__n > 9 ? '9+' : $__n ?></span><?php endif; ?></a>
        <?php endif; ?>
        <div class="user-menu">
          <button class="um-trigger" type="button" aria-haspopup="true" aria-expanded="false">
            <span class="um-av"><?= $__avHtml ?><i class="um-dot" title="Active"></i></span>
            <span class="um-hello">Welcome, <?= e($__first) ?></span>
            <i class="fa-solid fa-chevron-down um-caret"></i>
          </button>
          <div class="um-panel" role="menu">
            <div class="um-head">
              <span class="um-av lg"><?= $__avHtml ?></span>
              <div class="um-id">
                <b><?= e($u['name']) ?></b>
                <small><?= e($u['email']) ?></small>
              </div>
            </div>
            <div class="um-meta">
              <div><span>Status</span><b class="ok"><i class="fa-solid fa-circle"></i> <?= e(ucfirst($u['status'])) ?></b></div>
              <div><span>Plan</span><b><?= $__plan ? e($__plan['name']) : e($__roleLabel) ?></b></div>
              <?php if ($__prof): ?><div><span>Listing</span><b><?= $__prof['verified'] ? '<i class="fa-solid fa-circle-check" style="color:var(--primary)"></i> Verified' : 'Not verified' ?></b></div><?php endif; ?>
            </div>
            <a class="btn btn-block um-cta" href="<?= url(dashboard_url($u)) ?>"><i class="fa-solid fa-gauge-high"></i> Go to dashboard</a>
            <nav class="um-links">
              <?php if ($u['role'] === 'user'): ?>
                <a href="<?= url('user/saved.php') ?>"><i class="fa-regular fa-heart"></i> Saved providers</a>
                <a href="<?= url('user/searches.php') ?>"><i class="fa-regular fa-bookmark"></i> Saved searches</a>
                <a href="<?= url('user/enquiries.php') ?>"><i class="fa-regular fa-paper-plane"></i> My enquiries</a>
                <a href="<?= url('user/settings.php') ?>"><i class="fa-solid fa-gear"></i> Account settings</a>
              <?php elseif ($__isMember): ?>
                <?php if ($__prof): ?><a href="<?= url('profile.php?slug=' . urlencode($__prof['slug'])) ?>"><i class="fa-regular fa-eye"></i> View my listing</a><?php endif; ?>
                <a href="<?= url('account/listing.php?section=basic') ?>"><i class="fa-regular fa-pen-to-square"></i> Edit listing</a>
                <a href="<?= url('account/leads.php') ?>"><i class="fa-solid fa-inbox"></i> Enquiries</a>
                <a href="<?= url('account/billing.php') ?>"><i class="fa-regular fa-credit-card"></i> Plan &amp; billing</a>
              <?php else: ?>
                <a href="<?= url('admin/members.php') ?>"><i class="fa-solid fa-users"></i> Members</a>
                <a href="<?= url('admin/settings.php') ?>"><i class="fa-solid fa-gear"></i> Settings</a>
              <?php endif; ?>
            </nav>
            <a class="um-logout" href="<?= url('logout.php') ?>"><i class="fa-solid fa-arrow-right-from-bracket"></i> Log out</a>
          </div>
        </div>
      <?php else: ?>
        <a class="nav-login" href="<?= url('login.php') ?>"<?= $navActive('login.php') ?>>Log in</a>
        <?php if (setting('allow_registration', '1') === '1'): ?><a class="btn" href="<?= url('join.php') ?>">List your practice</a><?php endif; ?>
      <?php endif; ?>
      </span>
    </nav>
  </div>
</header>
<div class="nav-backdrop"></div>
<main>
<div class="container flash-wrap"><?= show_flash() ?></div>
