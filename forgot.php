<?php
// Forgot password: email par reset link (1 ghante ke liye valid)
require 'includes/init.php';
if (is_logged_in()) redirect(dashboard_url());

if (is_post()) {
    csrf_check();
    $email = strtolower(post('email'));
    $last = (int)($_SESSION['reset_sent_at'] ?? 0);
    if (valid_email($email) && time() - $last > 60) {
        $fu = db_one("SELECT * FROM users WHERE email = ? AND status <> 'suspended'", [$email]);
        if ($fu) {
            $token = new_token();
            db_exec("UPDATE users SET reset_token = ?, reset_expires = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE id = ?", [hash('sha256', $token), (int)$fu['id']]);
            $link = site_base_url() . url('reset.php?token=' . $token);
            send_email($fu['email'], 'custom', ['name' => $fu['name']], 'Reset your password - ' . setting('site_name'),
                "Hi {name},\n\nWe received a request to reset your password. Open this link within 1 hour to choose a new password:\n" . $link .
                "\n\nIf you didn't ask for this, you can ignore this email; your password won't change.\n\n" . setting('site_name'));
            log_activity('Password reset requested', $fu['email']);
        }
        $_SESSION['reset_sent_at'] = time();
    }
    // Same message whether or not the email exists
    flash('success', 'If an account exists for that email, we have sent a password reset link. It is valid for 1 hour.');
    redirect('forgot.php');
}

$noindex = true;
$pageTitle = 'Forgot password';
require 'includes/header.php';
?>
<div class="container section narrow">
  <div class="card" style="padding:36px">
    <h1>Forgot your password?</h1>
    <p class="muted">Enter the email you signed up with and we'll send you a link to reset your password.</p>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <label for="femail">Email address</label>
      <input type="email" id="femail" name="email" required autofocus autocomplete="email">
      <button class="btn btn-lg btn-block" type="submit">Send reset link</button>
    </form>
    <p class="center small muted" style="margin-top:16px"><a href="<?= url('login.php') ?>">Back to login</a></p>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
