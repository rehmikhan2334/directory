<?php
// Glossary of terms (plain language)
require 'includes/init.php';
$q = get('q');
$terms = $q !== '' ? db_all("SELECT * FROM glossary WHERE term LIKE ? OR definition LIKE ? ORDER BY term", ["%$q%", "%$q%"]) : db_all("SELECT * FROM glossary ORDER BY term");
$letters = [];
foreach ($terms as $t) $letters[strtoupper($t['term'][0])][] = $t;
$pageTitle = 'Glossary';
$metaDesc = 'Plain-language definitions of terms you may see when researching ketamine care.';
$jsonLd = [['@context' => 'https://schema.org', '@type' => 'DefinedTermSet', 'name' => setting('site_name') . ' glossary',
            'hasDefinedTerm' => array_map(fn($t) => ['@type' => 'DefinedTerm', 'name' => $t['term'], 'description' => $t['definition']], $terms)]];
require 'includes/header.php';
?>
<section class="page-hero page-hero-ill">
  <div class="container">
    <div class="ph-illo" aria-hidden="true"><?= illo('faq') ?></div>
    <div class="breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / <a href="<?= url('resources.php') ?>">Resources</a> / Glossary</div>
    <h1 class="reveal">Glossary</h1>
    <p class="reveal">Terms you may come across, explained simply.</p>
    <form class="loc-search" method="get"><div class="input-icon"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search terms" aria-label="Search terms"></div><button class="btn" type="submit">Search</button></form>
  </div>
</section>
<div class="container section narrow-wide">
  <?php if ($letters): ?><div class="az"><?php foreach (array_keys($letters) as $L): ?><a href="#g-<?= $L ?>"><?= $L ?></a><?php endforeach; ?></div><?php endif; ?>
  <?php foreach ($letters as $L => $list): ?>
    <h2 id="g-<?= $L ?>" class="az-h"><?= $L ?></h2>
    <dl class="gloss">
      <?php foreach ($list as $t): ?><div class="reveal" id="<?= e($t['slug']) ?>"><dt><?= e($t['term']) ?></dt><dd><?= e($t['definition']) ?><?php if ($t['source_url']): ?> <a href="<?= e($t['source_url']) ?>" target="_blank" rel="noopener" class="small">Source</a><?php endif; ?></dd></div><?php endforeach; ?>
    </dl>
  <?php endforeach; ?>
  <?php if (!$terms): ?><div class="card empty"><h3>No terms found</h3></div><?php endif; ?>
</div>
<?php require 'includes/footer.php'; ?>
