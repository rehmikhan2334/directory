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
        db_exec("UPDATE users SET name=?, email=?, status=?, plan_id=?, notes=? WHERE id=?", [$name, $email, $status, $planId, post('notes'), $id]);
        if ($password !== '') db_exec("UPDATE users SET password=? WHERE id=?", [password_hash($password, PASSWORD_DEFAULT), $id]);
    } else {
        $id = db_exec("INSERT INTO users (name, email, password, role, status, plan_id, notes) VALUES (?, ?, ?, 'member', ?, ?, ?)",
            [$name, $email, password_hash($password, PASSWORD_DEFAULT), $status, $planId, post('notes')]);
    }

    $vals = [$company, unique_slug('member_profiles', $company, $id, 'user_id'), post('tagline'), post('about'),
             post('phone'), post('website'), post('address'), ((int)post('city_id')) ?: null];
    if ($profile) {
        db_exec("UPDATE member_profiles SET company=?, slug=?, tagline=?, about=?, phone=?, website=?, address=?, city_id=? WHERE user_id=?", array_merge($vals, [$id]));
    } else {
        db_exec("INSERT INTO member_profiles (company, slug, tagline, about, phone, website, address, city_id, user_id) VALUES (?,?,?,?,?,?,?,?,?)", array_merge($vals, [$id]));
    }

    // Verification (sirf admin) — badge tabhi dikhta hai jab yahan tick ho
    $wasVerified = (int)($profile['verified'] ?? 0);
    db_exec("UPDATE member_profiles SET verified = ?, state_code = ?, zip = ? WHERE user_id = ?", [post('verified') ? 1 : 0, strtoupper(substr(post('state_code'), 0, 2)), substr(post('zip'), 0, 20), $id]);
    if (post('verified') && !$wasVerified) log_activity('Provider verified', $company . ' (#' . $id . ')');
    db_exec("DELETE FROM member_treatments WHERE user_id = ?", [$id]);
    foreach (array_map('intval', $_POST['treatments'] ?? []) as $tid) db_exec("INSERT IGNORE INTO member_treatments (user_id, treatment_id) VALUES (?, ?)", [$id, $tid]);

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
      <label>Admin notes <span class="muted small">(sirf admin ko dikhte hain)</span></label>
      <textarea name="notes" rows="3"><?= e($u['notes'] ?? '') ?></textarea>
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
      <div class="form-row">
        <div><label>City</label>
          <select name="city_id"><option value="">Select</option><?php foreach ($cities as $c): ?><option value="<?= $c['id'] ?>" <?= ($p['city_id'] ?? '') == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
        <div><label>State</label>
          <select name="state_code"><option value="">—</option><?php foreach (db_all("SELECT code, name FROM states ORDER BY name") as $st): ?><option value="<?= $st['code'] ?>" <?= ($p['state_code'] ?? '') === $st['code'] ? 'selected' : '' ?>><?= e($st['name']) ?></option><?php endforeach; ?></select></div>
        <div><label>ZIP</label><input type="text" name="zip" value="<?= e($p['zip'] ?? '') ?>"></div>
      </div>
      <div class="verify-box">
        <label class="check"><span class="switch"><input type="checkbox" name="verified" value="1" <?= !empty($p['verified']) ? 'checked' : '' ?>><span></span></span> <b>Verified provider</b></label>
        <p class="help">Tick only after you have checked this provider's licence / credentials. The public "Verified" badge depends on this box, not on the plan.</p>
      </div>
    </div>
  </div>
  <div class="card">
    <h2>Conditions treated</h2>
    <?php $myTreat = $id ? array_column(db_all("SELECT treatment_id FROM member_treatments WHERE user_id = ?", [$id]), 'treatment_id') : []; ?>
    <div class="checks"><?php foreach (db_all("SELECT * FROM treatments ORDER BY sort_order, name") as $t): ?><label class="check"><input type="checkbox" name="treatments[]" value="<?= $t['id'] ?>" <?= in_array($t['id'], $myTreat) ? 'checked' : '' ?>> <?= e($t['name']) ?></label><?php endforeach; ?></div>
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
<?php if ($user):
    $sid = (int)$user['id'];
    $mstats = [
        ['fa-solid fa-eye', (int)($profile['views'] ?? 0), 'Profile views'],
        ['fa-solid fa-inbox', (int)db_val("SELECT COUNT(*) FROM lead_matches WHERE member_id = ?", [$sid]), 'Leads'],
        ['fa-solid fa-star', (int)db_val("SELECT COUNT(*) FROM reviews WHERE member_id = ?", [$sid]), 'Reviews'],
        ['fa-solid fa-newspaper', (int)db_val("SELECT COUNT(*) FROM posts WHERE user_id = ?", [$sid]), 'Posts'],
    ];
    $minv = db_all("SELECT i.*, pl.name AS plan_name FROM invoices i LEFT JOIN plans pl ON pl.id = i.plan_id WHERE i.user_id = ? ORDER BY i.id DESC LIMIT 6", [$sid]);
    $mphotos = db_all("SELECT * FROM member_photos WHERE user_id = ? LIMIT 12", [$sid]);
?>
  <h2 style="margin:32px 0 16px">Member overview</h2>
  <div class="grid grid-4 stats"><?php foreach ($mstats as [$ic, $v, $l]): ?><div class="card stat"><div class="stat-icon"><i class="<?= $ic ?>"></i></div><div><b><?= $v ?></b><span><?= $l ?></span></div></div><?php endforeach; ?></div>
  <div class="grid grid-2">
    <div class="card table-wrap"><h3 class="card-title"><i class="fa-solid fa-file-invoice-dollar"></i> Invoices</h3>
      <table class="table"><tr><th>Plan</th><th>Amount</th><th>Status</th><th>Date</th></tr>
      <?php foreach ($minv as $i): ?><tr><td><?= e($i['plan_name']) ?></td><td><?= money($i['amount']) ?></td><td><span class="status s-<?= e($i['status']) ?>"><?= e($i['status']) ?></span></td><td class="small"><?= date('M d, Y', strtotime($i['created_at'])) ?></td></tr><?php endforeach; ?>
      <?php if (!$minv): ?><tr><td colspan="4" class="muted">No invoices</td></tr><?php endif; ?></table>
    </div>
    <div class="card"><h3 class="card-title"><i class="fa-solid fa-images"></i> Photos</h3>
      <div class="gallery"><?php foreach ($mphotos as $ph): ?><a href="<?= img_url($ph['file']) ?>" target="_blank"><img src="<?= img_url($ph['file']) ?>" alt=""></a><?php endforeach; ?></div>
      <?php if (!$mphotos): ?><p class="muted">No photos</p><?php endif; ?>
    </div>
  </div>
<?php endif; ?>
<?php require '../includes/dash_footer.php'; ?>
