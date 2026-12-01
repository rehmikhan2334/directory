<?php
// Member dashboard layout: site header + left navigation + content
// Included after account/_init.php ($me, $myPlan, $myProfile, $counts)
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
    <div class="acct-card ka-side">
      <nav class="acct-nav">
        <span class="kn-label">Overview</span>
        <a href="index.php"<?= $is($cur === 'index.php') ?>><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
        <a href="analytics.php"<?= $is($cur === 'analytics.php') ?>><i class="fa-solid fa-chart-line"></i> Analytics</a>

        <span class="kn-label">My listing</span>
        <a href="listing.php"<?= $is($listingOpen) ?>><i class="fa-solid fa-pen-ruler"></i> Manage listing</a>
        <?php if ($myProfile): ?><a href="<?= url('profile.php?slug=' . urlencode($myProfile['slug'])) ?>" target="_blank"><i class="fa-regular fa-eye"></i> View listing <i class="fa-solid fa-arrow-up-right-from-square kn-ext"></i></a><?php endif; ?>
        <a href="verify.php"<?= $is($cur === 'verify.php') ?>><i class="fa-solid fa-shield-halved"></i> Verification <?php if (!empty($myProfile['verified'])): ?><span class="count ok"><i class="fa-solid fa-check"></i></span><?php endif; ?></a>

        <span class="kn-label">Inbox</span>
        <a href="messages.php"<?= $is($cur === 'messages.php') ?>><i class="fa-regular fa-comments"></i> Messages <?php if (!plan_allows($myPlan, 'chat')): ?><span class="count lock" title="Upgrade to unlock"><i class="fa-solid fa-lock"></i></span><?php elseif ($unreadChats): ?><span class="count hot"><?= $unreadChats ?></span><?php endif; ?></a>
        <a href="leads.php"<?= $is($cur === 'leads.php') ?>><i class="fa-solid fa-inbox"></i> Leads <?php if ($unreadLeads): ?><span class="count hot"><?= $unreadLeads ?></span><?php endif; ?></a>
        <a href="reviews.php"<?= $is($cur === 'reviews.php') ?>><i class="fa-regular fa-star"></i> Reviews</a>
        <a href="notifications.php"<?= $is($cur === 'notifications.php') ?>><i class="fa-regular fa-bell"></i> Notifications <?php $__nc = (int)db_val("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL", [(int)$me['id']]); if ($__nc): ?><span class="count hot"><?= $__nc ?></span><?php endif; ?></a>

        <a class="kn-m" href="posts.php?type=blog"<?= $is($cur === 'posts.php') ?>><i class="fa-regular fa-newspaper"></i> Content</a>
        <details class="kn-d" <?= $cur === 'posts.php' ? 'open' : '' ?>>
          <summary><i class="fa-regular fa-newspaper"></i> Content</summary>
          <?php foreach (['blog' => ['fa-solid fa-pen', 'Articles'], 'event' => ['fa-regular fa-calendar', 'Events'], 'discussion' => ['fa-solid fa-bullhorn', 'Discussions'], 'job' => ['fa-solid fa-briefcase', 'Jobs'], 'coupon' => ['fa-solid fa-tags', 'Deals']] as $t => [$ic, $lb]): ?>
            <a href="posts.php?type=<?= $t ?>"<?= $is($cur === 'posts.php' && $curType === $t) ?>><?= $lb ?> <span class="count"><?= (int)($postCounts[$t] ?? 0) ?></span></a>
          <?php endforeach; ?>
        </details>

        <span class="kn-label">Account</span>
        <a href="billing.php"<?= $is($cur === 'billing.php') ?>><i class="fa-regular fa-credit-card"></i> Plan &amp; billing <span class="kn-plan"><?= e($myPlan['name'] ?? 'Free') ?></span></a>
        <a href="password.php"<?= $is($cur === 'password.php') ?>><i class="fa-solid fa-lock"></i> Password &amp; security</a>
        <a href="<?= url('logout.php') ?>" class="kn-out"><i class="fa-solid fa-arrow-right-from-bracket"></i> Log out</a>
      </nav>
      <script>(function(){var n=document.querySelector('.ka-side .acct-nav'),a=n&&n.querySelector('a.active');if(a&&n.scrollWidth>n.clientWidth)n.scrollLeft=a.offsetLeft-16;})();</script>
    </div>
  </aside>
  <section class="acct-main">
    <div class="acct-title"><h1><?php if (!empty($pageIcon)): ?><i class="<?= e($pageIcon) ?>"></i> <?php endif; ?><?= e($pageTitle ?? 'My Dashboard') ?></h1></div>
