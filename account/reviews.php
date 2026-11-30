<?php
require '_init.php';
$id = (int)$me['id'];

if (is_post()) {
    csrf_check();
    db_exec("UPDATE reviews SET reply = ? WHERE id = ? AND member_id = ?", [post('reply'), (int)post('id'), $id]);
    flash('success', 'Reply save ho gaya.');
    redirect('account/reviews.php');
}

$reviews = db_all("SELECT * FROM reviews WHERE member_id = ? AND status = 'approved' ORDER BY id DESC", [$id]);
$pending = (int)db_val("SELECT COUNT(*) FROM reviews WHERE member_id = ? AND status = 'pending'", [$id]);

$pageTitle = 'Reviews';
$pageIcon = 'fa-regular fa-star';
require '../includes/account_header.php';
?>
<?php if ($pending): ?><div class="alert alert-info"><?= $pending ?> review(s) admin approval ka intezar kar rahe hain.</div><?php endif; ?>
<?php if (!$reviews): ?><div class="card empty">Abhi koi approved review nahi.</div><?php endif; ?>
<?php foreach ($reviews as $r): ?>
  <div class="card">
    <strong><?= e($r['name']) ?></strong> <?= stars($r['rating']) ?>
    <span class="muted small"><?= date('M d, Y', strtotime($r['created_at'])) ?></span>
    <p><?= nl2br(e($r['comment'])) ?></p>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= $r['id'] ?>">
      <textarea name="reply" rows="2" placeholder="Reply to this review"><?= e($r['reply']) ?></textarea>
      <button class="btn btn-sm" type="submit">Save Reply</button>
    </form>
  </div>
<?php endforeach; ?>
<?php require '../includes/account_footer.php'; ?>
