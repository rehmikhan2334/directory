<?php
// Browse by location: states + cities with provider counts
require 'includes/init.php';
$states = db_all("SELECT s.code, s.name, s.slug, COUNT(p.user_id) AS n FROM states s
                  LEFT JOIN member_profiles p ON p.state_code = s.code AND EXISTS (SELECT 1 FROM users u WHERE u.id = p.user_id AND u.status = 'active' AND u.role = 'member')
                  GROUP BY s.code, s.name, s.slug ORDER BY s.name");
$cities = db_all("SELECT c.*, COUNT(p.user_id) AS n FROM cities c JOIN member_profiles p ON p.city_id = c.id JOIN users u ON u.id = p.user_id AND u.status = 'active' AND u.role = 'member'
                  GROUP BY c.id ORDER BY n DESC, c.name LIMIT 24");
$withProviders = array_filter($states, fn($s) => $s['n'] > 0);
$pageTitle = 'Find Ketamine Providers by Location';
$metaDesc = 'Browse ketamine clinics, clinicians and therapists by state and city.';
require 'includes/header.php';
?>
<section class="page-head">
  <div class="container">
    <div class="breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / Locations</div>
    <h1>Browse providers by location</h1>
    <p><?= count($withProviders) ?> states · <?= array_sum(array_column($states, 'n')) ?> providers</p>
    <form class="loc-search" action="<?= url('search.php') ?>" method="get">
      <div class="input-icon"><i class="fa-solid fa-location-dot"></i><input type="text" name="loc" placeholder="City, state or ZIP code" autocomplete="off" data-suggest="loc" aria-label="City, state or ZIP"></div>
      <button class="btn" type="submit">Search</button>
    </form>
  </div>
</section>
<div class="container section">
  <?php if ($cities): ?>
  <div class="section-head"><div><h2>Popular cities</h2></div></div>
  <div class="city-chips">
    <?php foreach ($cities as $c): ?><a href="<?= url('search.php?city=' . $c['id']) ?>"><b><?= e($c['name']) ?><?= $c['state_code'] ? ', ' . e($c['state_code']) : '' ?></b><span><?= (int)$c['n'] ?></span></a><?php endforeach; ?>
  </div>
  <?php endif; ?>
  <div class="section-head" style="margin-top:48px"><div><h2>All states</h2></div></div>
  <div class="state-grid">
    <?php foreach ($states as $s): ?>
      <?php if ($s['n'] > 0): ?><a class="state-link" href="<?= pretty_urls_on() ? url('providers/' . $s['slug']) : url('search.php?state=' . $s['code']) ?>"><?= e($s['name']) ?> <span><?= (int)$s['n'] ?></span></a>
      <?php else: ?><span class="state-link off"><?= e($s['name']) ?> <span>0</span></span><?php endif; ?>
    <?php endforeach; ?>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
