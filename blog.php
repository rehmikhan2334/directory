<?php
// Blog: guides & articles (admin + provider blog posts)
require 'includes/init.php';

$q = get('q');
$perPage = 9;
$page = max(1, (int)get('page', 1));
$where = "p.type = 'blog' AND p.status = 'published' AND u.status = 'active'";
$params = [];
if ($q !== '') { $where .= " AND (p.title LIKE ? OR p.content LIKE ?)"; $params = ["%$q%", "%$q%"]; }
$total = (int)db_val("SELECT COUNT(*) FROM posts p JOIN users u ON u.id = p.user_id WHERE $where", $params);
$posts = db_all("SELECT p.*, mp.company FROM posts p JOIN users u ON u.id = p.user_id LEFT JOIN member_profiles mp ON mp.user_id = p.user_id
                 WHERE $where ORDER BY p.id DESC LIMIT ? OFFSET ?", array_merge($params, [$perPage, ($page - 1) * $perPage]));
$lead = ($page === 1 && $q === '' && $posts) ? array_shift($posts) : null;
$pages = (int)ceil($total / $perPage);

$pageTitle = 'Blog — Guides & Articles';
$metaDesc = 'Guides to help you understand ketamine care options, prepare for a consultation and choose a provider.';
require 'includes/header.php';
?>
<section class="page-head page-hero-ill">
  <div class="container">
    <div class="ph-illo" aria-hidden="true"><?= illo('search') ?></div>
    <div class="breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / Blog</div>
    <h1>Guides &amp; articles</h1>
    <p>Plain-language guides to help you understand your options and talk to providers with confidence.</p>
  </div>
</section>
<div class="container section">
  <div class="layout-sidebar right">
    <div>
      <?php if ($q !== ''): ?><p class="muted"><?= $total ?> result<?= $total === 1 ? '' : 's' ?> for “<?= e($q) ?>” · <a href="<?= url('blog.php') ?>">Clear</a></p><?php endif; ?>
      <?php if ($lead): ?>
        <a class="blog-lead card" href="<?= url('post.php?slug=' . urlencode($lead['slug'])) ?>">
          <?php if ($lead['image']): ?><img src="<?= img_url($lead['image']) ?>" alt="" loading="lazy"><?php endif; ?>
          <div>
            <span class="tag">Latest</span>
            <h2><?= e($lead['title']) ?></h2>
            <p class="muted"><?= e(mb_strimwidth(strip_tags((string)$lead['content']), 0, 220, '…')) ?></p>
            <span class="small muted"><i class="fa-regular fa-calendar"></i> <?= date('M j, Y', strtotime($lead['created_at'])) ?> · <?= max(1, (int)round(str_word_count(strip_tags((string)$lead['content'])) / 200)) ?> min read</span>
          </div>
        </a>
      <?php endif; ?>
      <?php if ($posts): ?>
        <div class="grid grid-2" style="margin-top:24px"><?php foreach ($posts as $p) include 'includes/post_card.php'; ?></div>
      <?php elseif (!$lead): ?>
        <div class="card empty"><i class="fa-regular fa-newspaper"></i><h3>No articles found</h3></div>
      <?php endif; ?>
      <?php if ($pages > 1): ?>
        <div class="pagination"><?php for ($i = 1; $i <= $pages; $i++): ?><a class="<?= $i === $page ? 'active' : '' ?>" href="?page=<?= $i ?><?= $q !== '' ? '&q=' . urlencode($q) : '' ?>"><?= $i ?></a><?php endfor; ?></div>
      <?php endif; ?>
    </div>
    <?php require 'includes/blog_sidebar.php'; ?>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
