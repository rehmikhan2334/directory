<?php
// Single condition / treatment info page + providers who list it
require 'includes/init.php';
require_once 'includes/search_query.php';
$t = db_one("SELECT * FROM treatments WHERE slug = ?", [get('slug')]);
if (!$t) { http_response_code(404); $pageTitle = 'Not found'; require 'includes/header.php'; echo '<div class="container section"><div class="card empty"><h3>Page not found</h3><a class="btn" href="' . url('treatments.php') . '">All treatments</a></div></div>'; require 'includes/footer.php'; exit; }
[$providers, $total] = search_members(['treatment' => $t['slug']], 6, 0);
$others = db_all("SELECT name, slug, icon FROM treatments WHERE id <> ? ORDER BY sort_order LIMIT 6", [(int)$t['id']]);
$articles = db_all("SELECT p.*, NULL AS company FROM posts p WHERE p.type = 'blog' AND p.status = 'published' ORDER BY p.id DESC LIMIT 3");
$pageTitle = $t['name'] . ' — Treatment Information & Providers';
$metaDesc = $t['summary'] ?: 'Information about ' . $t['name'] . ' and providers who list it.';
$canonical = site_base_url() . url('treatment.php?slug=' . urlencode($t['slug']));
$jsonLd = [['@context' => 'https://schema.org', '@type' => 'MedicalWebPage', 'name' => $t['name'], 'description' => $metaDesc, 'url' => $canonical,
            'about' => ['@type' => 'MedicalCondition', 'name' => $t['name']], 'lastReviewed' => date('Y-m-d')]];
require 'includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <div class="breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / <a href="<?= url('treatments.php') ?>">Treatments</a> / <?= e($t['name']) ?></div>
    <div class="ph-flex">
      <span class="tc-ic lg"><i class="<?= e($t['icon'] ?: 'fa-solid fa-notes-medical') ?>"></i></span>
      <div><h1 class="reveal"><?= e($t['name']) ?></h1><p class="reveal"><?= e($t['summary']) ?></p></div>
    </div>
    <div class="ph-actions reveal"><a class="btn" href="<?= url('search.php?treatment=' . urlencode($t['slug'])) ?>">Find providers (<?= $total ?>)</a> <a class="btn btn-ghost" href="#learn">Read the basics</a></div>
  </div>
</section>
<div class="container section">
  <div class="layout-sidebar right">
    <article class="card prose" id="learn" style="padding:36px">
      <?= $t['content'] ?: '<p>Information coming soon.</p>' ?>
      <h2>Learn more from trusted sources</h2>
      <ul>
        <li><a href="https://clinicaltrials.gov/search?cond=<?= rawurlencode($t['name']) ?>&amp;intr=ketamine" target="_blank" rel="noopener">ClinicalTrials.gov — studies on <?= e($t['name']) ?> and ketamine</a></li>
        <li><a href="https://www.nimh.nih.gov/health" target="_blank" rel="noopener">National Institute of Mental Health — health topics</a></li>
        <li><a href="https://988lifeline.org/" target="_blank" rel="noopener">988 Suicide &amp; Crisis Lifeline</a></li>
      </ul>
      <p class="small muted">Page last reviewed for clarity <?= date('F Y') ?>. Content is editable by the site team in Admin › Treatments.</p>
    </article>
    <aside><div class="sticky-side">
      <div class="card side-cta"><h3>Providers for <?= e($t['name']) ?></h3><p><?= $total ?> listed in the directory.</p>
        <form action="<?= url('search.php') ?>" method="get"><input type="hidden" name="treatment" value="<?= e($t['slug']) ?>"><input type="text" name="loc" placeholder="City, state or ZIP" data-suggest="loc" autocomplete="off"><button class="btn btn-block" type="submit">Search</button></form></div>
      <div class="card"><h3 class="card-title">Other conditions</h3><div class="tags"><?php foreach ($others as $o): ?><a class="tag" href="<?= url('treatment.php?slug=' . urlencode($o['slug'])) ?>"><?= e($o['name']) ?></a><?php endforeach; ?></div></div>
    </div></aside>
  </div>
  <?php if ($providers): ?>
  <div class="section-head" style="margin-top:56px"><div><h2>Providers who list <?= e($t['name']) ?></h2><p>Listing a condition is the provider's own statement, not an endorsement.</p></div><a class="link-arrow" href="<?= url('search.php?treatment=' . urlencode($t['slug'])) ?>">See all <?= $total ?> <i class="fa-solid fa-arrow-right"></i></a></div>
  <div class="grid grid-3 reveal-stagger"><?php foreach ($providers as $m) include 'includes/member_card.php'; ?></div>
  <?php endif; ?>
  <?php if ($articles): ?>
  <div class="section-head" style="margin-top:56px"><div><h2>Related guides</h2></div><a class="link-arrow" href="<?= url('resources.php') ?>">Resource library <i class="fa-solid fa-arrow-right"></i></a></div>
  <div class="grid grid-3 reveal-stagger"><?php foreach ($articles as $p) include 'includes/post_card.php'; ?></div>
  <?php endif; ?>
</div>
<?php require 'includes/footer.php'; ?>
