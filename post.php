<?php
require 'includes/init.php';

$p = db_one("SELECT p.*, mp.company, mp.slug AS member_slug, mp.logo FROM posts p
             JOIN users u ON u.id = p.user_id
             LEFT JOIN member_profiles mp ON mp.user_id = p.user_id
             WHERE p.id = ? AND p.status = 'published' AND u.status = 'active'", [(int)get('id')]);

if (!$p) {
    http_response_code(404);
    $pageTitle = 'Not found';
    require 'includes/header.php';
    echo '<div class="container section"><div class="card empty">Post nahi mili.</div></div>';
    require 'includes/footer.php';
    exit;
}

$pageTitle = $p['title'];
$metaDesc = mb_strimwidth(strip_tags((string)$p['content']), 0, 150);
require 'includes/header.php';
?>
<div class="container section narrow-wide">
  <article class="card">
    <span class="tag"><?= e(post_types()[$p['type']]) ?></span>
    <h1><?= e($p['title']) ?></h1>
    <p class="muted small">Posted <?= date('M d, Y', strtotime($p['created_at'])) ?> by
      <a href="<?= url('profile.php?slug=' . urlencode($p['member_slug'])) ?>"><?= e($p['company']) ?></a></p>
    <?php if ($p['image']): ?><img class="post-image" src="<?= img_url($p['image']) ?>" alt=""><?php endif; ?>
    <div class="meta">
      <?php if ($p['event_date']): ?><span><i class="fa-regular fa-calendar"></i> <?= date('l, M d, Y', strtotime($p['event_date'])) ?></span><?php endif; ?>
      <?php if ($p['location']): ?><span><i class="fa-solid fa-location-dot"></i> <?= e($p['location']) ?></span><?php endif; ?>
      <?php if ($p['price']): ?><span><i class="fa-solid fa-tag"></i> <?= e($p['price']) ?></span><?php endif; ?>
    </div>
    <div class="content"><?= nl2br(e($p['content'])) ?></div>
  </article>
</div>
<?php require 'includes/footer.php'; ?>
