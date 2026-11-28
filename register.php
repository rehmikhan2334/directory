<?php
require 'includes/init.php';
if (is_logged_in()) redirect('account/index.php');

$plans = db_all("SELECT * FROM plans WHERE status = 'active' ORDER BY sort_order, price");
$cities = db_all("SELECT * FROM cities ORDER BY name");
$planId = (int)(post('plan_id') ?: get('plan'));
if (!db_val("SELECT COUNT(*) FROM plans WHERE id = ? AND status='active'", [$planId])) $planId = free_plan_id();

$errors = [];
if (is_post()) {
    csrf_check();
    $name = post('name');
    $email = strtolower(post('email'));
    $company = post('company');
    $password = $_POST['password'] ?? '';

    if ($name === '') $errors[] = 'Naam zaroori hai.';
    if ($company === '') $errors[] = 'Business / company ka naam zaroori hai.';
    if (!valid_email($email)) $errors[] = 'Sahi email likhein.';
    if (strlen($password) < 6) $errors[] = 'Password kam az kam 6 characters ka ho.';
    if ($password !== ($_POST['password2'] ?? '')) $errors[] = 'Dono passwords match nahi kar rahe.';
    if (db_val("SELECT COUNT(*) FROM users WHERE email = ?", [$email])) $errors[] = 'Yeh email pehle se registered hai.';

    if (!$errors) {
        $plan = db_one("SELECT * FROM plans WHERE id = ?", [$planId]);
        $status = setting('auto_approve_members') === '1' ? 'active' : 'pending';
        // Paid plan ho to member pehle free plan par start hota hai, payment ke baad upgrade
        $startPlan = $plan['price'] > 0 ? free_plan_id() : $plan['id'];

        $uid = db_exec("INSERT INTO users (name, email, password, role, status, plan_id) VALUES (?, ?, ?, 'member', ?, ?)",
            [$name, $email, password_hash($password, PASSWORD_DEFAULT), $status, $startPlan]);
        db_exec("INSERT INTO member_profiles (user_id, company, slug, city_id) VALUES (?, ?, ?, ?)",
            [$uid, $company, unique_slug('member_profiles', $company, 0, 'user_id'), ((int)post('city_id')) ?: null]);

        if ($plan['price'] > 0) {
            db_exec("INSERT INTO invoices (user_id, plan_id, amount, status, note) VALUES (?, ?, ?, 'pending', 'New signup')",
                [$uid, $plan['id'], $plan['price']]);
        }

        login_user(['id' => $uid]);
        flash('success', 'Welcome! Aapka account ban gaya hai. Ab apni profile complete karein.');
        if ($plan['price'] > 0) flash('info', $plan['name'] . ' plan ki invoice ban gayi hai. Payment ke baad plan activate ho jayega.');
        if ($status === 'pending') flash('info', 'Aapki listing admin approval ke baad search mein show hogi.');
        redirect('account/profile.php');
    }
}

$pageTitle = 'Join';
require 'includes/header.php';
?>
<div class="container section narrow">
  <div class="card">
    <h1>Create Your Account</h1>
    <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <label>Membership Plan</label>
      <select name="plan_id">
        <?php foreach ($plans as $p): ?>
          <option value="<?= $p['id'] ?>" <?= $planId == $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?> — <?= $p['price'] > 0 ? money($p['price']) . ' ' . e(plan_cycle_label($p['billing_cycle'])) : 'Free' ?></option>
        <?php endforeach; ?>
      </select>
      <label>Your Name</label>
      <input type="text" name="name" value="<?= e(post('name')) ?>" required>
      <label>Business / Company Name</label>
      <input type="text" name="company" value="<?= e(post('company')) ?>" required>
      <label>City</label>
      <select name="city_id">
        <option value="">Select city</option>
        <?php foreach ($cities as $c): ?><option value="<?= $c['id'] ?>" <?= post('city_id') == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
      </select>
      <label>Email</label>
      <input type="email" name="email" value="<?= e(post('email')) ?>" required>
      <div class="form-row">
        <div><label>Password</label><input type="password" name="password" required></div>
        <div><label>Confirm Password</label><input type="password" name="password2" required></div>
      </div>
      <button class="btn btn-block" type="submit">Create Account</button>
    </form>
    <p class="center muted">Pehle se account hai? <a href="<?= url('login.php') ?>">Login karein</a></p>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
