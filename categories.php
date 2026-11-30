<?php
// Provider types (categories) + conditions treated
require 'includes/init.php';
$cats = db_all("SELECT c.*, (SELECT COUNT(*) FROM member_categories mc JOIN users u ON u.id = mc.user_id AND u.status = 'active' WHERE mc.category_id = c.id) AS n FROM categories c WHERE c.parent_id IS NULL ORDER BY c.name");
$treat = db_all("SELECT t.*, (SELECT COUNT(*) FROM member_treatments mt JOIN users u ON u.id = mt.user_id AND u.status = 'active' WHERE mt.treatment_id = t.id) AS n FROM treatments t ORDER BY t.sort_order, t.name");
$pageTitle = 'Provider Types & Conditions Treated';
$metaDesc = 'Browse ketamine clinics, therapists, coaches and retreats, or find providers by the condition they treat.';
require 'includes/header.php';
?>
<section class="page-head">
  <div class="container">
    <div class="breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / Provider types</div>
    <h1>Provider types &amp; conditions</h1>
    <p>Choose the kind of provider you're looking for, or start from a condition.</p>
  </div>
</section>
<div class="container section">
  <div class="section-head"><div><h2>Provider types</h2></div></div>
  <div class="grid grid-3">
    <?php foreach ($cats as $c): ?>
      <a class="cat-photo" href="<?= url('search.php?category=' . $c['id']) ?>">
        <img src="<?= img_url($c['image'] ?? '') ?>" alt="<?= e($c['name']) ?>" loading="lazy">
        <div class="cp-body"><div><h3><?= e($c['name']) ?></h3><span><?= (int)$c['n'] ?> provider<?= (int)$c['n'] === 1 ? '' : 's' ?></span></div><span class="cp-go"><i class="fa-solid fa-arrow-right"></i></span></div>
      </a>
    <?php endforeach; ?>
  </div>
  <div class="section-head" style="margin-top:56px"><div><h2>Conditions treated</h2><p class="muted">Providers list the conditions they treat. Only a clinician can tell whether a treatment is right for you.</p></div></div>
  <div class="city-chips">
    <?php foreach ($treat as $t): ?><a href="<?= url('search.php?treatment=' . urlencode($t['slug'])) ?>"><b><?= e($t['name']) ?></b><span><?= (int)$t['n'] ?></span></a><?php endforeach; ?>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
