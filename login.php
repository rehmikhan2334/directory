<?php
require 'includes/init.php';
if (is_logged_in()) redirect(is_admin() ? 'admin/index.php' : 'account/index.php');

$error = '';
if (is_post()) {
    csrf_check();
    if (too_many_attempts()) {
        $error = 'Bohat zyada ghalat koshishein. 10 minute baad try karein.';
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
            redirect(is_admin() ? 'admin/index.php' : 'account/index.php');
        }
        add_failed_attempt();
        $error = $result;
    }
}

$pageTitle = 'Login';
require 'includes/header.php';
?>
<div class="container section narrow">
  <div class="card">
    <h1>Login</h1>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <label>Email</label>
      <input type="email" name="email" value="<?= e(post('email')) ?>" required autofocus>
      <label>Password</label>
      <input type="password" name="password" required>
      <button class="btn btn-block" type="submit">Login</button>
    </form>
    <p class="center muted">Account nahi hai? <a href="<?= url('plans.php') ?>">Join karein</a></p>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
