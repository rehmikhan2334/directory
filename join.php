<?php
// Provider landing page: "List your practice"
require 'includes/init.php';
$plans = db_all("SELECT * FROM plans WHERE status = 'active' ORDER BY sort_order, price");
$providerCount = (int)db_val("SELECT COUNT(*) FROM users WHERE role = 'member' AND status = 'active'");
$pageTitle = 'List Your Practice';
$metaDesc = 'Create a provider profile on ' . setting('site_name') . ' and connect with people looking for care in your area.';
require 'includes/header.php';
?>
<section class="page-head center" style="--hero-photo-c:url('<?= stock_img(4266944, 1920) ?>')">
  <div class="container">
    <span class="eyebrow">For providers</span>
    <h1>Help more patients find your practice</h1>
    <p>Create a clear, trustworthy profile, receive enquiries directly and manage everything from one dashboard.</p>
    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-top:22px">
      <a class="btn btn-lg" href="#plans">See plans</a>
      <a class="btn btn-lg btn-ghost" href="<?= url('register.php') ?>">Start free</a>
    </div>
  </div>
</section>

<div class="container section">
  <div class="section-head center" style="justify-content:center"><div><span class="eyebrow">Why list with us</span><h2>Built for healthcare providers</h2></div></div>
  <div class="grid grid-3">
    <?php foreach ([
        ['fa-solid fa-user-doctor', 'A complete provider profile', 'Show your services, conditions treated, credentials, insurance and telehealth options, photos and location map.'],
        ['fa-regular fa-envelope', 'Direct patient enquiries', 'Enquiries and live chat messages go straight to your dashboard and email. No middlemen.'],
        ['fa-solid fa-shield-halved', 'Verification you can show', 'Paid plans can apply for a verified badge. We only show it after our team has reviewed your licence details.'],
        ['fa-regular fa-star', 'Patient reviews', 'Collect moderated reviews from patients and reply professionally.'],
        ['fa-solid fa-magnifying-glass-location', 'Local search visibility', 'Appear in searches by city, state, ZIP code, treatment and provider type.'],
        ['fa-solid fa-chart-line', 'Simple insights', 'See your profile views, enquiries and reviews at a glance.'],
    ] as [$ic, $t, $d]): ?>
      <div class="card feature-card"><div class="stat-icon" style="margin-bottom:14px"><i class="<?= $ic ?>"></i></div><h3><?= e($t) ?></h3><p class="muted"><?= e($d) ?></p></div>
    <?php endforeach; ?>
  </div>
</div>

<section class="section" style="background:#f4f8f8">
  <div class="container">
    <div class="section-head center" style="justify-content:center"><div><span class="eyebrow">How it works</span><h2>Live in three steps</h2></div></div>
    <div class="grid grid-3 steps-3">
      <div class="card step-card"><div class="n"><i class="fa-regular fa-pen-to-square"></i></div><h3>1. Apply</h3><p class="muted">Create your account and fill in your practice details, services and location.</p></div>
      <div class="card step-card"><div class="n"><i class="fa-solid fa-user-check"></i></div><h3>2. Get reviewed</h3><p class="muted">Our team checks your listing. On eligible plans you can submit licence details for a verified badge.</p></div>
      <div class="card step-card"><div class="n"><i class="fa-solid fa-rocket"></i></div><h3>3. Go live</h3><p class="muted">Your profile appears in search and patients can contact you directly.</p></div>
    </div>
  </div>
</section>

<div class="container section" id="plans">
  <div class="section-head center" style="justify-content:center"><div><span class="eyebrow">Plans</span><h2>Choose your plan</h2><p class="muted">Start free and upgrade anytime. Cancel anytime.</p></div></div>
  <?php require 'includes/plan_cards.php'; ?>

  <div class="narrow-wide faq" style="margin-top:72px">
    <div class="section-head center" style="justify-content:center"><div><span class="eyebrow">FAQ</span><h2>Questions from providers</h2></div></div>
    <details open><summary>Who can list on <?= e(setting('site_name')) ?>?</summary><p>Licensed clinics and clinicians, therapists, coaches, retreats and other care providers that serve patients in our directory's areas. Listings that make unsupported medical claims are not accepted.</p></details>
    <details><summary>How does the verified badge work?</summary><p>Verification is a manual review of the licence and practice details you submit. The badge is only shown after our team marks your listing as verified; choosing a plan alone does not make you verified.</p></details>
    <details><summary>How am I billed?</summary><p>Paid plans are billed by card through Stripe, monthly or yearly. You can upgrade, downgrade or cancel from your dashboard; a cancelled plan stays active until the end of the paid period.</p></details>
    <details><summary>Can I edit my listing later?</summary><p>Yes. Everything on your profile can be updated any time from your provider dashboard.</p></details>
    <details><summary>Do you share patient data?</summary><p>Enquiries are sent only to the provider(s) the patient contacted or matched with. See our <a href="<?= url('page.php?slug=privacy-policy') ?>">Privacy Policy</a>.</p></details>
  </div>
</div>

<div class="container" style="padding-bottom:72px">
  <div class="cta">
    <div class="cta-left"><div class="cta-icon"><i class="fa-solid fa-stethoscope"></i></div><div><h2>Ready to be found by patients near you?</h2><p><?= $providerCount ? 'Join ' . number_format($providerCount) . ' providers already listed.' : 'Create your listing in a few minutes.' ?></p></div></div>
    <div class="cta-actions"><a class="btn btn-lg btn-white" href="<?= url('register.php') ?>">Create your listing</a></div>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
