<?php
// About: mission, principles, how verification works, live numbers
require 'includes/init.php';
$n = [
    'providers' => (int)db_val("SELECT COUNT(*) FROM users WHERE role='member' AND status='active'"),
    'verified'  => (int)db_val("SELECT COUNT(*) FROM member_profiles p JOIN users u ON u.id = p.user_id AND u.status='active' WHERE p.verified = 1"),
    'states'    => (int)db_val("SELECT COUNT(DISTINCT state_code) FROM member_profiles WHERE state_code <> ''"),
    'reviews'   => (int)db_val("SELECT COUNT(*) FROM reviews WHERE status='approved'"),
];
$story = db_one("SELECT * FROM pages WHERE slug = 'about-us' AND status = 'published'");
$site = setting('site_name');
$pageTitle = 'About Us';
$metaDesc = $site . ' is an independent directory that helps people find and compare ketamine and mental-health care providers, with transparent verification and moderated reviews.';
require 'includes/header.php';
?>
<section class="page-hero about-hero page-hero-ill">
  <div class="container">
    <div class="ph-illo" aria-hidden="true"><?= illo('team') ?></div>
    <div class="breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / About</div>
    <span class="eyebrow">About <?= e($site) ?></span>
    <h1 class="reveal">Guidance to safe, trusted care — without the guesswork.</h1>
    <p class="reveal">Looking for ketamine or related mental-health care can feel overwhelming. We bring providers together in one clear, honest directory so you can compare options and reach out with confidence.</p>
  </div>
</section>

<section class="section">
  <div class="container about-split">
    <div class="reveal">
      <span class="eyebrow">Our mission</span>
      <h2>Make it easier to find the right care — and harder to be misled.</h2>
      <p>People searching for ketamine-based care are often doing so after other treatments haven't worked. They deserve clear information: who a provider is, what they offer, where they are, and how to contact them — not marketing promises.</p>
      <p>Providers deserve a fair, professional place to describe their practice and connect with people who are actively looking for care. <?= e($site) ?> sits in between: an independent directory with transparent rules.</p>
      <div class="about-actions"><a class="btn" href="<?= url('search.php') ?>">Find a provider</a> <a class="btn btn-light" href="<?= url('join.php') ?>">List your practice</a></div>
    </div>
    <div class="about-stats reveal-stagger">
      <div><b data-count="<?= $n['providers'] ?>"><?= $n['providers'] ?></b><span>Providers listed</span></div>
      <div><b data-count="<?= $n['verified'] ?>"><?= $n['verified'] ?></b><span>With verified licences</span></div>
      <div><b data-count="<?= $n['states'] ?>"><?= $n['states'] ?></b><span>States covered</span></div>
      <div><b data-count="<?= $n['reviews'] ?>"><?= $n['reviews'] ?></b><span>Moderated reviews</span></div>
    </div>
  </div>
</section>

<section class="section section-white">
  <div class="container">
    <div class="section-head center" style="justify-content:center;text-align:center"><div><span class="eyebrow">What we stand for</span><h2>Principles we don't compromise on</h2></div></div>
    <div class="value-grid reveal-stagger">
      <div><i class="fa-solid fa-shield-halved"></i><h3>Verification means something</h3><p>A "Verified" badge appears only after our team reviews a provider's licence details. It is never sold as part of a plan.</p></div>
      <div><i class="fa-solid fa-scale-balanced"></i><h3>Honest information</h3><p>We don't allow listings to promise cures or guaranteed outcomes, and we label what is FDA-approved versus off-label on our condition pages.</p></div>
      <div><i class="fa-regular fa-comments"></i><h3>Reviews you can trust</h3><p>Every review is moderated. We remove spam, abuse and private health details, and we never write reviews on anyone's behalf.</p></div>
      <div><i class="fa-solid fa-user-lock"></i><h3>Your privacy first</h3><p>Enquiries go only to the provider you contact. We don't sell personal information, and you can delete your account at any time.</p></div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head"><div><span class="eyebrow">Trust &amp; transparency</span><h2>How a listing earns a verified badge</h2></div><a class="link-arrow" href="<?= url('faq.php') ?>">Read the FAQ <i class="fa-solid fa-arrow-right"></i></a></div>
    <ol class="timeline reveal-stagger">
      <li><span>1</span><div><h3>Provider applies</h3><p>The practice creates a listing and submits the supervising clinician's licence details from their dashboard.</p></div></li>
      <li><span>2</span><div><h3>We check the licence</h3><p>Our team compares the details against the issuing state board's public look-up.</p></div></li>
      <li><span>3</span><div><h3>Badge goes live</h3><p>Once approved, the badge appears on the profile and in search. If a licence lapses or a concern is reported, we review it again.</p></div></li>
    </ol>
  </div>
</section>

<section class="section section-white">
  <div class="container about-split">
    <div class="reveal">
      <span class="eyebrow">What we are — and aren't</span>
      <h2>A directory, not a clinic.</h2>
      <p><?= e($site) ?> does not provide medical care, diagnose conditions or recommend specific treatments. Listing a provider is not an endorsement. Always talk with a qualified clinician about your situation.</p>
      <p class="muted small">In a crisis, call or text <b>988</b> (US) or dial <b>911</b>.</p>
    </div>
    <div class="isnt reveal">
      <div class="is"><b><i class="fa-solid fa-check"></i> We are</b><ul><li>An independent, searchable directory</li><li>A place to compare services and credentials</li><li>A source of plain-language, sourced information</li></ul></div>
      <div class="not"><b><i class="fa-solid fa-xmark"></i> We are not</b><ul><li>A healthcare provider or pharmacy</li><li>A replacement for your doctor's advice</li><li>Paid to rank providers above verified status</li></ul></div>
    </div>
  </div>
</section>

<?php if ($story && trim(strip_tags($story['content'])) !== ''): ?>
<section class="section"><div class="container narrow-wide"><article class="card prose" style="padding:36px"><?= $story['content'] ?></article></div></section>
<?php endif; ?>

<section class="section-sm"><div class="container">
  <div class="cta"><div class="cta-left"><div class="cta-icon"><?= brand_mark_svg(30) ?></div><div><h2>Ready to find the right care?</h2><p>Search providers near you, compare options and reach out when you're ready.</p></div></div>
    <div class="cta-actions"><a class="btn btn-lg btn-white" href="<?= url('search.php') ?>">Find a provider</a><a class="btn btn-lg btn-ghost" href="<?= url('contact.php') ?>">Contact us</a></div></div>
</div></section>
<?php require 'includes/footer.php'; ?>
