<?php
// CMS pages (admin > Pages): About, Terms, Privacy, FAQ...
require 'includes/init.php';

// Designed pages replace these CMS slugs
$designed = ['about-us' => 'about.php', 'faq' => 'faq.php', 'how-it-works' => 'how-it-works.php', 'resources' => null];
if (isset($designed[get('slug')]) && $designed[get('slug')]) { header('Location: ' . url($designed[get('slug')]), true, 301); exit; }
$page = db_one("SELECT * FROM pages WHERE slug = ? AND (status = 'published' OR ?)", [get('slug'), is_admin() ? 1 : 0]);
if (!$page) {
    http_response_code(404);
    $pageTitle = 'Page not found';
    require 'includes/header.php';
    echo '<div class="container section"><div class="card empty"><i class="fa-regular fa-file"></i><h3>Page not found</h3><a class="btn" href="' . url('index.php') . '">Go home</a></div></div>';
    require 'includes/footer.php';
    exit;
}

$pageTitle = $page['meta_title'] ?: $page['title'];
$metaDesc = $page['meta_desc'];
require 'includes/header.php';
?>
<section class="page-head">
  <div class="container">
    <div class="breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / <?= e($page['title']) ?></div>
    <h1><?= e($page['title']) ?></h1>
    <p>Last updated <?= date('F d, Y', strtotime($page['updated_at'])) ?></p>
  </div>
</section>
<div class="container section narrow-wide">
  <article class="card prose" style="padding:40px">
    <?php // Admin ka likha hua HTML content (sirf admin/staff edit kar sakte hain) ?>
    <?= $page['content'] ?>
  </article>
</div>
<?php require 'includes/footer.php'; ?>
