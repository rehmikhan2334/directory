<?php
// "Claim this listing" request -> admin > Claim Requests
require 'includes/init.php';

$m = db_one("SELECT p.*, u.id AS uid FROM member_profiles p JOIN users u ON u.id = p.user_id WHERE p.slug = ? AND u.role = 'member'", [get('slug')]);
if (!$m || setting('enable_claims', '1') !== '1') redirect('search.php');

if (is_post()) {
    csrf_check();
    if (post('name') === '' || !valid_email(post('email'))) {
        flash('error', 'Please enter your name and a valid email.');
    } else {
        db_exec("INSERT INTO claims (member_id, name, email, phone, role, message) VALUES (?, ?, ?, ?, ?, ?)",
            [(int)$m['uid'], post('name'), post('email'), post('phone'), post('role'), post('message')]);
        flash('success', 'Your claim request has been submitted. Our team will verify and contact you.');
        redirect('profile.php?slug=' . urlencode($m['slug']));
    }
    redirect('claim.php?slug=' . urlencode($m['slug']));
}

$pageTitle = 'Claim ' . $m['company'];
require 'includes/header.php';
?>
<div class="auth-wrap">
  <div class="auth-side">
    <h2>Is this your business?</h2>
    <p>Claim <b><?= e($m['company']) ?></b> to update information, add photos, reply to reviews and receive leads.</p>
    <ul>
      <li><i class="fa-solid fa-circle-check"></i> Free to claim</li>
      <li><i class="fa-solid fa-circle-check"></i> Verified within 1-2 business days</li>
      <li><i class="fa-solid fa-circle-check"></i> Full control of your listing</li>
    </ul>
  </div>
  <div class="auth-main">
    <div class="auth-box">
      <img src="<?= img_url($m['logo']) ?>" alt="" style="width:72px !important;height:72px !important;max-width:72px !important;border-radius:16px;margin-bottom:14px;object-fit:cover">
      <h1>Claim this listing</h1>
      <p class="muted"><?= e($m['company']) ?></p>
      <form method="post" class="form">
        <?= csrf_field() ?>
        <div class="form-row">
          <div><label>Your name</label><input type="text" name="name" required></div>
          <div><label>Your role</label><input type="text" name="role" placeholder="Owner, Manager..."></div>
        </div>
        <div class="form-row">
          <div><label>Business email</label><input type="email" name="email" required></div>
          <div><label>Phone</label><input type="text" name="phone"></div>
        </div>
        <label>How can we verify you?</label>
        <textarea name="message" rows="4" placeholder="E.g. I can verify via the business phone number or documents."></textarea>
        <button class="btn btn-lg btn-block" type="submit"><i class="fa-solid fa-hand"></i> Submit Claim</button>
      </form>
    </div>
  </div>
</div>
</main>
</body>
</html>
