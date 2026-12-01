<?php
// Contact form -> admin > Contact Messages
require 'includes/init.php';
$topics = ['general' => 'General question', 'patient' => 'Help finding care', 'provider' => 'Listing or account help', 'correction' => 'Report an error on a listing', 'billing' => 'Billing', 'partnership' => 'Partnerships & media'];
if (is_post()) {
    csrf_check();
    if (post('website_hp') !== '') redirect('contact.php');
    $topic = $topics[post('topic')] ?? 'General question';
    if (post('name') === '' || !valid_email(post('email')) || mb_strlen(post('message')) < 5) {
        flash('error', 'Please add your name, a valid email address and a message.');
    } else {
        db_exec("INSERT INTO messages (name, email, subject, message) VALUES (?, ?, ?, ?)", [post('name'), post('email'), $topic . (post('subject') !== '' ? ': ' . post('subject') : ''), post('message')]);
        foreach (db_all("SELECT id FROM users WHERE role = 'admin'") as $a) notify($a['id'], 'New contact message: ' . $topic, post('name'), 'admin/messages.php', 'fa-regular fa-envelope');
        $_SESSION['contact_sent'] = 1;
    }
    redirect('contact.php');
}
$sent = !empty($_SESSION['contact_sent']);
unset($_SESSION['contact_sent']);
$pageTitle = 'Contact Us';
$metaDesc = 'Get in touch with the ' . setting('site_name') . ' team about finding care, listings, billing or partnerships.';
require 'includes/header.php';
?>
<section class="page-hero page-hero-ill">
  <div class="container">
    <div class="ph-illo" aria-hidden="true"><?= illo('mail') ?></div>
    <div class="breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / Contact</div>
    <span class="eyebrow">Contact</span>
    <h1 class="reveal">We're here to help</h1>
    <p class="reveal">Questions about finding care, your listing, billing or partnerships — send us a message and we'll reply within one business day.</p>
  </div>
</section>
<section class="section">
  <div class="container contact-grid">
    <div class="contact-cards reveal-stagger">
      <a class="cc" href="mailto:<?= e(setting('contact_email')) ?>"><i class="fa-regular fa-envelope"></i><b>Email</b><span><?= e(setting('contact_email')) ?></span></a>
      <?php if (setting('contact_phone')): ?><a class="cc" href="tel:<?= e(preg_replace('/[^0-9+]/', '', setting('contact_phone'))) ?>"><i class="fa-solid fa-phone"></i><b>Phone</b><span><?= e(setting('contact_phone')) ?></span></a><?php endif; ?>
      <a class="cc" href="<?= url('faq.php') ?>"><i class="fa-regular fa-circle-question"></i><b>FAQ</b><span>Answers to common questions</span></a>
      <div class="cc crisis"><i class="fa-solid fa-life-ring"></i><b>In crisis?</b><span>We can't respond to emergencies. Call or text <b>988</b> (US) or dial <b>911</b>.</span></div>
    </div>
    <div class="card contact-form reveal" style="padding:clamp(22px,3vw,36px)">
      <?php if ($sent): ?>
        <div class="form-done center" style="padding:40px 10px"><div class="result-icon ok"><i class="fa-solid fa-check"></i></div><h2>Message sent</h2><p class="muted">Thanks for reaching out. We'll reply to your email within one business day.</p><a class="btn btn-light" href="<?= url('contact.php') ?>">Send another message</a></div>
      <?php else: ?>
      <h2 style="margin-top:0">Send a message</h2>
      <form method="post" class="form" novalidate>
        <?= csrf_field() ?>
        <input type="text" name="website_hp" value="" style="display:none" tabindex="-1" autocomplete="off">
        <label>What's it about?</label>
        <div class="topic-pills"><?php foreach ($topics as $k => $l): ?><label><input type="radio" name="topic" value="<?= $k ?>" <?= $k === 'general' ? 'checked' : '' ?>><span><?= e($l) ?></span></label><?php endforeach; ?></div>
        <div class="form-row">
          <div><label for="cn">Name</label><input id="cn" type="text" name="name" value="<?= e(current_user()['name'] ?? '') ?>" required autocomplete="name"></div>
          <div><label for="ce">Email</label><input id="ce" type="email" name="email" value="<?= e(current_user()['email'] ?? '') ?>" required autocomplete="email"></div>
        </div>
        <label for="cs">Subject (optional)</label><input id="cs" type="text" name="subject">
        <label for="cm">Message</label><textarea id="cm" name="message" rows="6" required placeholder="Please don't include personal medical details."></textarea>
        <button class="btn btn-lg" type="submit"><i class="fa-regular fa-paper-plane"></i> Send message</button>
        <p class="small muted" style="margin-top:10px">By sending this form you agree to our <a href="<?= url('page.php?slug=privacy-policy') ?>">Privacy Policy</a>.</p>
      </form>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php require 'includes/footer.php'; ?>
