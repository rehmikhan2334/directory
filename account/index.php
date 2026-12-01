<?php
require '_init.php';
$id = (int)$me['id'];

$stats = [
    ['fa-solid fa-eye', number_format((int)($myProfile['views'] ?? 0)), 'Profile Views'],
    ['fa-solid fa-inbox', (int)db_val("SELECT COUNT(*) FROM lead_matches WHERE member_id = ?", [$id]), 'Leads'],
    ['fa-regular fa-comments', (int)db_val("SELECT COUNT(*) FROM conversations WHERE member_id = ?", [$id]), 'Chats'],
    ['fa-solid fa-star', (int)db_val("SELECT COUNT(*) FROM reviews WHERE member_id = ? AND status = 'approved'", [$id]), 'Reviews'],
];
$pending = db_one("SELECT i.*, p.name AS plan_name FROM invoices i LEFT JOIN plans p ON p.id = i.plan_id WHERE i.user_id = ? AND i.status = 'pending' ORDER BY i.id DESC LIMIT 1", [$id]);
$recentChats = db_all("SELECT c.*, (SELECT body FROM chat_messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) last_body
                       FROM conversations c WHERE c.member_id = ? ORDER BY c.last_message_at DESC LIMIT 4", [$id]);

$fields = ['company', 'tagline', 'about', 'phone', 'address', 'city_id', 'logo', 'cover', 'hours'];
$filled = 0;
foreach ($fields as $f) if (!empty($myProfile[$f])) $filled++;
$complete = (int)round($filled / count($fields) * 100);

$pageTitle = 'My Dashboard';
$pageIcon = 'fa-solid fa-house';
require '../includes/account_header.php';
?>
<?php if ($me['status'] === 'pending'): ?><div class="alert alert-info">Your listing is awaiting admin approval. It will appear in search as soon as it is approved.</div><?php endif; ?>
<?php if ($pending): ?><div class="alert alert-info">Pending invoice: <b><?= e($pending['plan_name']) ?></b> — <?= money($pending['amount']) ?>. <a href="billing.php">View details</a></div><?php endif; ?>

<div class="grid grid-4 stats">
  <?php foreach ($stats as [$ic, $v, $l]): ?><div class="card stat"><div class="stat-icon"><i class="<?= $ic ?>"></i></div><div><b><?= $v ?></b><span><?= $l ?></span></div></div><?php endforeach; ?>
</div>

<div class="panel">
  <div class="panel-head"><h2><i class="fa-regular fa-pen-to-square"></i> Publish Content</h2></div>
  <div class="panel-body">
    <div class="publish-grid">
      <?php foreach (['blog' => ['fa-solid fa-pen', 'Website Blog Article'], 'event' => ['fa-regular fa-calendar', 'Event'], 'discussion' => ['fa-solid fa-bullhorn', 'Discussion'], 'job' => ['fa-solid fa-briefcase', 'Job'], 'coupon' => ['fa-solid fa-tags', 'Deal / Coupon']] as $t => [$ic, $lb]): ?>
        <a class="publish-item" href="posts.php?type=<?= $t ?>&new=1"><span class="pi"><i class="<?= $ic ?>"></i></span><span><?= $lb ?><small><?= (int)($postCounts[$t] ?? 0) ?> published</small></span></a>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div class="grid grid-2">
  <div class="panel" style="margin:0">
    <div class="panel-head"><h2><i class="fa-solid fa-circle-user"></i> Manage Listing</h2></div>
    <div class="panel-body">
      <?php $p = $myProfile ?: []; require __DIR__ . '/../includes/listing_steps.php'; $__done = count(array_filter($stepDone)); $__total = count($steps) - count(array_filter($stepLocked)); $__pct = (int)round($__done / max(1, $__total) * 100); $__next = array_key_first(array_filter($stepDone, fn($d) => !$d)); ?>
      <div class="wiz-bar" style="margin-top:0"><span style="width:<?= $__pct ?>%"></span></div>
      <p class="small muted" style="margin:8px 0 14px"><?= $__pct ?>% complete · <?= $__done ?> of <?= $__total ?> steps</p>
      <div class="listing-btns">
        <?php foreach ($steps as $k => [$lb, $ic]): ?>
          <a href="<?= $k === 'gallery' ? 'photos.php' : 'listing.php?section=' . $k ?>"><i class="<?= $ic ?>"></i> <?= e($lb) ?> <?php if (!empty($stepLocked[$k])): ?><i class="fa-solid fa-lock" style="color:#c2410c;margin-left:auto" title="Upgrade to unlock"></i><?php elseif (!empty($stepDone[$k])): ?><i class="fa-solid fa-circle-check" style="color:#059669;margin-left:auto"></i><?php else: ?><i class="fa-solid fa-chevron-right"></i><?php endif; ?></a>
        <?php endforeach; ?>
      </div>
      <?php if ($__next): ?><a class="btn btn-block" style="margin-top:14px;justify-content:center" href="<?= $__next === 'gallery' ? 'photos.php' : 'listing.php?section=' . $__next ?>">Continue: <?= e($steps[$__next][0]) ?> <i class="fa-solid fa-arrow-right"></i></a><?php endif; ?>
    </div>
  </div>
  <div class="panel" style="margin:0">
    <div class="panel-head"><h2><i class="fa-solid fa-gear"></i> Account Details</h2></div>
    <div class="panel-body">
      <p style="text-align:center;font-weight:700;color:var(--ink);font-size:16px"><?= e($me['name']) ?></p>
      <ul class="acct-list">
        <li><i class="fa-solid fa-circle-check"></i> Status: <b style="text-transform:capitalize"><?= e($me['status']) ?></b></li>
        <li><i class="fa-regular fa-calendar"></i> Join Date: <b><?= date('m/d/Y', strtotime($me['created_at'])) ?></b></li>
        <li><i class="fa-solid fa-award"></i> Plan: <b><?= e($myPlan['name']) ?></b> <a href="billing.php" class="small" style="margin-left:auto">Upgrade</a></li>
        <li><i class="fa-regular fa-envelope"></i> <?= e($me['email']) ?></li>
        <li><i class="fa-solid fa-key"></i> <a href="password.php">Change Password</a></li>
        <li><i class="fa-solid fa-right-from-bracket"></i> <a href="<?= url('logout.php') ?>">Logout</a></li>
      </ul>
    </div>
  </div>
</div>

<div class="panel" style="margin-top:24px">
  <div class="panel-head"><h2><i class="fa-regular fa-comments"></i> Recent Messages</h2><a class="btn btn-sm btn-light" href="messages.php">Open inbox</a></div>
  <div class="panel-body" style="padding:0">
    <?php if (!$recentChats): ?><p class="muted" style="padding:22px;margin:0">No chats yet. Visitors can start a live chat from your listing.</p><?php endif; ?>
    <?php foreach ($recentChats as $c): ?>
      <a class="inbox-item" href="messages.php?c=<?= $c['id'] ?>">
        <div class="avatar"><?= e(mb_strtoupper(mb_substr($c['visitor_name'], 0, 1))) ?></div>
        <div style="flex:1;min-width:0"><b><?= e($c['visitor_name']) ?></b><p style="max-width:none"><?= e($c['last_body']) ?></p></div>
        <span class="muted small"><?= $c['last_message_at'] ? time_ago($c['last_message_at']) : '' ?></span>
        <?php if ($c['member_unread']): ?><span class="count hot" style="background:var(--danger);color:#fff;border-radius:999px;padding:0 8px;font-size:12px;height:20px"><?= (int)$c['member_unread'] ?></span><?php endif; ?>
      </a>
    <?php endforeach; ?>
  </div>
</div>
<?php require '../includes/account_footer.php'; ?>
