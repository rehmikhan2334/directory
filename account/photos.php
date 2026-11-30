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
            flash('success', 'Photo delete ho gayi.');
        }
    } else {
        if ($count >= $max) {
            flash('error', "Aapke plan mein sirf $max photos allowed hain. Zyada ke liye upgrade karein.");
        } else {
            try {
                $file = upload_image('photo', 'photos');
                if ($file) {
                    db_exec("INSERT INTO member_photos (user_id, file) VALUES (?, ?)", [$id, $file]);
                    flash('success', 'Photo upload ho gayi.');
                } else {
                    flash('error', 'Koi file select nahi ki.');
                }
            } catch (Exception $ex) {
                flash('error', $ex->getMessage());
            }
        }
    }
    redirect('account/photos.php');
}

$photos = db_all("SELECT * FROM member_photos WHERE user_id = ? ORDER BY id DESC", [$id]);
$pageTitle = 'Photo Gallery';
$pageIcon = 'fa-solid fa-images';
require '../includes/account_header.php';
?>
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
    <?php if (!$photos): ?><p class="muted">Abhi koi photo nahi.</p><?php endif; ?>
  </div>
</div>
<?php require '../includes/account_footer.php'; ?>
