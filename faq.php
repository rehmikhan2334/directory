<?php
// FAQ: patients + providers, searchable accordion
require 'includes/init.php';
$site = setting('site_name');
$faqs = [
  'Patients' => [
    ['Is ' . $site . ' a healthcare provider?', 'No. We are an independent directory. We don\'t provide medical care, diagnose conditions or recommend specific treatments. Always speak with a qualified clinician.'],
    ['Does it cost anything to use the directory?', 'No. Searching, reading profiles, saving providers and sending enquiries are free for patients.'],
    ['What does the "Verified" badge mean?', 'Our team has reviewed the provider\'s licence details against the issuing board\'s public records. It is not an endorsement of any treatment or outcome, and it is never sold as part of a plan.'],
    ['Is ketamine FDA-approved?', 'Ketamine is approved as an anesthetic. Esketamine nasal spray (Spravato) is FDA-approved for certain adults with depression and is given in certified settings. Other mental-health uses of ketamine are off-label — see our condition pages for details.'],
    ['How are reviews moderated?', 'Every review is checked before publishing. We remove spam, abuse and private health details. Reviews describe personal experiences; results vary from person to person.'],
    ['Who sees my enquiry?', 'Only the provider you contact (or, for general quote requests, the providers matched to your request). Read our Privacy Policy for details.'],
    ['Can I find providers who offer telehealth or accept insurance?', 'Yes. Use the Telehealth and Insurance filters on the search page. Always confirm coverage directly with the provider and your insurer.'],
    ['I\'m in crisis. What should I do?', 'Please don\'t wait for a provider to reply. In the US, call or text 988 (Suicide & Crisis Lifeline) or dial 911. Outside the US, contact your local emergency number.'],
  ],
  'Providers' => [
    ['How does the verification process work?', 'From your dashboard, submit your supervising clinician\'s name, licence type, number and issuing state. We check it against the state board\'s public look-up and, once approved, the badge appears on your profile and in search.'],
    ['How long does verification take?', 'Most requests are reviewed within a few business days. You\'ll get a notification and an email as soon as there\'s a decision.'],
    ['Is there a contract or long-term commitment?', 'No. Plans are billed monthly or yearly and you can cancel any time. Your plan stays active until the end of the period you\'ve paid for.'],
    ['What forms of payment do you accept?', 'Paid plans are billed securely by card through Stripe. We never see or store your full card number. If online payments are unavailable, we can issue an invoice.'],
    ['Can I edit my profile after it\'s live?', 'Yes. Update your details, photos, services, conditions treated and hours at any time from your provider dashboard. Changes appear immediately.'],
    ['How do patient reviews work?', 'Patients can leave a rating and comment, which our team moderates. You can reply publicly to any review from your dashboard — please never include patient health details.'],
    ['Can I list multiple locations?', 'Each listing represents one practice location so patients see accurate maps and distances. If you have several locations, contact us and we\'ll help set up linked listings.'],
    ['What happens if my licence expires?', 'Please let us know. We may remove the verified badge until updated details are reviewed, and listings with lapsed required licences may be hidden.'],
    ['Can I cancel my subscription anytime?', 'Yes, from Plan & Billing. Cancelling stops renewal; your features remain until the end of the paid period, then your listing moves to the free plan.'],
  ],
];
$pageTitle = 'Frequently Asked Questions';
$metaDesc = 'Answers for patients and providers: verification, reviews, privacy, billing and what ' . $site . ' does.';
$ld = [];
foreach ($faqs as $list) foreach ($list as [$q, $a]) $ld[] = ['@type' => 'Question', 'name' => $q, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $a]];
$jsonLd = [['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $ld]];
require 'includes/header.php';
?>
<section class="page-hero page-hero-ill">
  <div class="container">
    <div class="ph-illo" aria-hidden="true"><?= illo('faq') ?></div>
    <div class="breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / FAQ</div>
    <span class="eyebrow">FAQ</span>
    <h1 class="reveal">Questions, answered</h1>
    <p class="reveal">Everything patients and providers ask us most often.</p>
    <div class="loc-search"><div class="input-icon"><i class="fa-solid fa-magnifying-glass"></i><input type="search" id="faqQ" placeholder="Search questions" aria-label="Search questions"></div></div>
  </div>
</section>
<section class="section">
  <div class="container faq-layout">
    <nav class="faq-nav"><?php foreach (array_keys($faqs) as $g): ?><a href="#faq-<?= strtolower($g) ?>"><i class="fa-solid <?= $g === 'Patients' ? 'fa-user' : 'fa-stethoscope' ?>"></i> For <?= strtolower($g) ?></a><?php endforeach; ?><a href="<?= url('contact.php') ?>"><i class="fa-regular fa-envelope"></i> Still have a question?</a></nav>
    <div>
      <?php foreach ($faqs as $g => $list): ?>
        <h2 id="faq-<?= strtolower($g) ?>" class="faq-h">For <?= strtolower($g) ?></h2>
        <div class="home-faq"><?php foreach ($list as $i => [$q, $a]): ?><details class="faq-item" <?= $i === 0 ? 'open' : '' ?>><summary><?= e($q) ?></summary><p><?= e($a) ?></p></details><?php endforeach; ?></div>
      <?php endforeach; ?>
      <div class="faq-cta reveal"><?= illo('mail') ?><div><h3>Still have a question?</h3><p>Our team usually replies within one business day.</p></div><a class="btn" href="<?= url('contact.php') ?>">Contact us</a></div>
      <p id="faqNone" class="muted" hidden>No matching questions. <a href="<?= url('contact.php') ?>">Ask us directly</a>.</p>
    </div>
  </div>
</section>
<script>
document.getElementById('faqQ').addEventListener('input', function(){ var q = this.value.toLowerCase().trim(), any = false;
  document.querySelectorAll('.faq-item').forEach(function(d){ var hit = !q || d.textContent.toLowerCase().indexOf(q) > -1; d.hidden = !hit; if (hit) any = true; if (q && hit) d.open = true; });
  document.getElementById('faqNone').hidden = any; });
</script>
<?php require 'includes/footer.php'; ?>
