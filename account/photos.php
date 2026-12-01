<?php
require '_init.php';
$id = (int)$me['id'];
$count = (int)db_val("SELECT COUNT(*) FROM member_photos WHERE user_id = ?", [$id]);
$max = (int)$myPlan['max_photos'];

if (is_post()) {
    csrf_check();
    if (post('action') === 'delete') {
        $ph = db_one("SELECT * FROM member_photos WHERE id = ? AND user_id = ?", [(int)post('id'), $id]);
        if ($ph) {
            delete_upload($ph['file']);
            db_exec("DELETE FROM member_photos WHERE id = ?", [(int)$ph['id']]);
            flash('success', 'Photo deleted.');
        }
    } else {
        if ($count >= $max) {
            flash('error', "Your plan allows $max photos. Upgrade your plan to add more.");
        } else {
            try {
                $file = upload_image('photo', 'photos');
                if ($file) {
                    db_exec("INSERT INTO member_photos (user_id, file) VALUES (?, ?)", [$id, $file]);
                    flash('success', 'Photo uploaded.');
                } else {
                    flash('error', 'No file selected.');
                }
            } catch (Exception $ex) {
                flash('error', $ex->getMessage());
            }
        }
    }
    redirect('account/photos.php');
}

$photos = db_all("SELECT * FROM member_photos WHERE user_id = ? ORDER BY id DESC", [$id]);
$pageTitle = 'Manage Listing';
$pageIcon = 'fa-solid fa-pen-ruler';
$p = $myProfile ?: [];
require __DIR__ . '/../includes/listing_steps.php';
require '../includes/account_header.php';
if ($myProfile) listing_stepper($steps, 'gallery');
?>
<div class="wiz-card" style="margin-bottom:20px"><div class="wiz-card-head"><span class="wiz-num">9</span><div><h2>Gallery</h2><p>Photos of your space and team. Your plan allows <?= $max ?> photos.</p></div></div></div>
<div class="card">
  <h2>Upload Photo <small class="muted">(<?= $count ?> / <?= $max ?>)</small></h2>
  <form method="post" enctype="multipart/form-data" class="form inline-form">
    <?= csrf_field() ?>
    <input type="file" name="photo" accept="image/*" required>
    <button class="btn" type="submit" <?= $count >= $max ? 'disabled' : '' ?>>Upload</button>
  </form>
</div>
<div class="card">
  <div class="gallery">
    <?php foreach ($photos as $ph): ?>
      <div class="gallery-item">
        <img src="<?= img_url($ph['file']) ?>" alt="">
        <form method="post" onsubmit="return confirm('Delete this photo?')">
          <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $ph['id'] ?>">
          <button class="btn btn-sm btn-danger" type="submit"><i class="fa-solid fa-trash"></i></button>
        </form>
      </div>
    <?php endforeach; ?>
    <?php if (!$photos): ?><p class="muted">No photos yet.</p><?php endif; ?>
  </div>
</div>
<div class="wiz-foot wiz-foot-solo">
  <a class="btn btn-light" href="<?= url('account/listing.php?section=social') ?>"><i class="fa-solid fa-arrow-left"></i> Back</a>
  <?php if (!empty($myProfile['slug'])): ?><a class="btn" href="<?= url('profile.php?slug=' . urlencode($myProfile['slug'])) ?>" target="_blank">Finish &amp; view listing <i class="fa-solid fa-arrow-up-right-from-square"></i></a><?php endif; ?>
</div>
<?php require '../includes/account_footer.php'; ?>
