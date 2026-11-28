<?php
require '_init.php';
$id = (int)$me['id'];

$cities = db_all("SELECT * FROM cities ORDER BY name");
$categories = db_all("SELECT * FROM categories ORDER BY COALESCE(parent_id, id), parent_id IS NOT NULL, name");
$myCats = array_column(db_all("SELECT category_id FROM member_categories WHERE user_id = ?", [$id]), 'category_id');

if (is_post()) {
    csrf_check();
    $company = post('company');
    $website = post('website');
    if ($company === '') {
        flash('error', 'Company name zaroori hai.');
        redirect('account/profile.php');
    }
    if ($website !== '' && !preg_match('#^https?://#i', $website)) $website = 'https://' . $website;

    try {
        $logo = upload_image('logo', 'logos');
        $cover = upload_image('cover', 'covers');
    } catch (Exception $ex) {
        flash('error', $ex->getMessage());
        redirect('account/profile.php');
    }
    if ($logo) delete_upload($myProfile['logo'] ?? '');
    if ($cover) delete_upload($myProfile['cover'] ?? '');

    $data = [
        $company,
        unique_slug('member_profiles', $company, $id, 'user_id'),
        post('tagline'), post('about'), post('phone'), $website, post('address'),
        ((int)post('city_id')) ?: null,
        $logo ?: ($myProfile['logo'] ?? ''),
        $cover ?: ($myProfile['cover'] ?? ''),
        post('hours'),
        post('facebook'), post('instagram'), post('linkedin'),
    ];

    if ($myProfile) {
        db_exec("UPDATE member_profiles SET company=?, slug=?, tagline=?, about=?, phone=?, website=?, address=?, city_id=?, logo=?, cover=?, hours=?, facebook=?, instagram=?, linkedin=? WHERE user_id=?",
            array_merge($data, [$id]));
    } else {
        db_exec("INSERT INTO member_profiles (company, slug, tagline, about, phone, website, address, city_id, logo, cover, hours, facebook, instagram, linkedin, user_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
            array_merge($data, [$id]));
    }

    // Categories (plan limit ke saath)
    $selected = array_slice(array_map('intval', $_POST['categories'] ?? []), 0, (int)$myPlan['max_categories']);
    db_exec("DELETE FROM member_categories WHERE user_id = ?", [$id]);
    foreach ($selected as $cid) {
        db_exec("INSERT IGNORE INTO member_categories (user_id, category_id) VALUES (?, ?)", [$id, $cid]);
    }
    if (count($_POST['categories'] ?? []) > (int)$myPlan['max_categories']) {
        flash('info', 'Aapke plan mein sirf ' . (int)$myPlan['max_categories'] . ' categories allowed hain. Zyada categories ke liye upgrade karein.');
    }

    db_exec("UPDATE users SET name = ? WHERE id = ?", [post('name') ?: $me['name'], $id]);
    flash('success', 'Profile save ho gayi.');
    redirect('account/profile.php');
}

$p = $myProfile ?: [];
$pageTitle = 'My Listing';
require '../includes/dash_header.php';
?>
<form method="post" enctype="multipart/form-data" class="form">
  <?= csrf_field() ?>
  <div class="grid grid-2">
    <div class="card">
      <h2 class="card-title"><i class="fa-solid fa-store"></i> Business Info</h2>
      <label>Your Name</label>
      <input type="text" name="name" value="<?= e($me['name']) ?>">
      <label>Company / Business Name *</label>
      <input type="text" name="company" value="<?= e($p['company'] ?? '') ?>" required>
      <label>Tagline</label>
      <input type="text" name="tagline" value="<?= e($p['tagline'] ?? '') ?>" maxlength="255">
      <label>About</label>
      <textarea name="about" rows="7"><?= e($p['about'] ?? '') ?></textarea>
      <label>Logo</label>
      <?php if (!empty($p['logo'])): ?><img class="thumb" src="<?= img_url($p['logo']) ?>" alt=""><?php endif; ?>
      <input type="file" name="logo" accept="image/*">
      <div class="help">Square image, at least 256×256px</div>
      <label>Cover Photo</label>
      <?php if (!empty($p['cover'])): ?><img class="thumb-wide" src="<?= img_url($p['cover']) ?>" alt=""><?php endif; ?>
      <input type="file" name="cover" accept="image/*">
      <div class="help">Wide image, recommended 1400×500px</div>
    </div>
    <div class="card">
      <h2 class="card-title"><i class="fa-solid fa-location-dot"></i> Contact & Location</h2>
      <label>Phone</label>
      <input type="text" name="phone" value="<?= e($p['phone'] ?? '') ?>">
      <label>Website</label>
      <input type="text" name="website" value="<?= e($p['website'] ?? '') ?>">
      <label>Address</label>
      <input type="text" name="address" value="<?= e($p['address'] ?? '') ?>">
      <label>City</label>
      <select name="city_id">
        <option value="">Select city</option>
        <?php foreach ($cities as $c): ?><option value="<?= $c['id'] ?>" <?= ($p['city_id'] ?? '') == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
      </select>
      <label>Opening Hours</label>
      <textarea name="hours" rows="3" placeholder="Mon-Sat: 9:00 AM - 9:00 PM&#10;Sunday: Closed"><?= e($p['hours'] ?? '') ?></textarea>
      <label>Facebook URL</label>
      <input type="text" name="facebook" value="<?= e($p['facebook'] ?? '') ?>">
      <label>Instagram URL</label>
      <input type="text" name="instagram" value="<?= e($p['instagram'] ?? '') ?>">
      <label>LinkedIn URL</label>
      <input type="text" name="linkedin" value="<?= e($p['linkedin'] ?? '') ?>">
    </div>
  </div>
  <div class="card">
    <h2 class="card-title"><i class="fa-solid fa-layer-group"></i> Categories <small class="muted">(max <?= (int)$myPlan['max_categories'] ?>)</small></h2>
    <div class="checks">
      <?php foreach ($categories as $c): ?>
        <label class="check"><input type="checkbox" name="categories[]" value="<?= $c['id'] ?>" <?= in_array($c['id'], $myCats) ? 'checked' : '' ?>> <?= $c['parent_id'] ? '— ' : '' ?><?= e($c['name']) ?></label>
      <?php endforeach; ?>
    </div>
  </div>
  <button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> Save Profile</button>
</form>
<?php require '../includes/dash_footer.php'; ?>
