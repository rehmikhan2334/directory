<?php
// Contact form messages
require '_init.php';

if (is_post()) {
    csrf_check();
    $mid = (int)post('id');
    if (post('action') === 'delete') {
        db_exec("DELETE FROM messages WHERE id = ?", [$mid]);
        flash('success', 'Message delete ho gaya.');
    } elseif (post('action') === 'reply') {
        $msg = db_one("SELECT * FROM messages WHERE id = ?", [$mid]);
        if ($msg && post('reply') !== '') {
            send_email($msg['email'], 'custom', [], 'Re: ' . ($msg['subject'] ?: 'Your message'), post('reply') . "\n\n---\n" . $msg['message']);
            db_exec("UPDATE messages SET is_read = 1 WHERE id = ?", [$mid]);
            flash('success', 'Reply bhej diya gaya (Email Center > Log mein dekhein).');
        }
    } elseif (post('action') === 'unread') {
        db_exec("UPDATE messages SET is_read = 0 WHERE id = ?", [$mid]);
    }
    redirect('admin/messages.php');
}

$open = get('id') ? db_one("SELECT * FROM messages WHERE id = ?", [(int)get('id')]) : null;
if ($open && !$open['is_read']) db_exec("UPDATE messages SET is_read = 1 WHERE id = ?", [(int)$open['id']]);
$messages = db_all("SELECT * FROM messages ORDER BY id DESC LIMIT 300");

$pageTitle = 'Contact Messages';
require '../includes/dash_header.php';
?>
<div class="grid grid-2-1" style="grid-template-columns:1fr 1.3fr">
  <div class="card" style="padding:10px">
    <?php if (!$messages): ?><div class="empty"><i class="fa-regular fa-envelope"></i>Koi message nahi.</div><?php endif; ?>
    <?php foreach ($messages as $m): ?>
      <a href="?id=<?= $m['id'] ?>" class="row-item" style="padding:12px;border-radius:10px;color:inherit;<?= $open && $open['id'] == $m['id'] ? 'background:var(--primary-soft)' : '' ?>">
        <div class="avatar"><?= e(mb_strtoupper(mb_substr($m['name'], 0, 1))) ?></div>
        <div style="min-width:0;flex:1">
          <div style="display:flex;justify-content:space-between;gap:8px"><b style="color:var(--ink);<?= $m['is_read'] ? 'font-weight:500' : '' ?>"><?= e($m['name']) ?></b><span class="muted small"><?= time_ago($m['created_at']) ?></span></div>
          <div class="small" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;<?= $m['is_read'] ? 'color:var(--muted)' : 'font-weight:600' ?>"><?= e($m['subject'] ?: '(no subject)') ?></div>
        </div>
        <?php if (!$m['is_read']): ?><span style="width:9px;height:9px;border-radius:50%;background:var(--primary)"></span><?php endif; ?>
      </a>
    <?php endforeach; ?>
  </div>
  <div class="card">
    <?php if (!$open): ?>
      <div class="empty"><i class="fa-regular fa-envelope-open"></i>Message padhne ke liye left side se select karein.</div>
    <?php else: ?>
      <h2 style="margin-bottom:6px"><?= e($open['subject'] ?: '(no subject)') ?></h2>
      <p class="muted small"><?= e($open['name']) ?> &lt;<a href="mailto:<?= e($open['email']) ?>"><?= e($open['email']) ?></a>&gt; · <?= date('M d, Y h:i A', strtotime($open['created_at'])) ?></p>
      <div class="email-preview" style="margin:16px 0"><?= e($open['message']) ?></div>
      <form method="post" class="form">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $open['id'] ?>"><input type="hidden" name="action" value="reply">
        <label>Reply</label><textarea name="reply" rows="5" required placeholder="Write your reply..."></textarea>
        <button class="btn" type="submit"><i class="fa-solid fa-reply"></i> Send Reply</button>
      </form>
      <form method="post" class="actions" style="margin-top:12px">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $open['id'] ?>">
        <button class="btn btn-sm btn-light" name="action" value="unread">Mark unread</button>
        <button class="btn btn-sm btn-danger" name="action" value="delete" onclick="return confirm('Delete message?')"><i class="fa-solid fa-trash"></i> Delete</button>
      </form>
    <?php endif; ?>
  </div>
</div>
<?php require '../includes/dash_footer.php'; ?>
