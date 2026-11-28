<?php
require '_init.php';
$id = (int)$me['id'];

$stats = [
    'views'   => (int)($myProfile['views'] ?? 0),
    'leads'   => (int)db_val("SELECT COUNT(*) FROM lead_matches WHERE member_id = ?", [$id]),
    'reviews' => (int)db_val("SELECT COUNT(*) FROM reviews WHERE member_id = ? AND status = 'approved'", [$id]),
    'posts'   => (int)db_val("SELECT COUNT(*) FROM posts WHERE user_id = ?", [$id]),
];
$recentLeads = db_all("SELECT l.*, lm.is_read FROM leads l JOIN lead_matches lm ON lm.lead_id = l.id WHERE lm.member_id = ? ORDER BY l.id DESC LIMIT 5", [$id]);
$pending = db_one("SELECT i.*, p.name AS plan_name FROM invoices i LEFT JOIN plans p ON p.id = i.plan_id WHERE i.user_id = ? AND i.status = 'pending' ORDER BY i.id DESC LIMIT 1", [$id]);

// Profile completeness
$fields = ['company', 'tagline', 'about', 'phone', 'address', 'city_id', 'logo', 'cover', 'hours'];
$filled = 0;
foreach ($fields as $f) if (!empty($myProfile[$f])) $filled++;
$complete = (int)round($filled / count($fields) * 100);

$pageTitle = 'Dashboard';
require '../includes/dash_header.php';
?>
<?php if ($me['status'] === 'pending'): ?><div class="alert alert-info">Aapki listing admin approval ka intezar kar rahi hai.</div><?php endif; ?>
<?php if ($pending): ?><div class="alert alert-info">Pending invoice: <?= e($pending['plan_name']) ?> — <?= money($pending['amount']) ?>. <a href="billing.php">Details</a></div><?php endif; ?>

<div class="card welcome">
  <div><h2>Welcome back, <?= e(explode(' ', $me['name'])[0]) ?> 👋</h2><p>Here's how <?= e($myProfile['company'] ?? 'your business') ?> is doing.</p></div>
  <?php if ($myProfile): ?><a class="btn btn-light" target="_blank" href="<?= url('profile.php?slug=' . urlencode($myProfile['slug'])) ?>"><i class="fa-solid fa-eye"></i> View my listing</a><?php endif; ?>
</div>
<div class="grid grid-4 stats">
  <div class="card stat"><div class="stat-icon"><i class="fa-solid fa-eye"></i></div><div><b><?= number_format($stats['views']) ?></b><span>Profile Views</span></div></div>
  <div class="card stat"><div class="stat-icon"><i class="fa-solid fa-inbox"></i></div><div><b><?= $stats['leads'] ?></b><span>Leads</span></div></div>
  <div class="card stat"><div class="stat-icon"><i class="fa-solid fa-star"></i></div><div><b><?= $stats['reviews'] ?></b><span>Reviews</span></div></div>
  <div class="card stat"><div class="stat-icon"><i class="fa-solid fa-newspaper"></i></div><div><b><?= $stats['posts'] ?></b><span>Posts</span></div></div>
</div>

<div class="grid grid-2">
  <div class="card">
    <h2 class="card-title"><i class="fa-solid fa-list-check"></i> Profile Completeness</h2>
    <div class="progress"><span style="width:<?= $complete ?>%"></span></div>
    <p><?= $complete ?>% complete. <a href="profile.php">Profile update karein</a></p>
    <a class="btn btn-sm" href="profile.php">Complete profile</a>
  </div>
  <div class="card">
    <h2 class="card-title"><i class="fa-solid fa-award"></i> Current Plan: <?= e($myPlan['name']) ?></h2>
    <ul class="features">
      <li>Photos: <?= (int)db_val("SELECT COUNT(*) FROM member_photos WHERE user_id = ?", [$id]) ?> / <?= (int)$myPlan['max_photos'] ?></li>
      <li>Categories: <?= (int)db_val("SELECT COUNT(*) FROM member_categories WHERE user_id = ?", [$id]) ?> / <?= (int)$myPlan['max_categories'] ?></li>
      <li>Posts: <?= $stats['posts'] ?> / <?= (int)$myPlan['max_posts'] ?></li>
    </ul>
    <a class="btn btn-sm" href="billing.php">Upgrade Plan</a>
  </div>
</div>

<div class="card">
  <h2 class="card-title"><i class="fa-solid fa-inbox"></i> Recent Leads</h2>
  <?php if (!$recentLeads): ?><p class="muted">Abhi koi lead nahi.</p><?php else: ?>
  <table class="table">
    <tr><th>Name</th><th>Email</th><th>Message</th><th>Date</th></tr>
    <?php foreach ($recentLeads as $l): ?>
      <tr class="<?= $l['is_read'] ? '' : 'unread' ?>"><td><?= e($l['name']) ?></td><td><?= e($l['email']) ?></td><td><?= e(mb_strimwidth((string)$l['message'], 0, 60, '...')) ?></td><td><?= date('M d', strtotime($l['created_at'])) ?></td></tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>
</div>
<?php require '../includes/dash_footer.php'; ?>
