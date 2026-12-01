<?php
// How it works: patients + providers, tabbed
require 'includes/init.php';
$site = setting('site_name');
$pageTitle = 'How It Works';
$metaDesc = 'How to search, compare and contact ketamine care providers on ' . $site . ', and how providers list and get verified.';
require 'includes/header.php';
$tab = get('for') === 'providers' ? 'providers' : 'patients';
?>
<section class="page-hero page-hero-ill">
  <div class="container">
    <div class="ph-illo" aria-hidden="true"><?= illo('search') ?></div>
    <div class="breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / How it works</div>
    <span class="eyebrow">How it works</span>
    <h1 class="reveal">From first search to first conversation</h1>
    <p class="reveal">Whether you're looking for care or offering it, here's what to expect.</p>
    <div class="seg-tabs reveal" role="tablist">
      <a role="tab" class="<?= $tab === 'patients' ? 'on' : '' ?>" href="?for=patients" aria-selected="<?= $tab === 'patients' ? 'true' : 'false' ?>"><i class="fa-regular fa-user"></i> For patients</a>
      <a role="tab" class="<?= $tab === 'providers' ? 'on' : '' ?>" href="?for=providers" aria-selected="<?= $tab === 'providers' ? 'true' : 'false' ?>"><i class="fa-solid fa-stethoscope"></i> For providers</a>
    </div>
  </div>
</section>
<section class="section">
  <div class="container">
  <?php if ($tab === 'patients'): $steps = [
      ['fa-solid fa-magnifying-glass', 'Search your way', 'Type a condition, provider name or plain sentence such as "PTSD care in Austin with telehealth". Filter by state, city, ZIP, distance, telehealth and insurance.', 'search.php', 'Start searching'],
      ['fa-solid fa-scale-balanced', 'Compare with confidence', 'Open profiles to see services, conditions treated, credentials, photos, hours, location and moderated patient reviews. Look for the verified badge.', 'locations.php', 'Browse locations'],
      ['fa-regular fa-heart', 'Save and come back', 'Create a free account to save providers and searches, see recently viewed profiles and keep all your enquiries in one place.', 'register.php?type=user', 'Create free account'],
      ['fa-regular fa-paper-plane', 'Reach out directly', 'Send an enquiry, start a live chat or book a consultation with the provider. Your message goes only to them.', 'treatments.php', 'Learn about conditions first'],
  ]; else: $steps = [
      ['fa-regular fa-pen-to-square', 'Create your listing', 'Sign up free and add your practice details, services, conditions treated, credentials, photos and map location.', 'join.php', 'List your practice'],
      ['fa-solid fa-shield-halved', 'Get verified', 'Submit your supervising clinician\'s licence details. After our review, a verified badge appears on your profile and in search.', 'faq.php', 'Verification FAQ'],
      ['fa-solid fa-chart-line', 'Go live and grow', 'Appear in local and condition searches, receive enquiries and live chats, reply to reviews and track views in your analytics dashboard.', 'plans.php', 'Compare plans'],
      ['fa-solid fa-sliders', 'Stay in control', 'Edit your listing any time, manage multiple services, and upgrade, downgrade or cancel your plan whenever you like.', 'login.php', 'Provider login'],
  ]; endif; ?>
    <div class="hiw reveal-stagger">
      <?php foreach ($steps as $i => [$ic, $t, $d, $l, $lt]): ?>
        <div class="hiw-step"><span class="hiw-n"><?= $i + 1 ?></span><span class="hiw-ic"><i class="<?= $ic ?>"></i></span><h3><?= e($t) ?></h3><p><?= e($d) ?></p><a href="<?= url($l) ?>"><?= e($lt) ?> <i class="fa-solid fa-arrow-right"></i></a></div>
      <?php endforeach; ?>
    </div>
    <div class="grid grid-3 reveal-stagger" style="margin-top:48px">
      <?php if ($tab === 'patients'): ?>
        <div class="card"><h3><i class="fa-solid fa-circle-check" style="color:var(--primary)"></i> Free for patients</h3><p class="muted">Searching, saving and contacting providers never costs anything.</p></div>
        <div class="card"><h3><i class="fa-solid fa-user-lock" style="color:var(--primary)"></i> Private by default</h3><p class="muted">Enquiries go only to the providers you contact. Delete your account any time.</p></div>
        <div class="card"><h3><i class="fa-solid fa-life-ring" style="color:var(--primary)"></i> Need help now?</h3><p class="muted">In a crisis, call or text 988 (US) or dial 911. Don't wait for a provider reply.</p></div>
      <?php else: ?>
        <div class="card"><h3><i class="fa-solid fa-calendar-xmark" style="color:var(--primary)"></i> No long contracts</h3><p class="muted">Monthly or yearly plans. Cancel whenever you like; your plan runs to the end of the period.</p></div>
        <div class="card"><h3><i class="fa-solid fa-ban" style="color:var(--primary)"></i> No pay-to-verify</h3><p class="muted">The badge depends on licence review only, which keeps it meaningful for patients.</p></div>
        <div class="card"><h3><i class="fa-regular fa-comment-dots" style="color:var(--primary)"></i> Real enquiries</h3><p class="muted">Patients contact you directly through your profile, chat or booking link.</p></div>
      <?php endif; ?>
    </div>
  </div>
</section>
<section class="section-sm"><div class="container">
  <div class="cta"><div class="cta-left"><div class="cta-icon"><?= brand_mark_svg(30) ?></div><div><h2><?= $tab === 'patients' ? 'Start your search' : 'Ready to join?' ?></h2><p><?= $tab === 'patients' ? 'It takes less than a minute to see providers near you.' : 'Create your listing in a few minutes — start free.' ?></p></div></div>
    <div class="cta-actions"><a class="btn btn-lg btn-white" href="<?= url($tab === 'patients' ? 'search.php' : 'join.php') ?>"><?= $tab === 'patients' ? 'Find a provider' : 'List your practice' ?></a></div></div>
</div></section>
<?php require 'includes/footer.php'; ?>
