<?php
// Resource library: guides (blog), categories, search, glossary, trusted links
require 'includes/init.php';
$cat = get('cat');
$q = get('q');
$where = "p.type = 'blog' AND p.status = 'published' AND u.status = 'active'";
$params = [];
if ($cat !== '') { $where .= " AND p.category = ?"; $params[] = $cat; }
if ($q !== '') { $where .= " AND (p.title LIKE ? OR p.content LIKE ?)"; array_push($params, "%$q%", "%$q%"); }
$posts = db_all("SELECT p.*, NULL AS company FROM posts p JOIN users u ON u.id = p.user_id WHERE $where ORDER BY p.id DESC LIMIT 24", $params);
$cats = db_all("SELECT category, COUNT(*) n FROM posts WHERE type = 'blog' AND status = 'published' AND category <> '' GROUP BY category ORDER BY n DESC");
$treat = db_all("SELECT name, slug, icon, summary FROM treatments ORDER BY sort_order LIMIT 6");
$terms = db_all("SELECT term, slug FROM glossary ORDER BY RAND() LIMIT 8");
$pageTitle = 'Resource Library';
$metaDesc = 'Guides, condition information, a glossary and trusted external resources to help you understand ketamine care.';
require 'includes/header.php';
?>
<section class="page-hero page-hero-ill">
  <div class="container">
    <div class="ph-illo" aria-hidden="true"><?= illo('compare') ?></div>
    <div class="breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / Resources</div>
    <span class="eyebrow">Resource library</span>
    <h1 class="reveal">Understand your options</h1>
    <p class="reveal">Plain-language guides, condition basics, a glossary and links to trusted public-health sources.</p>
    <form class="loc-search" method="get"><div class="input-icon"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search guides" aria-label="Search guides"></div><button class="btn" type="submit">Search</button></form>
  </div>
</section>
<div class="container section">
  <div class="res-quick reveal-stagger">
    <a href="<?= url('treatments.php') ?>"><i class="fa-solid fa-notes-medical"></i><b>Conditions</b><span>What's approved, what's off-label</span></a>
    <a href="<?= url('glossary.php') ?>"><i class="fa-solid fa-spell-check"></i><b>Glossary</b><span>Terms explained simply</span></a>
    <a href="<?= url('faq.php') ?>"><i class="fa-regular fa-circle-question"></i><b>FAQ</b><span>Common questions</span></a>
    <a href="<?= url('page.php?slug=resources') ?>"><i class="fa-solid fa-life-ring"></i><b>Trusted links &amp; crisis help</b><span>988, SAMHSA, NIMH and more</span></a>
  </div>

  <div class="section-head" style="margin-top:48px"><div><h2>Guides &amp; articles</h2></div></div>
  <?php if ($cats): ?><div class="filter-chips"><a class="chip<?= $cat === '' ? ' on' : '' ?>" href="<?= url('resources.php') ?>">All</a><?php foreach ($cats as $c): ?><a class="chip<?= $cat === $c['category'] ? ' on' : '' ?>" href="<?= url('resources.php?cat=' . urlencode($c['category'])) ?>"><?= e($c['category']) ?> <span><?= (int)$c['n'] ?></span></a><?php endforeach; ?></div><?php endif; ?>
  <?php if ($posts): ?><div class="grid grid-3 reveal-stagger" style="margin-top:20px"><?php foreach ($posts as $p) include 'includes/post_card.php'; ?></div>
  <?php else: ?><div class="card empty"><h3>No guides found</h3><a class="btn" href="<?= url('resources.php') ?>">Show all</a></div><?php endif; ?>

  <div class="grid grid-2" style="margin-top:56px;align-items:start">
    <div><div class="section-head"><div><h2>Conditions</h2></div><a class="link-arrow" href="<?= url('treatments.php') ?>">All <i class="fa-solid fa-arrow-right"></i></a></div>
      <div class="mini-list"><?php foreach ($treat as $t): ?><a href="<?= url('treatment.php?slug=' . urlencode($t['slug'])) ?>"><i class="<?= e($t['icon']) ?>"></i><span><b><?= e($t['name']) ?></b><small><?= e($t['summary']) ?></small></span></a><?php endforeach; ?></div></div>
    <div><div class="section-head"><div><h2>Glossary</h2></div><a class="link-arrow" href="<?= url('glossary.php') ?>">All terms <i class="fa-solid fa-arrow-right"></i></a></div>
      <div class="city-chips"><?php foreach ($terms as $g): ?><a href="<?= url('glossary.php') ?>#<?= e($g['slug']) ?>"><b><?= e($g['term']) ?></b></a><?php endforeach; ?></div></div>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
