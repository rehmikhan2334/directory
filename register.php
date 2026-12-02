<?php
// Sign up: provider (listing + plan) or free user (patient) account
require 'includes/init.php';
if (is_logged_in()) redirect(dashboard_url());

$type = get('type') === 'user' || post('type') === 'user' ? 'user' : 'provider';
if ($type === 'provider' && setting('allow_registration', '1') !== '1') {
    flash('info', 'New provider registrations are currently closed.');
    redirect('index.php');
}
if ($type === 'user' && setting('allow_user_accounts', '1') !== '1') redirect('register.php');

$plans = db_all("SELECT * FROM plans WHERE status = 'active' ORDER BY sort_order, price");
$cities = db_all("SELECT * FROM cities ORDER BY name");
$planId = (int)(post('plan_id') ?: get('plan'));
if (!db_val("SELECT COUNT(*) FROM plans WHERE id = ? AND status='active'", [$planId])) $planId = free_plan_id();
$cycle = (post('cycle') ?: get('cycle')) === 'yearly' ? 'yearly' : 'monthly';

$errors = [];
if (is_post()) {
    csrf_check();
    if (post('website_hp') !== '') redirect('register.php'); // bots
    $name = post('name');
    $email = strtolower(post('email'));
    $company = post('company');
    $password = $_POST['password'] ?? '';

    if ($name === '') $errors[] = 'Name is required.';
    if ($type === 'provider' && $company === '') $errors[] = 'Practice / business name is required.';
    if (!valid_email($email)) $errors[] = 'Please enter a valid email.';
    if ($email !== strtolower(post('email2', $email))) $errors[] = 'Email addresses do not match.';
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($password !== ($_POST['password2'] ?? '')) $errors[] = 'Passwords do not match.';
    if (!post('agree')) $errors[] = 'Please accept the Terms of Use and Privacy Policy.';
    if (db_val("SELECT COUNT(*) FROM users WHERE email = ?", [$email])) $errors[] = 'This email is already registered. Try logging in.';

    if (!$errors) {
        $needVerify = setting('require_email_verification') === '1';
        if ($type === 'user') {
            $uid = db_exec("INSERT INTO users (name, email, password, role, status, email_verified_at) VALUES (?, ?, ?, 'user', 'active', " . ($needVerify ? 'NULL' : 'NOW()') . ")",
                [$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
        } else {
            $plan = db_one("SELECT * FROM plans WHERE id = ?", [$planId]);
            $status = setting('auto_approve_members') === '1' ? 'active' : 'pending';
            $uid = db_exec("INSERT INTO users (name, email, password, role, status, plan_id, email_verified_at) VALUES (?, ?, ?, 'member', ?, ?, " . ($needVerify ? 'NULL' : 'NOW()') . ")",
                [$name, $email, password_hash($password, PASSWORD_DEFAULT), $status, free_plan_id()]);
            $cityId = ((int)post('city_id')) ?: null;
            $c = $cityId ? db_one("SELECT * FROM cities WHERE id = ?", [$cityId]) : null;
            db_exec("INSERT INTO member_profiles (user_id, company, slug, city_id, state_code, lat, lng) VALUES (?, ?, ?, ?, ?, ?, ?)",
                [$uid, $company, unique_slug('member_profiles', $company, 0, 'user_id'), $cityId, $c['state_code'] ?? '', $c['lat'] ?? null, $c['lng'] ?? null]);
            if ($cat = (int)post('category_id')) db_exec("INSERT IGNORE INTO member_categories (user_id, category_id) VALUES (?, ?)", [$uid, $cat]);
            send_email($email, 'welcome', ['name' => $name, 'company' => $company]);
        }
        $user = db_one("SELECT * FROM users WHERE id = ?", [$uid]);
        log_activity('Sign up', ($type === 'user' ? 'User' : 'Provider') . ': ' . $email);

        if ($needVerify) {
            send_verification($user);
            $_SESSION['unverified_email'] = $email;
            if ($type === 'provider' && $planId !== free_plan_id()) $_SESSION['after_verify_plan'] = [$planId, $cycle];
            flash('success', 'Account created! Please check your email and click the verification link to continue.');
            redirect('verify.php');
        }

        login_user($user);
        $next = post('next') ?: get('next');
        if ($type === 'user' && $next && str_starts_with($next, '/') && !str_starts_with($next, '//')) {
            flash('success', 'Welcome! Your account is ready.');
            header('Location: ' . $next); exit;
        }
        if ($type === 'user') {
            flash('success', 'Welcome! Your account is ready. You can now save providers, write reviews and track your enquiries.');
            redirect('user/index.php');
        }
        flash('success', 'Welcome! Your listing has been created. Complete your profile so patients can find you.');
        if ($planId !== free_plan_id()) redirect('checkout.php?plan=' . $planId . '&cycle=' . $cycle);
        redirect('account/listing.php?section=basic');
    }
}

$selPlan = db_one("SELECT * FROM plans WHERE id = ?", [$planId]);
$categories = db_all("SELECT * FROM categories WHERE parent_id IS NULL ORDER BY name");
$noindex = true;
$pageTitle = $type === 'user' ? 'Create a free account' : 'List your practice';
require 'includes/header.php';
?>
<div class="auth-wrap">
  <div class="auth-side">
    <?php if ($type === 'user'): ?>
      <h2>Create your free account</h2>
      <p>Save providers you're interested in, keep track of your enquiries and share your experience with others.</p>
      <ul>
        <li><i class="fa-solid fa-circle-check"></i> Save and compare providers</li>
        <li><i class="fa-solid fa-circle-check"></i> See all your enquiries in one place</li>
        <li><i class="fa-solid fa-circle-check"></i> Write and manage your reviews</li>
      </ul>
    <?php else: ?>
      <h2>Grow your practice. Reach patients seeking care.</h2>
      <p>Create your listing in a few minutes. Start free and upgrade whenever you want.</p>
      <?php if ($selPlan): ?>
        <div class="plan-chip">
          <div class="small" style="opacity:.8">Selected plan</div>
          <div style="font-size:22px;font-weight:800"><?= e($selPlan['name']) ?> — <?= $selPlan['price'] > 0 ? money($cycle === 'yearly' && $selPlan['price_yearly'] > 0 ? $selPlan['price_yearly'] : $selPlan['price']) . ($cycle === 'yearly' ? ' / year' : ' / month') : 'Free' ?></div>
        </div>
      <?php endif; ?>
      <ul>
        <li><i class="fa-solid fa-circle-check"></i> Your own provider profile page</li>
        <li><i class="fa-solid fa-circle-check"></i> Receive enquiries and live chats</li>
        <li><i class="fa-solid fa-circle-check"></i> Collect reviews and build trust</li>
      </ul>
    <?php endif; ?>
  </div>
  <div class="auth-main">
    <div class="auth-box">
      <div class="seg-switch">
        <a class="<?= $type === 'provider' ? 'active' : '' ?>" href="<?= url('register.php') ?>"><i class="fa-solid fa-stethoscope"></i> I'm a provider</a>
        <a class="<?= $type === 'user' ? 'active' : '' ?>" href="<?= url('register.php?type=user') ?>"><i class="fa-regular fa-user"></i> I'm looking for care</a>
      </div>
      <h1><?= $type === 'user' ? 'Create free account' : 'Create your listing' ?></h1>
      <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
      <form method="post" class="form" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="type" value="<?= $type ?>">
        <?php if (get('next')): ?><input type="hidden" name="next" value="<?= e(get('next')) ?>"><?php endif; ?>
        <input type="text" name="website_hp" value="" style="display:none" tabindex="-1" autocomplete="off">
        <?php if ($type === 'provider'): ?>
          <div class="form-row">
            <div><label for="plan_id">Plan</label>
              <select name="plan_id" id="plan_id">
                <?php foreach ($plans as $p): ?><option value="<?= $p['id'] ?>" <?= $planId == $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?> — <?= $p['price'] > 0 ? money($p['price']) . '/mo' : 'Free' ?></option><?php endforeach; ?>
              </select></div>
            <div><label for="cycle">Billing</label>
              <select name="cycle" id="cycle"><option value="monthly">Monthly</option><option value="yearly" <?= $cycle === 'yearly' ? 'selected' : '' ?>>Yearly (save)</option></select></div>
          </div>
          <label for="company">Practice / business name</label>
          <input type="text" id="company" name="company" value="<?= e(post('company')) ?>" required>
          <div class="form-row">
            <div><label for="category_id">Provider type</label>
              <select name="category_id" id="category_id"><?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= post('category_id') == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
            <div><label for="city_id">City</label>
              <select name="city_id" id="city_id"><option value="">Select city</option><?php foreach ($cities as $c): ?><option value="<?= $c['id'] ?>" <?= post('city_id') == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?><?= $c['state_code'] ? ', ' . e($c['state_code']) : '' ?></option><?php endforeach; ?></select></div>
          </div>
        <?php endif; ?>
        <label for="name">Your name</label>
        <input type="text" id="name" name="name" value="<?= e(post('name')) ?>" required autocomplete="name">
        <div class="form-row">
          <div><label for="email">Email</label><input type="email" id="email" name="email" value="<?= e(post('email')) ?>" required autocomplete="email"></div>
          <div><label for="email2">Confirm email</label><input type="email" id="email2" name="email2" value="<?= e(post('email2')) ?>" required></div>
        </div>
        <div class="form-row">
          <div><label for="password">Password</label><input type="password" id="password" name="password" minlength="8" required autocomplete="new-password"></div>
          <div><label for="password2">Confirm password</label><input type="password" id="password2" name="password2" minlength="8" required autocomplete="new-password"></div>
        </div>
        <label class="check" style="margin-top:14px !important"><input type="checkbox" name="agree" value="1" <?= post('agree') ? 'checked' : '' ?>> I agree to the <a href="<?= url('page.php?slug=terms-of-service') ?>" target="_blank">Terms of Use</a> and <a href="<?= url('page.php?slug=privacy-policy') ?>" target="_blank">Privacy Policy</a></label>
        <button class="btn btn-lg btn-block" type="submit"><?= $type === 'user' ? 'Create Free Account' : 'Create Listing' ?> <i class="fa-solid fa-arrow-right"></i></button>
      </form>
      <p class="center muted" style="margin-top:18px">Already have an account? <a href="<?= url('login.php') ?>">Log in</a></p>
    </div>
  </div>
</div>
</main>
</body>
</html>
