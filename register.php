<?php
require 'includes/init.php';
if (is_logged_in()) redirect('account/index.php');
if (setting('allow_registration', '1') !== '1') {
    flash('info', 'New registrations are currently closed.');
    redirect('index.php');
}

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

        send_email($email, 'welcome', ['name' => $name, 'company' => $company]);
        if ($plan['price'] > 0) send_email($email, 'invoice_created', ['name' => $name, 'plan' => $plan['name'], 'amount' => money($plan['price']), 'invoice_id' => '']);
        login_user(['id' => $uid]);
        flash('success', 'Welcome! Aapka account ban gaya hai. Ab apni profile complete karein.');
        if ($plan['price'] > 0) flash('info', $plan['name'] . ' plan ki invoice ban gayi hai. Payment ke baad plan activate ho jayega.');
        if ($status === 'pending') flash('info', 'Aapki listing admin approval ke baad search mein show hogi.');
        redirect('account/profile.php');
    }
}

$pageTitle = 'Create your listing';
$selPlan = db_one("SELECT * FROM plans WHERE id = ?", [$planId]);
require 'includes/header.php';
?>
<div class="auth-wrap">
  <div class="auth-side">
    <h2>Get your business in front of new customers</h2>
    <p>Create your free listing in under 2 minutes. Upgrade anytime to unlock more features.</p>
    <?php if ($selPlan): ?>
      <div style="background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.2);border-radius:14px;padding:18px;margin-top:20px">
        <div class="small" style="opacity:.8">Selected plan</div>
        <div style="font-size:22px;font-weight:800"><?= e($selPlan['name']) ?> — <?= $selPlan['price'] > 0 ? money($selPlan['price']) . ' ' . e(plan_cycle_label($selPlan['billing_cycle'])) : 'Free' ?></div>
      </div>
    <?php endif; ?>
    <ul>
      <li><i class="fa-solid fa-circle-check"></i> Your own business profile page</li>
      <li><i class="fa-solid fa-circle-check"></i> Collect reviews and build trust</li>
      <li><i class="fa-solid fa-circle-check"></i> Receive leads & quote requests</li>
    </ul>
  </div>
  <div class="auth-main">
    <div class="auth-box">
      <h1>Create your account</h1>
      <p class="muted">List your business and start getting customers.</p>
      <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
      <form method="post" class="form">
        <?= csrf_field() ?>
        <label>Membership Plan</label>
        <select name="plan_id">
          <?php foreach ($plans as $p): ?>
            <option value="<?= $p['id'] ?>" <?= $planId == $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?> — <?= $p['price'] > 0 ? money($p['price']) . ' ' . e(plan_cycle_label($p['billing_cycle'])) : 'Free' ?></option>
          <?php endforeach; ?>
        </select>
        <div class="form-row">
          <div><label>Your Name</label><input type="text" name="name" value="<?= e(post('name')) ?>" required></div>
          <div><label>City</label>
            <select name="city_id"><option value="">Select city</option>
              <?php foreach ($cities as $c): ?><option value="<?= $c['id'] ?>" <?= post('city_id') == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
            </select></div>
        </div>
        <label>Business / Company Name</label>
        <input type="text" name="company" value="<?= e(post('company')) ?>" required>
        <label>Email address</label>
        <input type="email" name="email" value="<?= e(post('email')) ?>" required>
        <div class="form-row">
          <div><label>Password</label><input type="password" name="password" required></div>
          <div><label>Confirm Password</label><input type="password" name="password2" required></div>
        </div>
        <button class="btn btn-lg btn-block" type="submit">Create Account <i class="fa-solid fa-arrow-right"></i></button>
      </form>
      <p class="center muted" style="margin-top:18px">Already have an account? <a href="<?= url('login.php') ?>">Sign in</a></p>
    </div>
  </div>
</div>
</main>
</body>
</html>
