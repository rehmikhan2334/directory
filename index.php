<?php
require 'includes/init.php';
require 'includes/search_query.php';

$categories = db_all("SELECT c.*, (SELECT COUNT(*) FROM member_categories mc WHERE mc.category_id = c.id) AS total
                      FROM categories c WHERE c.parent_id IS NULL ORDER BY c.name");
$cities = db_all("SELECT * FROM cities ORDER BY name");
$featured = db_all(member_select_sql() . " WHERE u.role='member' AND u.status='active' AND pl.featured = 1 ORDER BY RAND() LIMIT 6");
$latest = db_all(member_select_sql() . " WHERE u.role='member' AND u.status='active' ORDER BY u.id DESC LIMIT 6");
$posts = db_all("SELECT * FROM posts WHERE status='published' ORDER BY id DESC LIMIT 3");

require 'includes/header.php';
?>
<section class="hero">
  <div class="container">
    <h1><?= e(setting('site_tagline')) ?></h1>
    <p>Search thousands of local businesses, professionals and services.</p>
    <form class="search-box" action="<?= url('search.php') ?>" method="get">
      <input type="text" name="q" placeholder="What are you looking for?">
      <select name="category">
        <option value="">All Categories</option>
        <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
      </select>
      <select name="city">
        <option value="">All Locations</option>
        <?php foreach ($cities as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
      </select>
      <button class="btn" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
    </form>
  </div>
</section>

<section class="section container">
  <h2 class="section-title">Browse by Category</h2>
  <div class="grid grid-4">
    <?php foreach ($categories as $c): ?>
      <a class="card cat-card" href="<?= url('search.php?category=' . $c['id']) ?>">
        <i class="<?= e($c['icon']) ?>"></i>
        <h3><?= e($c['name']) ?></h3>
        <span class="muted"><?= (int)$c['total'] ?> listings</span>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<?php if ($featured): ?>
<section class="section container">
  <h2 class="section-title">Featured Members</h2>
  <div class="grid grid-3">
    <?php foreach ($featured as $m) include 'includes/member_card.php'; ?>
  </div>
</section>
<?php endif; ?>

<section class="section container">
  <h2 class="section-title">Newest Members</h2>
  <div class="grid grid-3">
    <?php foreach ($latest as $m) include 'includes/member_card.php'; ?>
  </div>
</section>

<section class="section container">
  <div class="cta">
    <div>
      <h2>Own a business? Get listed today.</h2>
      <p>Join our directory and get found by new customers.</p>
    </div>
    <a class="btn btn-light" href="<?= url('plans.php') ?>">View Plans</a>
  </div>
</section>

<?php if ($posts): ?>
<section class="section container">
  <h2 class="section-title">Latest Posts</h2>
  <div class="grid grid-3">
    <?php foreach ($posts as $p): ?>
      <a class="card post-card" href="<?= url('post.php?id=' . $p['id']) ?>">
        <?php if ($p['image']): ?><img src="<?= img_url($p['image']) ?>" alt=""><?php endif; ?>
        <span class="tag"><?= e(post_types()[$p['type']]) ?></span>
        <h3><?= e($p['title']) ?></h3>
        <p class="muted"><?= e(mb_strimwidth(strip_tags($p['content']), 0, 110, '...')) ?></p>
      </a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>
