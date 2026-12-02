<?php
// User (patient) dashboard layout — member dashboard jaisa sidebar
require __DIR__ . '/header.php';
$cur = basename($_SERVER['SCRIPT_NAME']);
$is = fn($c) => $c ? ' class="active"' : '';
?>
<div class="acct-wrap container">
  <aside class="acct-side">
    <div class="acct-card">
      <div class="acct-name"><?= e($me['name']) ?></div>
      <div class="acct-avatar"><img src="<?= img_url($me['avatar'] ?? '') ?>" alt=""></div>
      <div class="acct-id">
        <b>Member since <?= date('M Y', strtotime($me['created_at'])) ?></b>
        <span><?= e($me['email']) ?></span>
      </div>
      <nav class="acct-nav">
        <a href="index.php"<?= $is($cur === 'index.php') ?>><i class="fa-solid fa-house"></i> My Account</a>
        <a href="saved.php"<?= $is($cur === 'saved.php') ?>><i class="fa-regular fa-heart"></i> Saved Providers <span class="count"><?= $favCount ?></span></a>
        <a href="searches.php"<?= $is($cur === 'searches.php') ?>><i class="fa-regular fa-bookmark"></i> Saved Searches</a>
        <a href="notifications.php"<?= $is($cur === 'notifications.php') ?>><i class="fa-regular fa-bell"></i> Notifications <?php if ($notifCount): ?><span class="count hot"><?= $notifCount ?></span><?php endif; ?></a>
        <?php $__chatUnread = (int)db_val("SELECT COALESCE(SUM(visitor_unread), 0) FROM conversations WHERE client_id = ?", [(int)$me['id']]); ?>
        <a href="messages.php"<?= $is($cur === 'messages.php') ?>><i class="fa-regular fa-comments"></i> My Chats <?php if ($__chatUnread): ?><span class="count hot"><?= $__chatUnread ?></span><?php endif; ?></a>
        <a href="enquiries.php"<?= $is($cur === 'enquiries.php') ?>><i class="fa-regular fa-paper-plane"></i> My Enquiries <span class="count"><?= $enqCount ?></span></a>
        <a href="reviews.php"<?= $is($cur === 'reviews.php') ?>><i class="fa-regular fa-star"></i> My Reviews <span class="count"><?= $revCount ?></span></a>
        <div class="acct-sep"></div>
        <a href="settings.php"<?= $is($cur === 'settings.php') ?>><i class="fa-solid fa-gear"></i> Account Settings</a>
        <a href="<?= url('search.php') ?>"><i class="fa-solid fa-magnifying-glass"></i> Find a Provider</a>
        <a href="<?= url('logout.php') ?>"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
      </nav>
    </div>
  </aside>
  <section class="acct-main">
    <div class="acct-title"><h1><?php if (!empty($pageIcon)): ?><i class="<?= e($pageIcon) ?>"></i> <?php endif; ?><?= e($pageTitle ?? 'My Account') ?></h1></div>
