<?php
// Email verification: verify the account from the link, or resend the link
require 'includes/init.php';

$token = get('token');
if ($token !== '') {
    $vu = preg_match('/^[a-f0-9]{48}$/', $token) ? db_one("SELECT * FROM users WHERE verify_token = ?", [$token]) : null;
    if (!$vu) {
        flash('error', 'This verification link is invalid or has already been used.');
        redirect('verify.php');
    }
    db_exec("UPDATE users SET email_verified_at = NOW(), verify_token = '' WHERE id = ?", [(int)$vu['id']]);
    unset($_SESSION['unverified_email']);
    login_user($vu);
    flash('success', 'Your email is verified. Welcome!');
    if (!empty($_SESSION['after_verify_plan'])) {
        [$pid, $cyc] = $_SESSION['after_verify_plan'];
        unset($_SESSION['after_verify_plan']);
        redirect('checkout.php?plan=' . (int)$pid . '&cycle=' . $cyc);
    }
    redirect(dashboard_url($vu));
}

if (is_post()) {
    csrf_check();
    $email = strtolower(post('email') ?: ($_SESSION['unverified_email'] ?? ''));
    $vu = db_one("SELECT * FROM users WHERE email = ? AND email_verified_at IS NULL", [$email]);
    // Same message either way, so emails can't be probed
    if ($vu && (time() - (int)($_SESSION['verify_sent_at'] ?? 0)) > 60) {
        send_verification($vu);
        $_SESSION['verify_sent_at'] = time();
    }
    flash('success', 'If that email has an unverified account, a new verification link has been sent.');
    redirect('verify.php');
}

$noindex = true;
$pageTitle = 'Verify your email';
require 'includes/header.php';
?>
<div class="container section narrow">
  <div class="card center" style="padding:40px">
    <div class="cta-icon" style="margin:0 auto 18px;border-color:var(--border);color:var(--primary)"><i class="fa-regular fa-envelope-open"></i></div>
    <h1>Check your inbox</h1>
    <p class="muted">We sent a verification link to <b><?= e($_SESSION['unverified_email'] ?? 'your email') ?></b>. Click the link to activate your account. The email can take a few minutes; check your spam folder too.</p>
    <form method="post" class="form" style="text-align:left;max-width:380px;margin:20px auto 0">
      <?= csrf_field() ?>
      <label for="vemail">Didn't get it? Resend to</label>
      <input type="email" id="vemail" name="email" value="<?= e($_SESSION['unverified_email'] ?? '') ?>" required>
      <button class="btn btn-block" type="submit">Resend verification link</button>
    </form>
    <p class="small muted" style="margin-top:16px"><a href="<?= url('login.php') ?>">Back to login</a></p>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
