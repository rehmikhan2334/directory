<?php
require '_init.php';
$saved = saved_providers((int)$me['id']);
$recentEnq = db_all("SELECT l.*, (SELECT p.company FROM lead_matches lm JOIN member_profiles p ON p.user_id = lm.member_id WHERE lm.lead_id = l.id LIMIT 1) AS company
                     FROM leads l WHERE l.user_id = ? ORDER BY l.id DESC LIMIT 5", [(int)$me['id']]);
$recent = db_all(member_select_sql() . " JOIN recently_viewed rv ON rv.member_id = u.id WHERE rv.user_id = ? AND u.status = 'active' ORDER BY rv.viewed_at DESC LIMIT 4", [(int)$me['id']]);
// Recommendations: providers sharing treatments with saved/viewed providers (real DB matches only)
$recs = db_all(member_select_sql() . " WHERE u.role = 'member' AND u.status = 'active'
    AND u.id NOT IN (SELECT member_id FROM favorites WHERE user_id = ?) AND u.id NOT IN (SELECT member_id FROM recently_viewed WHERE user_id = ?)
    AND EXISTS (SELECT 1 FROM member_treatments a JOIN member_treatments b ON b.treatment_id = a.treatment_id
                WHERE a.user_id = u.id AND b.user_id IN (SELECT member_id FROM favorites WHERE user_id = ? UNION SELECT member_id FROM recently_viewed WHERE user_id = ?))
    ORDER BY p.verified DESC, avg_rating DESC LIMIT 4", [(int)$me['id'], (int)$me['id'], (int)$me['id'], (int)$me['id']]);
$pageTitle = 'Welcome, ' . strtok($me['name'], ' ');
$pageIcon = 'fa-solid fa-house';
require '../includes/user_header.php';
?>
<div class="grid grid-4 stats">
  <a class="card stat" href="saved.php"><div class="stat-icon"><i class="fa-regular fa-heart"></i></div><div><b><?= $favCount ?></b><span>Saved providers</span></div></a>
  <a class="card stat" href="enquiries.php"><div class="stat-icon"><i class="fa-regular fa-paper-plane"></i></div><div><b><?= $enqCount ?></b><span>Enquiries sent</span></div></a>
  <a class="card stat" href="notifications.php"><div class="stat-icon"><i class="fa-regular fa-bell"></i></div><div><b><?= $notifCount ?></b><span>Unread notifications</span></div></a>
  <a class="card stat" href="reviews.php"><div class="stat-icon"><i class="fa-regular fa-star"></i></div><div><b><?= $revCount ?></b><span>Reviews written</span></div></a>
</div>

<div class="panel">
  <div class="panel-head"><h2>Saved providers</h2><a href="saved.php">View all</a></div>
  <div class="panel-body">
  <?php if (!$saved): ?>
    <p class="muted">You haven't saved any providers yet. Tap the <i class="fa-regular fa-heart"></i> on a provider profile to save it here.</p>
    <a class="btn btn-sm" href="<?= url('search.php') ?>">Find a provider</a>
  <?php else: ?>
    <div class="grid grid-3"><?php foreach (array_slice($saved, 0, 4) as $m) include '../includes/pro_card.php'; ?></div>
  <?php endif; ?>
  </div>
</div>

<?php if ($recent): ?>
<div class="panel">
  <div class="panel-head"><h2>Recently viewed</h2></div>
  <div class="panel-body"><div class="grid grid-4"><?php foreach ($recent as $m) include '../includes/pro_card.php'; ?></div></div>
</div>
<?php endif; ?>
<?php if ($recs): ?>
<div class="panel">
  <div class="panel-head"><h2>You might also look at</h2><span class="muted small">Based on conditions listed by providers you saved or viewed</span></div>
  <div class="panel-body"><div class="grid grid-4"><?php foreach ($recs as $m) include '../includes/pro_card.php'; ?></div></div>
</div>
<?php endif; ?>

<div class="panel">
  <div class="panel-head"><h2>Recent enquiries</h2><a href="enquiries.php">View all</a></div>
  <div class="panel-body">
  <?php if (!$recentEnq): ?><p class="muted">No enquiries yet.</p><?php else: ?>
  <table class="table"><thead><tr><th>Date</th><th>Provider</th><th>Message</th></tr></thead><tbody>
  <?php foreach ($recentEnq as $l): ?><tr><td><?= date('M j, Y', strtotime($l['created_at'])) ?></td><td><?= e($l['company'] ?: 'Matched providers') ?></td><td><?= e(mb_strimwidth($l['message'], 0, 80, '…')) ?></td></tr><?php endforeach; ?>
  </tbody></table><?php endif; ?>
  </div>
</div>
<?php require '../includes/account_footer.php'; ?>
