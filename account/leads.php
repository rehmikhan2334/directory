<?php
require '_init.php';
$id = (int)$me['id'];

$leads = db_all("SELECT l.*, lm.is_read, c.name AS category, ci.name AS city
                 FROM leads l JOIN lead_matches lm ON lm.lead_id = l.id
                 LEFT JOIN categories c ON c.id = l.category_id
                 LEFT JOIN cities ci ON ci.id = l.city_id
                 WHERE lm.member_id = ? ORDER BY l.id DESC", [$id]);

// Page khulte hi sab leads "read" mark
db_exec("UPDATE lead_matches SET is_read = 1 WHERE member_id = ?", [$id]);

$pageTitle = 'Leads';
$pageIcon = 'fa-solid fa-inbox';
require '../includes/account_header.php';
?>
<?php if (!$myPlan['receive_leads']): ?>
  <div class="alert alert-info">Aapke current plan mein "Get Quotes" leads shamil nahi hain. <a href="billing.php">Upgrade karein</a>. Profile se aane wale direct messages yahan zaroor aayenge.</div>
<?php endif; ?>
<?php if (!$leads): ?><div class="card empty">Abhi koi lead nahi aayi.</div><?php endif; ?>
<?php foreach ($leads as $l): ?>
  <div class="card lead<?= $l['is_read'] ? '' : ' unread' ?>">
    <div class="lead-head">
      <strong><?= e($l['name']) ?></strong>
      <span class="tag"><?= $l['source'] === 'quote' ? 'Quote Request' : 'Profile Message' ?></span>
      <span class="muted small"><?= date('M d, Y h:i A', strtotime($l['created_at'])) ?></span>
    </div>
    <p><?= nl2br(e($l['message'])) ?></p>
    <p class="meta">
      <span><i class="fa-solid fa-envelope"></i> <a href="mailto:<?= e($l['email']) ?>"><?= e($l['email']) ?></a></span>
      <?php if ($l['phone']): ?><span><i class="fa-solid fa-phone"></i> <?= e($l['phone']) ?></span><?php endif; ?>
      <?php if ($l['category']): ?><span><i class="fa-solid fa-folder"></i> <?= e($l['category']) ?></span><?php endif; ?>
      <?php if ($l['city']): ?><span><i class="fa-solid fa-location-dot"></i> <?= e($l['city']) ?></span><?php endif; ?>
    </p>
  </div>
<?php endforeach; ?>
<?php require '../includes/account_footer.php'; ?>
