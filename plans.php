<?php
require 'includes/init.php';
$plans = db_all("SELECT * FROM plans WHERE status = 'active' ORDER BY sort_order, price");
$pageTitle = 'Membership Plans';
require 'includes/header.php';
?>
<section class="page-head">
  <div class="container">
    <h1>Choose Your Membership Plan</h1>
    <p class="muted">Get your business listed and found by new customers.</p>
  </div>
</section>
<div class="container section">
  <div class="grid grid-3 plans">
    <?php foreach ($plans as $p): ?>
      <div class="card plan<?= $p['featured'] ? ' plan-pop' : '' ?>">
        <?php if ($p['featured']): ?><span class="badge-featured">Most Popular</span><?php endif; ?>
        <h2><?= e($p['name']) ?></h2>
        <div class="price"><?= $p['price'] > 0 ? money($p['price']) : 'Free' ?> <small><?= $p['price'] > 0 ? e(plan_cycle_label($p['billing_cycle'])) : '' ?></small></div>
        <p class="muted"><?= e($p['description']) ?></p>
        <ul class="features">
          <li><i class="fa-solid fa-check"></i> <?= (int)$p['max_photos'] ?> photos</li>
          <li><i class="fa-solid fa-check"></i> <?= (int)$p['max_categories'] ?> categories</li>
          <li><i class="fa-solid fa-check"></i> <?= (int)$p['max_posts'] ?> posts (events, jobs, coupons)</li>
          <li><i class="fa-solid <?= $p['show_contact'] ? 'fa-check' : 'fa-xmark' ?>"></i> Phone & website shown</li>
          <li><i class="fa-solid <?= $p['receive_leads'] ? 'fa-check' : 'fa-xmark' ?>"></i> Receive quote requests</li>
          <li><i class="fa-solid <?= $p['featured'] ? 'fa-check' : 'fa-xmark' ?>"></i> Featured in search</li>
        </ul>
        <a class="btn btn-block" href="<?= url('register.php?plan=' . $p['id']) ?>">Join <?= e($p['name']) ?></a>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
