<?php
// Contact form -> admin > Contact Messages
require 'includes/init.php';

if (is_post()) {
    csrf_check();
    if (post('website_hp') !== '') redirect('contact.php'); // spam bots ke liye honeypot
    if (post('name') === '' || !valid_email(post('email')) || post('message') === '') {
        flash('error', 'Naam, sahi email aur message zaroori hain.');
    } else {
        db_exec("INSERT INTO messages (name, email, subject, message) VALUES (?, ?, ?, ?)",
            [post('name'), post('email'), post('subject'), post('message')]);
        flash('success', 'Thank you! Your message has been sent. We will reply soon.');
    }
    redirect('contact.php');
}

$pageTitle = 'Contact Us';
require 'includes/header.php';
?>
<div class="auth-wrap">
  <div class="auth-side">
    <h2>Get in touch</h2>
    <p>Questions about listings, advertising or partnerships? We usually reply within one business day.</p>
    <ul>
      <li><i class="fa-regular fa-envelope"></i> <?= e(setting('contact_email')) ?></li>
      <?php if (setting('contact_phone')): ?><li><i class="fa-solid fa-phone"></i> <?= e(setting('contact_phone')) ?></li><?php endif; ?>
      <?php if (setting('contact_address')): ?><li><i class="fa-solid fa-location-dot"></i> <?= e(setting('contact_address')) ?></li><?php endif; ?>
    </ul>
  </div>
  <div class="auth-main">
    <div class="auth-box">
      <h1>Contact us</h1>
      <p class="muted">Send us a message and we'll get back to you.</p>
      <form method="post" class="form">
        <?= csrf_field() ?>
        <input type="text" name="website_hp" value="" style="display:none" tabindex="-1" autocomplete="off">
        <div class="form-row">
          <div><label>Name</label><input type="text" name="name" required></div>
          <div><label>Email</label><input type="email" name="email" required></div>
        </div>
        <label>Subject</label><input type="text" name="subject">
        <label>Message</label><textarea name="message" rows="5" required></textarea>
        <button class="btn btn-lg btn-block" type="submit"><i class="fa-solid fa-paper-plane"></i> Send Message</button>
      </form>
    </div>
  </div>
</div>
</main>
</body>
</html>
