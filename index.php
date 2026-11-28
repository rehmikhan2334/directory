<?php
require 'includes/init.php';
require 'includes/search_query.php';

$categories = db_all("SELECT c.*, (SELECT COUNT(DISTINCT mc.user_id) FROM member_categories mc JOIN categories cc ON cc.id = mc.category_id
                        WHERE cc.id = c.id OR cc.parent_id = c.id) AS total
                      FROM categories c WHERE c.parent_id IS NULL ORDER BY total DESC, c.name LIMIT 10");
$cities = db_all("SELECT c.*, (SELECT COUNT(*) FROM member_profiles p JOIN users u ON u.id = p.user_id WHERE p.city_id = c.id AND u.status='active') AS total
                  FROM cities c ORDER BY total DESC, c.name LIMIT 5");
$allCities = db_all("SELECT * FROM cities ORDER BY name");
$active = "u.role='member' AND u.status='active'";
$featured = db_all(member_select_sql() . " WHERE $active AND pl.featured = 1 ORDER BY RAND() LIMIT 6");
$latest = db_all(member_select_sql() . " WHERE $active ORDER BY u.id DESC LIMIT 4");
$events = db_all("SELECT p.*, mp.company FROM posts p JOIN users u ON u.id = p.user_id LEFT JOIN member_profiles mp ON mp.user_id = p.user_id
                  WHERE p.type = 'event' AND p.status = 'published' AND u.status = 'active' ORDER BY p.event_date LIMIT 3");
$deals = db_all("SELECT p.*, mp.company FROM posts p JOIN users u ON u.id = p.user_id LEFT JOIN member_profiles mp ON mp.user_id = p.user_id
                 WHERE p.type = 'coupon' AND p.status = 'published' AND u.status = 'active' ORDER BY p.id DESC LIMIT 4");
$articles = db_all("SELECT p.*, mp.company FROM posts p JOIN users u ON u.id = p.user_id LEFT JOIN member_profiles mp ON mp.user_id = p.user_id
                    WHERE p.type = 'blog' AND p.status = 'published' AND u.status = 'active' ORDER BY p.id DESC LIMIT 3");
$testimonials = db_all("SELECT r.*, mp.company, mp.slug FROM reviews r JOIN member_profiles mp ON mp.user_id = r.member_id
                        WHERE r.status = 'approved' AND r.rating = 5 AND CHAR_LENGTH(r.comment) > 25 ORDER BY r.id DESC LIMIT 3");
$stats = [
    'listings' => (int)db_val("SELECT COUNT(*) FROM users WHERE role='member' AND status='active'"),
    'cats'     => (int)db_val("SELECT COUNT(*) FROM categories"),
    'reviews'  => (int)db_val("SELECT COUNT(*) FROM reviews WHERE status='approved'"),
    'cities'   => (int)db_val("SELECT COUNT(*) FROM cities"),
];
$popular = db_all("SELECT * FROM categories WHERE parent_id IS NOT NULL ORDER BY id LIMIT 5");

require 'includes/header.php';
?>
<section class="hero">
  <div class="hero-bg" style="background-image:url('https://picsum.photos/seed/city-skyline/1920/1080')"></div>
  <div class="container">
    <div class="hero-badge"><i class="fa-solid fa-bolt"></i> <?= number_format($stats['listings']) ?>+ verified businesses listed</div>
    <h1>Find the <span>best local businesses</span> you can trust</h1>
    <p class="hero-sub"><?= e(setting('site_tagline')) ?>. Compare reviews, explore services and connect with top-rated professionals in seconds.</p>
    <form class="search-box" action="<?= url('search.php') ?>" method="get">
      <div class="search-field"><i class="fa-solid fa-magnifying-glass"></i><input type="text" name="q" placeholder="What are you looking for?"></div>
      <div class="search-field"><i class="fa-solid fa-layer-group"></i>
        <select name="category"><option value="">All Categories</option>
          <?php foreach (db_all("SELECT * FROM categories WHERE parent_id IS NULL ORDER BY name") as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
        </select></div>
      <div class="search-field"><i class="fa-solid fa-location-dot"></i>
        <select name="city"><option value="">All Locations</option>
          <?php foreach ($allCities as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
        </select></div>
      <button class="btn btn-lg" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
    </form>
    <div class="popular">
      <span>Popular:</span>
      <?php foreach ($popular as $c): ?><a href="<?= url('search.php?category=' . $c['id']) ?>"><?= e($c['name']) ?></a><?php endforeach; ?>
    </div>
    <div class="hero-stats">
      <div><b><?= number_format($stats['listings']) ?>+</b><span>Businesses</span></div>
      <div><b><?= number_format($stats['cats']) ?></b><span>Categories</span></div>
      <div><b><?= number_format($stats['reviews']) ?>+</b><span>Verified Reviews</span></div>
      <div><b><?= number_format($stats['cities']) ?></b><span>Cities</span></div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head">
      <div><span class="eyebrow">Categories</span><h2>Explore by category</h2><p>Browse the most popular business categories</p></div>
      <a class="link-arrow" href="<?= url('search.php') ?>">View all <i class="fa-solid fa-arrow-right"></i></a>
    </div>
    <div class="grid grid-5 grid-cats">
      <?php foreach ($categories as $c): ?>
        <a class="cat-card" href="<?= url('search.php?category=' . $c['id']) ?>">
          <div class="cat-icon"><i class="<?= e($c['icon']) ?>"></i></div>
          <div><h3><?= e($c['name']) ?></h3><span><?= (int)$c['total'] ?> listings</span></div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if ($featured): ?>
<section class="section section-white">
  <div class="container">
    <div class="section-head">
      <div><span class="eyebrow">Featured</span><h2>Top-rated businesses</h2><p>Hand-picked premium members near you</p></div>
      <a class="link-arrow" href="<?= url('search.php') ?>">See all listings <i class="fa-solid fa-arrow-right"></i></a>
    </div>
    <div class="grid grid-3">
      <?php foreach ($featured as $m) include 'includes/member_card.php'; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section">
  <div class="container">
    <div class="section-head center" style="justify-content:center">
      <div><span class="eyebrow">How it works</span><h2>Find the right pro in 3 easy steps</h2></div>
    </div>
    <div class="grid grid-3 steps">
      <div class="step"><div class="step-icon"><i class="fa-solid fa-magnifying-glass"></i></div><h3>Search</h3><p class="muted">Search by service, category or city to find businesses near you.</p></div>
      <div class="step"><div class="step-icon"><i class="fa-solid fa-star-half-stroke"></i></div><h3>Compare</h3><p class="muted">Check photos, services and genuine customer reviews side by side.</p></div>
      <div class="step"><div class="step-icon"><i class="fa-solid fa-handshake"></i></div><h3>Connect</h3><p class="muted">Call, message or request free quotes directly from the business.</p></div>
    </div>
  </div>
</section>

<section class="section section-white">
  <div class="container">
    <div class="section-head">
      <div><span class="eyebrow">Locations</span><h2>Popular cities</h2><p>Discover businesses in top cities</p></div>
    </div>
    <div class="grid grid-cities">
      <?php foreach ($cities as $c): ?>
        <a class="city-tile" href="<?= url('search.php?city=' . $c['id']) ?>">
          <img src="https://picsum.photos/seed/city-<?= e($c['slug']) ?>/800/600" alt="<?= e($c['name']) ?>" loading="lazy">
          <div><h3><?= e($c['name']) ?></h3><span><?= (int)$c['total'] ?> businesses · <?= e($c['country']) ?></span></div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if ($events): ?>
<section class="section">
  <div class="container">
    <div class="section-head">
      <div><span class="eyebrow">Events</span><h2>Upcoming events</h2><p>Workshops, classes and meetups from local businesses</p></div>
      <a class="link-arrow" href="<?= url('posts.php?type=event') ?>">All events <i class="fa-solid fa-arrow-right"></i></a>
    </div>
    <div class="grid grid-3">
      <?php foreach ($events as $p) include 'includes/post_card.php'; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($deals): ?>
<section class="section section-white">
  <div class="container">
    <div class="section-head">
      <div><span class="eyebrow">Deals</span><h2>Hot deals & coupons</h2><p>Save money at your favourite local spots</p></div>
      <a class="link-arrow" href="<?= url('posts.php?type=coupon') ?>">All deals <i class="fa-solid fa-arrow-right"></i></a>
    </div>
    <div class="grid grid-4">
      <?php foreach ($deals as $p) include 'includes/post_card.php'; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($testimonials): ?>
<section class="section">
  <div class="container">
    <div class="section-head center" style="justify-content:center">
      <div><span class="eyebrow">Reviews</span><h2>What customers are saying</h2></div>
    </div>
    <div class="grid grid-3">
      <?php foreach ($testimonials as $r): ?>
        <div class="quote-card">
          <?= stars($r['rating']) ?>
          <p>"<?= e($r['comment']) ?>"</p>
          <div class="quote-who">
            <div class="avatar"><?= e(mb_substr($r['name'], 0, 1)) ?></div>
            <div><b style="color:var(--ink)"><?= e($r['name']) ?></b><br><span class="muted small">on <a href="<?= url('profile.php?slug=' . urlencode($r['slug'])) ?>"><?= e($r['company']) ?></a></span></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section-sm">
  <div class="container">
    <div class="cta">
      <div>
        <h2>Grow your business with <?= e(setting('site_name')) ?></h2>
        <p>Get discovered by thousands of customers every month. Create your listing in minutes and start receiving leads today.</p>
      </div>
      <div class="cta-actions">
        <a class="btn btn-lg btn-white" href="<?= url('plans.php') ?>">List Your Business</a>
        <a class="btn btn-lg btn-ghost" href="<?= url('plans.php') ?>">View Pricing</a>
      </div>
    </div>
  </div>
</section>

<?php if ($latest): ?>
<section class="section">
  <div class="container">
    <div class="section-head">
      <div><span class="eyebrow">New</span><h2>Recently added</h2><p>The newest businesses to join our directory</p></div>
    </div>
    <div class="grid grid-4">
      <?php foreach ($latest as $m) include 'includes/member_card.php'; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($articles): ?>
<section class="section section-white">
  <div class="container">
    <div class="section-head">
      <div><span class="eyebrow">Blog</span><h2>Latest articles & tips</h2><p>Expert advice from our member businesses</p></div>
      <a class="link-arrow" href="<?= url('posts.php?type=blog') ?>">Read the blog <i class="fa-solid fa-arrow-right"></i></a>
    </div>
    <div class="grid grid-3">
      <?php foreach ($articles as $p) include 'includes/post_card.php'; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>
