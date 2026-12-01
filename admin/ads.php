<?php
require '_init.php';

$positions = ['home_top' => 'Homepage - top (wide 1200×200)', 'home_middle' => 'Homepage - middle (wide 1200×200)',
              'sidebar' => 'Search sidebar (600×500)', 'profile_sidebar' => 'Profile sidebar (600×500)'];
$edit = get('edit') !== '' ? (get('edit') === 'new' ? [] : db_one("SELECT * FROM ads WHERE id = ?", [(int)get('edit')])) : null;

if (is_post()) {
    csrf_check();
    $aid = (int)post('id');
    if (post('action') === 'delete') {
        delete_upload(db_val("SELECT image FROM ads WHERE id = ?", [$aid]));
        db_exec("DELETE FROM ads WHERE id = ?", [$aid]);
        flash('success', 'Ad delete ho gaya.');
        redirect('admin/ads.php');
    }
    if (post('action') === 'toggle') {
        db_exec("UPDATE ads SET status = IF(status='active','paused','active') WHERE id = ?", [$aid]);
        redirect('admin/ads.php');
    }
    try {
        $img = upload_image('image_file', 'ads');
    } catch (Exception $ex) {
        flash('error', $ex->getMessage());
        redirect('admin/ads.php?edit=' . ($aid ?: 'new'));
    }
    $image = $img ?: post('image');
    if (post('title') === '' || $image === '') {
        flash('error', 'Title aur image zaroori hain.');
        redirect('admin/ads.php?edit=' . ($aid ?: 'new'));
    }
    $vals = [post('title'), $image, post('link'), isset($positions[post('position')]) ? post('position') : 'sidebar', post('advertiser'),
             post('start_date') ?: null, post('end_date') ?: null, post('status') === 'paused' ? 'paused' : 'active'];
    if ($aid) {
        db_exec("UPDATE ads SET title=?, image=?, link=?, position=?, advertiser=?, start_date=?, end_date=?, status=? WHERE id=?", array_merge($vals, [$aid]));
        db_exec("UPDATE ads SET description = ?, btn_text = ? WHERE id = ?", [mb_substr(post('description'), 0, 400), mb_substr(post('btn_text'), 0, 60), $aid]);
    } else {
        $newAd = db_exec("INSERT INTO ads (title, image, link, position, advertiser, start_date, end_date, status) VALUES (?,?,?,?,?,?,?,?)", $vals);
        db_exec("UPDATE ads SET description = ?, btn_text = ? WHERE id = ?", [mb_substr(post('description'), 0, 400), mb_substr(post('btn_text'), 0, 60), $newAd]);
    }
    flash('success', 'Ad save ho gaya.');
    redirect('admin/ads.php');
}

$ads = db_all("SELECT * FROM ads ORDER BY id DESC");
$pageTitle = 'Banner Ads';
require '../includes/dash_header.php';
?>
<?php if ($edit === null): ?>
  <div class="results-head"><h2><?= count($ads) ?> ads</h2><a class="btn" href="?edit=new"><i class="fa-solid fa-plus"></i> New Ad</a></div>
  <div class="grid grid-2">
    <?php foreach ($ads as $a): $live = $a['status'] === 'active' && (!$a['end_date'] || $a['end_date'] >= date('Y-m-d')); ?>
      <div class="card">
        <img src="<?= img_url($a['image']) ?>" alt="" style="width:100% !important;height:140px !important;max-width:100% !important;object-fit:cover;border-radius:10px;margin-bottom:14px">
        <div class="lead-head"><b style="color:var(--ink)"><?= e($a['title']) ?></b><span class="status s-<?= $live ? 'active' : 'hidden' ?>" style="margin-left:auto"><?= $live ? 'live' : ($a['status'] === 'paused' ? 'paused' : 'ended') ?></span></div>
        <div class="meta">
          <span><i class="fa-solid fa-location-crosshairs"></i> <?= e($positions[$a['position']] ?? $a['position']) ?></span>
          <span><i class="fa-regular fa-eye"></i> <?= number_format($a['impressions']) ?></span>
          <span><i class="fa-solid fa-arrow-pointer"></i> <?= number_format($a['clicks']) ?> (<?= $a['impressions'] ? number_format($a['clicks'] / $a['impressions'] * 100, 2) : 0 ?>%)</span>
          <?php if ($a['end_date']): ?><span><i class="fa-regular fa-calendar"></i> till <?= e($a['end_date']) ?></span><?php endif; ?>
        </div>
        <form method="post" class="actions" style="margin-top:12px">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= $a['id'] ?>">
          <a class="btn btn-sm btn-light" href="?edit=<?= $a['id'] ?>"><i class="fa-solid fa-pen"></i> Edit</a>
          <button class="btn btn-sm btn-light" name="action" value="toggle"><?= $a['status'] === 'active' ? '<i class="fa-solid fa-pause"></i> Pause' : '<i class="fa-solid fa-play"></i> Activate' ?></button>
          <button class="btn btn-sm btn-danger" name="action" value="delete" onclick="return confirm('Delete ad?')"><i class="fa-solid fa-trash"></i></button>
        </form>
      </div>
    <?php endforeach; ?>
  </div>
<?php else: $f = $edit ?: ['position' => 'sidebar', 'status' => 'active']; ?>
  <p><a href="ads.php">&larr; All ads</a></p>
  <div class="card narrow-card">
    <form method="post" enctype="multipart/form-data" class="form">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($f['id'] ?? 0) ?>">
      <label>Ad title</label><input type="text" name="title" value="<?= e($f['title'] ?? '') ?>" required>
      <label>Advertiser</label><input type="text" name="advertiser" value="<?= e($f['advertiser'] ?? '') ?>">
      <label>Description <span class="muted small">(shown next to the image on the homepage card)</span></label><textarea name="description" rows="3" maxlength="400"><?= e($f['description'] ?? '') ?></textarea>
      <label>Button text</label><input type="text" name="btn_text" maxlength="60" value="<?= e($f['btn_text'] ?? '') ?>" placeholder="Learn more">
      <label>Position</label>
      <select name="position"><?php foreach ($positions as $k => $l): ?><option value="<?= $k ?>" <?= $f['position'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
      <label>Image</label>
      <?php if (!empty($f['image'])): ?><img class="thumb-wide" src="<?= img_url($f['image']) ?>" alt=""><?php endif; ?>
      <input type="file" name="image_file" accept="image/*">
      <input type="text" name="image" value="<?= e($f['image'] ?? '') ?>" placeholder="ya image URL" style="margin-top:8px">
      <label>Click link (https://...)</label><input type="text" name="link" value="<?= e($f['link'] ?? '') ?>">
      <div class="form-row">
        <div><label>Start date</label><input type="date" name="start_date" value="<?= e($f['start_date'] ?? '') ?>"></div>
        <div><label>End date</label><input type="date" name="end_date" value="<?= e($f['end_date'] ?? '') ?>"></div>
      </div>
      <label>Status</label><select name="status"><option value="active">Active</option><option value="paused" <?= $f['status'] === 'paused' ? 'selected' : '' ?>>Paused</option></select>
      <button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> Save Ad</button>
    </form>
  </div>
<?php endif; ?>
<?php require '../includes/dash_footer.php'; ?>
