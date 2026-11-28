<?php
require '_init.php';

$id = (int)get('id');
$user = $id ? db_one("SELECT * FROM users WHERE id = ? AND role = 'member'", [$id]) : null;
$profile = $id ? db_one("SELECT * FROM member_profiles WHERE user_id = ?", [$id]) : null;
if ($id && !$user) redirect('admin/members.php');

$plans = db_all("SELECT * FROM plans ORDER BY sort_order");
$cities = db_all("SELECT * FROM cities ORDER BY name");
$categories = db_all("SELECT * FROM categories ORDER BY COALESCE(parent_id, id), parent_id IS NOT NULL, name");
$myCats = $id ? array_column(db_all("SELECT category_id FROM member_categories WHERE user_id = ?", [$id]), 'category_id') : [];

if (is_post()) {
    csrf_check();
    $name = post('name');
    $email = strtolower(post('email'));
    $company = post('company');
    $password = $_POST['password'] ?? '';
    $status = in_array(post('status'), ['active', 'pending', 'suspended'], true) ? post('status') : 'active';
    $planId = (int)post('plan_id') ?: free_plan_id();

    $err = '';
    if ($name === '' || $company === '' || !valid_email($email)) $err = 'Naam, company aur sahi email zaroori hain.';
    elseif (db_val("SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?", [$email, $id])) $err = 'Yeh email kisi aur member ka hai.';
    elseif (!$id && strlen($password) < 6) $err = 'Naye member ke liye password (6+ characters) zaroori hai.';

    if ($err) {
        flash('error', $err);
        redirect('admin/member_edit.php' . ($id ? "?id=$id" : ''));
    }

    if ($id) {
        db_exec("UPDATE users SET name=?, email=?, status=?, plan_id=? WHERE id=?", [$name, $email, $status, $planId, $id]);
        if ($password !== '') db_exec("UPDATE users SET password=? WHERE id=?", [password_hash($password, PASSWORD_DEFAULT), $id]);
    } else {
        $id = db_exec("INSERT INTO users (name, email, password, role, status, plan_id) VALUES (?, ?, ?, 'member', ?, ?)",
            [$name, $email, password_hash($password, PASSWORD_DEFAULT), $status, $planId]);
    }

    $vals = [$company, unique_slug('member_profiles', $company, $id, 'user_id'), post('tagline'), post('about'),
             post('phone'), post('website'), post('address'), ((int)post('city_id')) ?: null];
    if ($profile) {
        db_exec("UPDATE member_profiles SET company=?, slug=?, tagline=?, about=?, phone=?, website=?, address=?, city_id=? WHERE user_id=?", array_merge($vals, [$id]));
    } else {
        db_exec("INSERT INTO member_profiles (company, slug, tagline, about, phone, website, address, city_id, user_id) VALUES (?,?,?,?,?,?,?,?,?)", array_merge($vals, [$id]));
    }

    // Admin ke liye category limit nahi
    db_exec("DELETE FROM member_categories WHERE user_id = ?", [$id]);
    foreach (array_map('intval', $_POST['categories'] ?? []) as $cid) {
        db_exec("INSERT IGNORE INTO member_categories (user_id, category_id) VALUES (?, ?)", [$id, $cid]);
    }

    flash('success', 'Member save ho gaya.');
    redirect('admin/member_edit.php?id=' . $id);
}

$u = $user ?: [];
$p = $profile ?: [];
$pageTitle = $user ? 'Edit Member: ' . $user['name'] : 'Add Member';
require '../includes/dash_header.php';
?>
<p><a href="members.php">&larr; Back to Members</a></p>
<form method="post" class="form">
  <?= csrf_field() ?>
  <div class="grid grid-2">
    <div class="card">
      <h2>Account</h2>
      <label>Name *</label><input type="text" name="name" value="<?= e($u['name'] ?? '') ?>" required>
      <label>Email *</label><input type="email" name="email" value="<?= e($u['email'] ?? '') ?>" required>
      <label>Password <?= $user ? '<small class="muted">(khali chhorein agar change nahi karna)</small>' : '*' ?></label>
      <input type="password" name="password" <?= $user ? '' : 'required' ?>>
      <div class="form-row">
        <div><label>Plan</label>
          <select name="plan_id"><?php foreach ($plans as $pl): ?><option value="<?= $pl['id'] ?>" <?= ($u['plan_id'] ?? '') == $pl['id'] ? 'selected' : '' ?>><?= e($pl['name']) ?></option><?php endforeach; ?></select>
        </div>
        <div><label>Status</label>
          <select name="status"><?php foreach (['active', 'pending', 'suspended'] as $s): ?><option value="<?= $s ?>" <?= ($u['status'] ?? 'active') === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select>
        </div>
      </div>
      <?php if ($user): ?>
        <p class="muted small">Joined: <?= e($user['created_at']) ?> · Last login: <?= e($user['last_login'] ?: 'never') ?></p>
        <a class="btn btn-sm btn-light" href="impersonate.php?id=<?= $user['id'] ?>&csrf=<?= csrf_token() ?>"><i class="fa-solid fa-right-to-bracket"></i> Login as this member</a>
      <?php endif; ?>
    </div>
    <div class="card">
      <h2>Listing</h2>
      <label>Company *</label><input type="text" name="company" value="<?= e($p['company'] ?? '') ?>" required>
      <label>Tagline</label><input type="text" name="tagline" value="<?= e($p['tagline'] ?? '') ?>">
      <label>About</label><textarea name="about" rows="4"><?= e($p['about'] ?? '') ?></textarea>
      <div class="form-row">
        <div><label>Phone</label><input type="text" name="phone" value="<?= e($p['phone'] ?? '') ?>"></div>
        <div><label>Website</label><input type="text" name="website" value="<?= e($p['website'] ?? '') ?>"></div>
      </div>
      <label>Address</label><input type="text" name="address" value="<?= e($p['address'] ?? '') ?>">
      <label>City</label>
      <select name="city_id"><option value="">Select</option><?php foreach ($cities as $c): ?><option value="<?= $c['id'] ?>" <?= ($p['city_id'] ?? '') == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select>
    </div>
  </div>
  <div class="card">
    <h2>Categories</h2>
    <div class="checks">
      <?php foreach ($categories as $c): ?>
        <label class="check"><input type="checkbox" name="categories[]" value="<?= $c['id'] ?>" <?= in_array($c['id'], $myCats) ? 'checked' : '' ?>> <?= $c['parent_id'] ? '— ' : '' ?><?= e($c['name']) ?></label>
      <?php endforeach; ?>
    </div>
  </div>
  <button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> Save Member</button>
</form>
<?php require '../includes/dash_footer.php'; ?>
