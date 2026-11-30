<?php
// Shared notification center ($me set; $layoutHeader / $layoutFooter paths)
if (is_post()) {
    csrf_check();
    if (post('action') === 'read_all') db_exec("UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL", [(int)$me['id']]);
    if (post('action') === 'clear') db_exec("DELETE FROM notifications WHERE user_id = ? AND read_at IS NOT NULL", [(int)$me['id']]);
    redirect($selfPath);
}
if (get('open')) {
    $n = db_one("SELECT * FROM notifications WHERE id = ? AND user_id = ?", [(int)get('open'), (int)$me['id']]);
    if ($n) { db_exec("UPDATE notifications SET read_at = COALESCE(read_at, NOW()) WHERE id = ?", [(int)$n['id']]); if ($n['link']) redirect($n['link']); }
    redirect($selfPath);
}
$list = db_all("SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 100", [(int)$me['id']]);
$unread = count(array_filter($list, fn($n) => !$n['read_at']));
$pageTitle = 'Notifications';
$pageIcon = 'fa-regular fa-bell';
require $layoutHeader;
?>
<div class="panel">
  <div class="panel-head"><h2><?= $unread ? $unread . ' unread' : 'All caught up' ?></h2>
    <div style="display:flex;gap:8px">
      <?php if ($unread): ?><form method="post"><?= csrf_field() ?><button class="btn btn-sm btn-light" name="action" value="read_all">Mark all as read</button></form><?php endif; ?>
      <?php if (count($list) > $unread): ?><form method="post"><?= csrf_field() ?><button class="btn btn-sm btn-light" name="action" value="clear">Clear read</button></form><?php endif; ?>
    </div>
  </div>
  <div class="panel-body" style="padding:0">
    <?php if (!$list): ?><div class="empty" style="padding:40px;text-align:center"><i class="fa-regular fa-bell" style="font-size:32px;color:var(--seafoam)"></i><p class="muted">No notifications yet. We'll let you know about replies, reviews and account updates here.</p></div><?php endif; ?>
    <?php foreach ($list as $n): ?>
      <a class="notif<?= $n['read_at'] ? '' : ' unread' ?>" href="?open=<?= (int)$n['id'] ?>">
        <span class="notif-ic"><i class="<?= e($n['icon']) ?>"></i></span>
        <span class="notif-txt"><b><?= e($n['title']) ?></b><?php if ($n['body']): ?><small><?= e($n['body']) ?></small><?php endif; ?></span>
        <span class="notif-time"><?= time_ago($n['created_at']) ?></span>
      </a>
    <?php endforeach; ?>
  </div>
</div>
<?php require $layoutFooter; ?>
