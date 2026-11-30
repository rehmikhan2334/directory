<?php
require '_init.php';
if (is_post()) {
    csrf_check();
    $id = (int)post('id');
    $r = db_one("SELECT * FROM reviews WHERE id = ? AND user_id = ?", [$id, (int)$me['id']]);
    if ($r && post('action') === 'delete') {
        db_exec("DELETE FROM reviews WHERE id = ?", [$id]);
        flash('success', 'Review deleted.');
    } elseif ($r && post('action') === 'update') {
        $comment = post('comment');
        if ($comment === '') {
            flash('error', 'Please write a few words.');
        } else {
            // Edited reviews go back to moderation unless auto-approve is on
            $status = setting('auto_approve_reviews') === '1' ? 'approved' : 'pending';
            db_exec("UPDATE reviews SET rating = ?, comment = ?, status = ? WHERE id = ?", [max(1, min(5, (int)post('rating'))), $comment, $status, $id]);
            flash('success', $status === 'approved' ? 'Review updated.' : 'Review updated. It will reappear after moderation.');
        }
    }
    redirect('user/reviews.php');
}
$rows = db_all("SELECT r.*, p.company, p.slug FROM reviews r JOIN member_profiles p ON p.user_id = r.member_id WHERE r.user_id = ? ORDER BY r.id DESC", [(int)$me['id']]);
$edit = (int)get('edit');
$pageTitle = 'My Reviews';
$pageIcon = 'fa-regular fa-star';
require '../includes/user_header.php';
?>
<?php if (!$rows): ?><div class="card"><p class="muted">You haven't written any reviews yet. Reviews you write while logged in appear here so you can edit or delete them.</p></div><?php endif; ?>
<?php foreach ($rows as $r): ?>
<div class="panel">
  <div class="panel-head"><h2><a href="<?= url('profile.php?slug=' . urlencode($r['slug'])) ?>"><?= e($r['company']) ?></a></h2>
    <span class="pill <?= $r['status'] === 'approved' ? '' : 'pill-accent' ?>"><?= e(ucfirst($r['status'])) ?></span></div>
  <div class="panel-body">
  <?php if ($edit === (int)$r['id']): ?>
    <form method="post" class="form">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="update">
      <label>Rating</label><select name="rating"><?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>" <?= (int)$r['rating'] === $i ? 'selected' : '' ?>><?= $i ?> star<?= $i > 1 ? 's' : '' ?></option><?php endfor; ?></select>
      <label>Your review</label><textarea name="comment" rows="4" required><?= e($r['comment']) ?></textarea>
      <button class="btn" type="submit">Save changes</button> <a class="btn btn-light" href="reviews.php">Cancel</a>
    </form>
  <?php else: ?>
    <div><?= stars($r['rating']) ?> <span class="muted small"><?= date('M j, Y', strtotime($r['created_at'])) ?></span></div>
    <p><?= nl2br(e($r['comment'])) ?></p>
    <div style="display:flex;gap:8px">
      <a class="btn btn-light btn-sm" href="?edit=<?= (int)$r['id'] ?>"><i class="fa-solid fa-pen"></i> Edit</a>
      <form method="post" onsubmit="return confirm('Delete this review?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-light btn-sm" type="submit"><i class="fa-regular fa-trash-can"></i> Delete</button></form>
    </div>
  <?php endif; ?>
  </div>
</div>
<?php endforeach; ?>
<?php require '../includes/account_footer.php'; ?>
