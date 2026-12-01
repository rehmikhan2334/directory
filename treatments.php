<?php
// Conditions & treatment information hub
require 'includes/init.php';
$rows = db_all("SELECT t.*, (SELECT COUNT(*) FROM member_treatments mt JOIN users u ON u.id = mt.user_id AND u.status = 'active' AND u.role = 'member' WHERE mt.treatment_id = t.id) AS n FROM treatments t ORDER BY t.sort_order, t.name");
$pageTitle = 'Conditions & Treatment Information';
$metaDesc = 'Plain-language information about conditions ketamine providers list, what is FDA-approved and what is off-label, and questions to ask.';
require 'includes/header.php';
?>
<section class="page-hero page-hero-ill">
  <div class="container">
    <div class="ph-illo" aria-hidden="true"><?= illo('shield') ?></div>
    <div class="breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / Treatments</div>
    <span class="eyebrow">Learn before you search</span>
    <h1 class="reveal">Conditions &amp; treatment information</h1>
    <p class="reveal">Understand the basics, what's FDA-approved and what's off-label, and the questions worth asking — then find providers who list each condition.</p>
  </div>
</section>
<div class="container section">
  <div class="treat-grid reveal-stagger">
    <?php foreach ($rows as $t): ?>
      <a class="treat-card" href="<?= url('treatment.php?slug=' . urlencode($t['slug'])) ?>">
        <span class="tc-ic"><i class="<?= e($t['icon'] ?: 'fa-solid fa-notes-medical') ?>"></i></span>
        <h3><?= e($t['name']) ?></h3>
        <p><?= e($t['summary']) ?></p>
        <span class="tc-foot"><span><?= (int)$t['n'] ?> provider<?= (int)$t['n'] === 1 ? '' : 's' ?></span><span class="tc-go">Learn more <i class="fa-solid fa-arrow-right"></i></span></span>
      </a>
    <?php endforeach; ?>
  </div>
  <div class="med-disclaimer" style="margin-top:32px"><i class="fa-solid fa-circle-info"></i> Information on these pages is general and is not medical advice. Always talk to a qualified clinician.</div>
</div>
<?php require 'includes/footer.php'; ?>
