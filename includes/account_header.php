<?php
// Member dashboard layout (BD style): site header + left profile sidebar + content
// account/_init.php ke baad include hota hai ($me, $myPlan, $myProfile, $counts)
require __DIR__ . '/header.php';
$cur = basename($_SERVER['SCRIPT_NAME']);
$curSection = $_GET['section'] ?? '';
$curType = $_GET['type'] ?? '';
$listingOpen = in_array($cur, ['listing.php', 'photos.php'], true);
$accountOpen = in_array($cur, ['billing.php', 'password.php'], true);
$is = fn($c) => $c ? ' class="active"' : '';
?>
<div class="acct-wrap container">
  <aside class="acct-side">
    <div class="acct-card">
      <div class="acct-name"><?= e($myProfile['company'] ?? $me['name']) ?></div>
      <div class="acct-avatar"><img src="<?= img_url($myProfile['logo'] ?? '') ?>" alt=""></div>
      <div class="acct-id">
        <b>Member ID #<?= (int)$me['id'] ?><?php if (!empty($myProfile['verified'])): ?> <i class="fa-solid fa-circle-check" style="color:var(--primary)" title="Verified"></i><?php endif; ?></b>
        <span>Plan: <?= e($myPlan['name'] ?? 'Free') ?></span>
        <?php if ($myProfile): ?><a href="<?= url('profile.php?slug=' . urlencode($myProfile['slug'])) ?>" target="_blank"><i class="fa-solid fa-arrow-up-right-from-square"></i> View my listing</a><?php endif; ?>
      </div>
      <nav class="acct-nav">
        <a href="index.php"<?= $is($cur === 'index.php') ?>><i class="fa-solid fa-house"></i> My Dashboard</a>

        <details <?= $listingOpen ? 'open' : '' ?>>
          <summary><i class="fa-solid fa-circle-user"></i> Manage Listing</summary>
          <a href="listing.php?section=basic"<?= $is($cur === 'listing.php' && $curSection === 'basic') ?>>Basic Information</a>
          <a href="listing.php?section=photo"<?= $is($cur === 'listing.php' && $curSection === 'photo') ?>>Profile Photo & Cover</a>
          <a href="listing.php?section=care"<?= $is($cur === 'listing.php' && $curSection === 'care') ?>>Services &amp; Treatments</a>
          <a href="listing.php?section=details"<?= $is($cur === 'listing.php' && $curSection === 'details') ?>>Additional Details</a>
          <a href="listing.php?section=about"<?= $is($cur === 'listing.php' && $curSection === 'about') ?>>About Me</a>
          <a href="photos.php"<?= $is($cur === 'photos.php') ?>>Photo Gallery</a>
        </details>

        <div class="acct-sep"></div>
        <?php foreach (['blog' => ['fa-solid fa-pen', 'Website Blog Articles'], 'event' => ['fa-regular fa-calendar', 'Events'], 'discussion' => ['fa-solid fa-bullhorn', 'Discussions'], 'job' => ['fa-solid fa-briefcase', 'Jobs'], 'coupon' => ['fa-solid fa-tags', 'Deals & Coupons']] as $t => [$ic, $lb]): ?>
          <a href="posts.php?type=<?= $t ?>"<?= $is($cur === 'posts.php' && $curType === $t) ?>><i class="<?= $ic ?>"></i> <?= $lb ?> <span class="count"><?= (int)($postCounts[$t] ?? 0) ?></span></a>
        <?php endforeach; ?>

        <div class="acct-sep"></div>
        <a href="analytics.php"<?= $is($cur === 'analytics.php') ?>><i class="fa-solid fa-chart-line"></i> Analytics</a>
        <a href="notifications.php"<?= $is($cur === 'notifications.php') ?>><i class="fa-regular fa-bell"></i> Notifications <?php $__nc = (int)db_val("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL", [(int)$me['id']]); if ($__nc): ?><span class="count hot"><?= $__nc ?></span><?php endif; ?></a>
        <a href="verify.php"<?= $is($cur === 'verify.php') ?>><i class="fa-solid fa-shield-halved"></i> Verification <?php if (!empty($myProfile['verified'])): ?><span class="count" style="background:#ecfdf5;color:#047857">✓</span><?php endif; ?></a>
        <a href="messages.php"<?= $is($cur === 'messages.php') ?>><i class="fa-regular fa-comments"></i> Messages <?php if ($unreadChats): ?><span class="count hot"><?= $unreadChats ?></span><?php endif; ?></a>
        <a href="leads.php"<?= $is($cur === 'leads.php') ?>><i class="fa-solid fa-inbox"></i> Leads <?php if ($unreadLeads): ?><span class="count hot"><?= $unreadLeads ?></span><?php endif; ?></a>
        <a href="reviews.php"<?= $is($cur === 'reviews.php') ?>><i class="fa-regular fa-star"></i> Reviews</a>

        <div class="acct-sep"></div>
        <details <?= $accountOpen ? 'open' : '' ?>>
          <summary><i class="fa-solid fa-gear"></i> Account</summary>
          <a href="billing.php"<?= $is($cur === 'billing.php') ?>>Plan & Billing</a>
          <a href="password.php"<?= $is($cur === 'password.php') ?>>Password &amp; Security</a>
          <a href="<?= url('logout.php') ?>">Logout</a>
        </details>
      </nav>
    </div>
  </aside>
  <section class="acct-main">
    <div class="acct-title"><h1><?php if (!empty($pageIcon)): ?><i class="<?= e($pageIcon) ?>"></i> <?php endif; ?><?= e($pageTitle ?? 'My Dashboard') ?></h1></div>
