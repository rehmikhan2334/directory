<?php
require 'includes/init.php';
$plans = db_all("SELECT * FROM plans WHERE status = 'active' ORDER BY sort_order, price");
$pageTitle = 'Pricing & Membership Plans';
require 'includes/header.php';
?>
<section class="page-head center" style="--hero-photo-c:url('<?= stock_img(4266944, 1920) ?>')">
  <div class="container">
    <span class="eyebrow">Pricing</span>
    <h1>Simple plans to grow your practice</h1>
    <p>Start free, upgrade anytime. No hidden fees.</p>
  </div>
</section>

<div class="container section">
  <?php require 'includes/plan_cards.php'; ?>

  <div class="narrow-wide faq" style="margin-top:72px">
    <div class="section-head center" style="justify-content:center"><div><span class="eyebrow">FAQ</span><h2>Frequently asked questions</h2></div></div>
    <details open><summary>Can I change my plan later?</summary><p>Yes. You can upgrade or downgrade anytime from your dashboard under Plan & Billing.</p></details>
    <details><summary>How do I pay?</summary><p>Paid plans are billed securely by card through Stripe, monthly or yearly. You can cancel anytime; your plan stays active until the end of the paid period.</p></details>
    <details><summary>How long does it take for my listing to go live?</summary><p>Usually instantly. Some listings may be reviewed by our team before being published.</p></details>
    <details><summary>What are patient enquiries?</summary><p>When someone sends an enquiry for care in your category and city, eligible providers receive it directly in their dashboard.</p></details>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
