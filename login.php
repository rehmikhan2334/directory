<?php
require 'includes/init.php';
if (is_logged_in()) redirect(dashboard_url());

$error = '';
if (is_post()) {
    csrf_check();
    if (too_many_attempts()) {
        $error = 'Too many failed attempts. Please try again in 10 minutes.';
    } else {
        $result = attempt_login(strtolower(post('email')), $_POST['password'] ?? '');
        if ($result === true) {
            unset($_SESSION['login_attempts']);
            $next = get('next');
            // Sirf apni site ke andar redirect (open redirect se bachao)
            if ($next && str_starts_with($next, '/') && !str_starts_with($next, '//')) {
                header('Location: ' . $next);
                exit;
            }
            redirect(dashboard_url());
        }
        add_failed_attempt();
        $error = $result;
    }
}

$pageTitle = 'Sign In';
require 'includes/header.php';
?>
<div class="auth-wrap">
  <div class="auth-side">
    <h2>Welcome back to <?= e(setting('site_name')) ?></h2>
    <p>Manage your listing, reply to reviews and respond to new leads, all from one dashboard.</p>
    <ul>
      <li><i class="fa-solid fa-circle-check"></i> Track profile views & leads</li>
      <li><i class="fa-solid fa-circle-check"></i> Post events, jobs and deals</li>
      <li><i class="fa-solid fa-circle-check"></i> Respond to customer reviews</li>
    </ul>
  </div>
  <div class="auth-main">
    <div class="auth-box">
      <h1>Sign in</h1>
      <p class="muted">Enter your details to access your dashboard.</p>
      <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
      <form method="post" class="form">
        <?= csrf_field() ?>
        <label>Email address</label>
        <div class="input-icon"><i class="fa-regular fa-envelope"></i><input type="email" name="email" value="<?= e(post('email')) ?>" placeholder="you@example.com" required autofocus></div>
        <label style="display:flex;justify-content:space-between">Password <a href="<?= url('forgot.php') ?>" style="font-weight:600">Forgot password?</a></label>
        <div class="input-icon"><i class="fa-solid fa-lock"></i><input type="password" name="password" placeholder="••••••••" required></div>
        <button class="btn btn-lg btn-block" type="submit">Sign In <i class="fa-solid fa-arrow-right"></i></button>
      </form>
      <p class="center muted" style="margin-top:18px">New here? <a href="<?= url('register.php?type=user') ?>">Create a free account</a> · <a href="<?= url('join.php') ?>">List your practice</a></p>
      <?php if (!empty($_SESSION['unverified_email'])): ?><p class="center small"><a href="<?= url('verify.php') ?>">Resend verification email</a></p><?php endif; ?>
      <div class="demo-box"><b><i class="fa-solid fa-flask"></i> Demo accounts</b><br>
        Admin: <code>admin@example.com</code> / <code>admin123</code><br>
        Member: <code>member@example.com</code> / <code>member123</code></div>
    </div>
  </div>
</div>
</main>
</body>
</html>
