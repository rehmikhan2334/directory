<?php
require 'includes/init.php';
$plans = db_all("SELECT * FROM plans WHERE status = 'active' ORDER BY sort_order, price");
$pageTitle = 'Pricing & Membership Plans';
require 'includes/header.php';
?>
<section class="page-head center">
  <div class="container">
    <span class="eyebrow" style="color:#c7d2fe">Pricing</span>
    <h1>Simple pricing to grow your business</h1>
    <p>Start free, upgrade anytime. No hidden fees.</p>
  </div>
</section>

<div class="container section">
  <div class="grid grid-<?= min(3, max(1, count($plans))) ?> plans">
    <?php foreach ($plans as $p): ?>
      <div class="card plan<?= $p['featured'] ? ' plan-pop' : '' ?>">
        <?php if ($p['featured']): ?><span class="plan-ribbon"><i class="fa-solid fa-crown"></i> Most Popular</span><?php endif; ?>
        <h3><?= e($p['name']) ?></h3>
        <p class="muted" style="margin:0"><?= e($p['description']) ?></p>
        <div class="price"><?= $p['price'] > 0 ? money($p['price']) : 'Free' ?> <small><?= $p['price'] > 0 ? e(plan_cycle_label($p['billing_cycle'])) : 'forever' ?></small></div>
        <a class="btn btn-block <?= $p['featured'] ? '' : 'btn-light' ?>" href="<?= url('register.php?plan=' . $p['id']) ?>">Get started with <?= e($p['name']) ?></a>
        <ul class="features">
          <li><i class="fa-solid fa-check"></i> Business listing page</li>
          <li><i class="fa-solid fa-check"></i> <?= (int)$p['max_photos'] ?> gallery photos</li>
          <li><i class="fa-solid fa-check"></i> <?= (int)$p['max_categories'] ?> categor<?= $p['max_categories'] == 1 ? 'y' : 'ies' ?></li>
          <li><i class="fa-solid fa-check"></i> <?= (int)$p['max_posts'] ?> posts (events, jobs, deals)</li>
          <li class="<?= $p['show_contact'] ? '' : 'off' ?>"><i class="fa-solid <?= $p['show_contact'] ? 'fa-check' : 'fa-xmark' ?>"></i> Phone & website displayed</li>
          <li class="<?= $p['receive_leads'] ? '' : 'off' ?>"><i class="fa-solid <?= $p['receive_leads'] ? 'fa-check' : 'fa-xmark' ?>"></i> Receive quote requests</li>
          <li class="<?= $p['search_priority'] > 0 ? '' : 'off' ?>"><i class="fa-solid <?= $p['search_priority'] > 0 ? 'fa-check' : 'fa-xmark' ?>"></i> Verified badge & priority ranking</li>
          <li class="<?= $p['featured'] ? '' : 'off' ?>"><i class="fa-solid <?= $p['featured'] ? 'fa-check' : 'fa-xmark' ?>"></i> Featured on homepage</li>
        </ul>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="narrow-wide faq" style="margin-top:72px">
    <div class="section-head center" style="justify-content:center"><div><span class="eyebrow">FAQ</span><h2>Frequently asked questions</h2></div></div>
    <details open><summary>Can I change my plan later?</summary><p>Yes. You can upgrade or downgrade anytime from your dashboard under Plan & Billing.</p></details>
    <details><summary>How do I pay?</summary><p>After choosing a paid plan an invoice is created. Pay via bank transfer, JazzCash, Easypaisa or card and your plan is activated as soon as payment is confirmed.</p></details>
    <details><summary>How long does it take for my listing to go live?</summary><p>Usually instantly. Some listings may be reviewed by our team before being published.</p></details>
    <details><summary>What are quote requests?</summary><p>When customers request quotes for a service in your category and city, eligible members receive the request directly in their dashboard.</p></details>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
