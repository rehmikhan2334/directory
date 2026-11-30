<?php
require '_init.php';

if (is_post()) {
    csrf_check();
    $rid = (int)post('id');
    $action = post('action');
    if (in_array($action, ['approved', 'rejected', 'pending'], true)) {
        db_exec("UPDATE reviews SET status = ? WHERE id = ?", [$action, $rid]);
        $rv = db_one("SELECT r.*, p.company, p.slug FROM reviews r JOIN member_profiles p ON p.user_id = r.member_id WHERE r.id = ?", [$rid]);
        if ($rv && $rv['user_id'] && $action !== 'pending') notify($rv['user_id'], $action === 'approved' ? 'Your review of ' . $rv['company'] . ' is live' : 'Your review of ' . $rv['company'] . ' was not published',
            $action === 'approved' ? 'Thanks for sharing your experience.' : 'Reviews must follow our guidelines (no private health details, spam or abuse).', $action === 'approved' ? 'profile.php?slug=' . $rv['slug'] . '#reviews' : 'user/reviews.php', 'fa-regular fa-star');
        if ($rv && $action === 'approved') notify($rv['member_id'], 'A review is now live on your profile', $rv['rating'] . ' stars from ' . $rv['name'], 'account/reviews.php', 'fa-regular fa-star');
        flash('success', 'Review ' . $action . '.');
    } elseif ($action === 'delete') {
        db_exec("DELETE FROM reviews WHERE id = ?", [$rid]);
        flash('success', 'Review delete ho gaya.');
    }
    redirect('admin/reviews.php?status=' . urlencode(get('status', 'pending')));
}

$status = get('status', 'pending');
if (!in_array($status, ['pending', 'approved', 'rejected'], true)) $status = 'pending';
$reviews = db_all("SELECT r.*, p.company, p.slug FROM reviews r LEFT JOIN member_profiles p ON p.user_id = r.member_id WHERE r.status = ? ORDER BY r.id DESC LIMIT 200", [$status]);

$pageTitle = 'Reviews';
require '../includes/dash_header.php';
?>
<div class="tabs">
  <?php foreach (['pending', 'approved', 'rejected'] as $s): ?><a class="<?= $status === $s ? 'active' : '' ?>" href="?status=<?= $s ?>"><?= ucfirst($s) ?></a><?php endforeach; ?>
</div>
<?php if (!$reviews): ?><div class="card empty">Koi review nahi.</div><?php endif; ?>
<?php foreach ($reviews as $r): ?>
  <div class="card">
    <div class="lead-head">
      <strong><?= e($r['name']) ?></strong> <?= stars($r['rating']) ?>
      <span class="muted small"><?= e($r['email']) ?> · <?= date('M d, Y', strtotime($r['created_at'])) ?></span>
      <span class="muted small">for <a target="_blank" href="<?= url('profile.php?slug=' . urlencode((string)$r['slug'])) ?>"><?= e($r['company']) ?></a></span>
    </div>
    <p><?= nl2br(e($r['comment'])) ?></p>
    <form method="post" class="actions">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>">
      <?php if ($status !== 'approved'): ?><button class="btn btn-sm" name="action" value="approved">Approve</button><?php endif; ?>
      <?php if ($status !== 'rejected'): ?><button class="btn btn-sm btn-light" name="action" value="rejected">Reject</button><?php endif; ?>
      <button class="btn btn-sm btn-danger" name="action" value="delete" onclick="return confirm('Delete review?')">Delete</button>
    </form>
  </div>
<?php endforeach; ?>
<?php require '../includes/dash_footer.php'; ?>
