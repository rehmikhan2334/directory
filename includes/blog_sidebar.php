<?php
// Blog sidebar: search, recent articles, find-a-provider box
$recentPosts = db_all("SELECT p.id, p.title, p.slug, p.image, p.created_at FROM posts p JOIN users u ON u.id = p.user_id
                       WHERE p.type = 'blog' AND p.status = 'published' AND u.status = 'active' ORDER BY p.id DESC LIMIT 5");
?>
<aside>
  <div class="sticky-side">
    <div class="card">
      <form action="<?= url('blog.php') ?>" method="get" class="side-search">
        <input type="search" name="q" value="<?= e(get('q')) ?>" placeholder="Search articles" aria-label="Search articles">
        <button class="btn btn-sm" type="submit" aria-label="Search"><i class="fa-solid fa-magnifying-glass"></i></button>
      </form>
    </div>
    <?php if ($recentPosts): ?>
    <div class="card">
      <h3 class="card-title">Recent articles</h3>
      <?php foreach ($recentPosts as $rp): ?>
        <a class="mini-post" href="<?= url('post.php?slug=' . urlencode($rp['slug'])) ?>">
          <?php if ($rp['image']): ?><img src="<?= img_url($rp['image']) ?>" alt="" loading="lazy"><?php endif; ?>
          <span><b><?= e($rp['title']) ?></b><small class="muted"><?= date('M j, Y', strtotime($rp['created_at'])) ?></small></span>
        </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <div class="card side-cta">
      <h3>Looking for a provider?</h3>
      <p>Search by city, state, ZIP code or condition.</p>
      <form action="<?= url('search.php') ?>" method="get"><input type="text" name="loc" placeholder="City, state or ZIP"><button class="btn btn-block" type="submit">Find a Provider</button></form>
    </div>
  </div>
</aside>
