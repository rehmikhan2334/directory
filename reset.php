<?php
// Reset password (from the forgot.php link)
require 'includes/init.php';

$token = get('token') ?: post('token');
$ru = preg_match('/^[a-f0-9]{48}$/', $token)
    ? db_one("SELECT * FROM users WHERE reset_token = ? AND reset_expires > NOW()", [hash('sha256', $token)])
    : null;

if (is_post() && $ru) {
    csrf_check();
    $pw = $_POST['password'] ?? '';
    if (strlen($pw) < 8) {
        flash('error', 'Password must be at least 8 characters.');
    } elseif ($pw !== ($_POST['password2'] ?? '')) {
        flash('error', 'Passwords do not match.');
    } else {
        db_exec("UPDATE users SET password = ?, reset_token = '', reset_expires = NULL, email_verified_at = COALESCE(email_verified_at, NOW()) WHERE id = ?",
            [password_hash($pw, PASSWORD_DEFAULT), (int)$ru['id']]);
        log_activity('Password reset', $ru['email']);
        flash('success', 'Your password has been changed. Please log in.');
        redirect('login.php');
    }
    redirect('reset.php?token=' . urlencode($token));
}

$noindex = true;
$pageTitle = 'Reset password';
require 'includes/header.php';
?>
<div class="container section narrow">
  <div class="card" style="padding:36px">
    <?php if (!$ru): ?>
      <h1>Link expired</h1>
      <p class="muted">This password reset link is invalid or has expired. Reset links work for 1 hour.</p>
      <a class="btn" href="<?= url('forgot.php') ?>">Request a new link</a>
    <?php else: ?>
      <h1>Choose a new password</h1>
      <p class="muted">For <?= e($ru['email']) ?></p>
      <form method="post" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <label for="rp1">New password</label><input type="password" id="rp1" name="password" minlength="8" required autocomplete="new-password">
        <label for="rp2">Confirm new password</label><input type="password" id="rp2" name="password2" minlength="8" required autocomplete="new-password">
        <button class="btn btn-lg btn-block" type="submit">Update password</button>
      </form>
    <?php endif; ?>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
