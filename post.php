<?php
require 'includes/init.php';

$p = db_one("SELECT p.*, mp.company, mp.slug AS member_slug, mp.logo, mp.tagline FROM posts p
             JOIN users u ON u.id = p.user_id
             LEFT JOIN member_profiles mp ON mp.user_id = p.user_id
             WHERE p.id = ? AND p.status = 'published' AND u.status = 'active'", [(int)get('id')]);

if (!$p) {
    http_response_code(404);
    $pageTitle = 'Not found';
    require 'includes/header.php';
    echo '<div class="container section"><div class="card empty"><i class="fa-regular fa-file"></i><h3>Post not found</h3></div></div>';
    require 'includes/footer.php';
    exit;
}

$more = db_all("SELECT p.*, mp.company FROM posts p LEFT JOIN member_profiles mp ON mp.user_id = p.user_id
                WHERE p.type = ? AND p.id <> ? AND p.status = 'published' ORDER BY p.id DESC LIMIT 3", [$p['type'], (int)$p['id']]);
$types = post_types();
$pageTitle = $p['title'];
$metaDesc = mb_strimwidth(strip_tags((string)$p['content']), 0, 150);
require 'includes/header.php';
?>
<div class="container section narrow-wide">
  <div class="breadcrumb" style="margin-bottom:16px"><a href="<?= url('index.php') ?>">Home</a> / <a href="<?= url('posts.php?type=' . $p['type']) ?>"><?= e($types[$p['type']]) ?></a></div>
  <article class="article">
    <?php if ($p['image']): ?><img class="article-img" src="<?= img_url($p['image']) ?>" alt=""><?php endif; ?>
    <div class="article-body">
      <span class="tag"><?= e($types[$p['type']]) ?></span>
      <h1 style="margin-top:12px"><?= e($p['title']) ?></h1>
      <div class="meta">
        <span><i class="fa-regular fa-calendar"></i> Posted <?= date('M d, Y', strtotime($p['created_at'])) ?></span>
        <?php if ($p['type'] === 'event' && $p['event_date']): ?><span><i class="fa-solid fa-calendar-day"></i> <?= date('l, M d, Y', strtotime($p['event_date'])) ?></span><?php endif; ?>
        <?php if ($p['type'] === 'coupon' && $p['event_date']): ?><span><i class="fa-regular fa-clock"></i> Valid till <?= date('M d, Y', strtotime($p['event_date'])) ?></span><?php endif; ?>
        <?php if ($p['location']): ?><span><i class="fa-solid fa-location-dot"></i> <?= e($p['location']) ?></span><?php endif; ?>
        <?php if ($p['price']): ?><span><i class="fa-solid fa-tag"></i> <?= e($p['price']) ?></span><?php endif; ?>
      </div>
      <div class="content"><?= nl2br(e($p['content'])) ?></div>
      <?php if ($p['type'] === 'coupon'): ?>
        <div class="alert alert-success" style="margin-top:24px">Show this page at <b><?= e($p['company']) ?></b> to redeem: <b><?= e($p['price']) ?></b></div>
      <?php endif; ?>
      <a class="author-box" href="<?= url('profile.php?slug=' . urlencode((string)$p['member_slug'])) ?>" style="color:inherit">
        <img src="<?= img_url($p['logo']) ?>" alt="">
        <div><div class="muted small">Posted by</div><b style="color:var(--ink)"><?= e($p['company']) ?></b><div class="muted small"><?= e($p['tagline']) ?></div></div>
        <span class="btn btn-sm btn-light" style="margin-left:auto">View profile</span>
      </a>
    </div>
  </article>
</div>
<?php if ($more): ?>
<section class="section section-white">
  <div class="container">
    <div class="section-head"><div><h2>More <?= strtolower(e($types[$p['type']])) ?></h2></div></div>
    <div class="grid grid-3"><?php foreach ($more as $p) include 'includes/post_card.php'; ?></div>
  </div>
</section>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
