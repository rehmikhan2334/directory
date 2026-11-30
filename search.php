<?php
require 'includes/init.php';
require 'includes/search_query.php';

$filters = [
    'q'           => get('q'),
    'category_id' => (int)get('category'),
    'city_id'     => (int)get('city'),
    'sort'        => get('sort'),
];
$perPage = max(1, (int)setting('per_page', 12));
$page = max(1, (int)get('page', 1));
[$members, $total] = search_members($filters, $perPage, ($page - 1) * $perPage);

$topCats = db_all("SELECT c.*, (SELECT COUNT(DISTINCT mc.user_id) FROM member_categories mc JOIN categories cc ON cc.id = mc.category_id
                    WHERE cc.id = c.id OR cc.parent_id = c.id) AS total FROM categories c WHERE c.parent_id IS NULL ORDER BY c.name");
$allCats = db_all("SELECT * FROM categories ORDER BY COALESCE(parent_id, id), parent_id IS NOT NULL, name");
$cities = db_all("SELECT c.*, (SELECT COUNT(*) FROM member_profiles p WHERE p.city_id = c.id) AS total FROM cities c ORDER BY name");

$cat = $filters['category_id'] ? db_one("SELECT * FROM categories WHERE id = ?", [$filters['category_id']]) : null;
$subCats = $cat ? db_all("SELECT * FROM categories WHERE parent_id = ? ORDER BY name", [$cat['parent_id'] ?: $cat['id']]) : [];
$cityName = $filters['city_id'] ? db_val("SELECT name FROM cities WHERE id = ?", [$filters['city_id']]) : '';
$pageTitle = trim(($cat['name'] ?? 'Businesses') . ($cityName ? ' in ' . $cityName : ''));
if ($filters['q']) $pageTitle = 'Results for "' . $filters['q'] . '"';

function filter_url($remove)
{
    $q = $_GET;
    unset($q[$remove], $q['page']);
    return url('search.php') . ($q ? '?' . http_build_query($q) : '');
}

require 'includes/header.php';
?>
<section class="page-head">
  <div class="container">
    <div class="breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / <a href="<?= url('search.php') ?>">Explore</a><?= $cat ? ' / ' . e($cat['name']) : '' ?></div>
    <h1><?= e($pageTitle) ?></h1>
    <p><?= number_format($total) ?> businesses found<?= $cityName ? ' in ' . e($cityName) : '' ?></p>
    <?php if ($subCats): ?>
      <div class="tabs">
        <?php foreach ($subCats as $sc): ?><a class="<?= $sc['id'] == $filters['category_id'] ? 'active' : '' ?>" href="<?= url('search.php?' . http_build_query(['category' => $sc['id'], 'city' => $filters['city_id'] ?: null])) ?>"><?= e($sc['name']) ?></a><?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<div class="search-bar">
  <div class="container">
    <form method="get">
      <div class="input-icon"><i class="fa-solid fa-magnifying-glass"></i><input type="text" name="q" value="<?= e($filters['q']) ?>" placeholder="Business name or service"></div>
      <div class="input-icon"><i class="fa-solid fa-layer-group"></i>
        <select name="category"><option value="">All Categories</option>
          <?php foreach ($allCats as $c): ?><option value="<?= $c['id'] ?>" <?= $filters['category_id'] == $c['id'] ? 'selected' : '' ?>><?= $c['parent_id'] ? '&nbsp;&nbsp;— ' : '' ?><?= e($c['name']) ?></option><?php endforeach; ?>
        </select></div>
      <div class="input-icon"><i class="fa-solid fa-location-dot"></i>
        <select name="city"><option value="">All Locations</option>
          <?php foreach ($cities as $c): ?><option value="<?= $c['id'] ?>" <?= $filters['city_id'] == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select></div>
      <?php if ($filters['sort']): ?><input type="hidden" name="sort" value="<?= e($filters['sort']) ?>"><?php endif; ?>
      <button class="btn" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
    </form>
  </div>
</div>

<div class="container layout-sidebar">
  <aside>
    <div class="side-box">
      <h4><i class="fa-solid fa-layer-group" style="color:var(--primary)"></i> Categories</h4>
      <ul class="cat-list">
        <li><a class="<?= !$filters['category_id'] ? 'active' : '' ?>" href="<?= filter_url('category') ?>">All Categories</a></li>
        <?php foreach ($topCats as $c): ?>
          <li><a class="<?= ($cat && ($cat['id'] == $c['id'] || $cat['parent_id'] == $c['id'])) ? 'active' : '' ?>" href="<?= url('search.php?' . http_build_query(array_filter(['category' => $c['id'], 'city' => $filters['city_id'], 'q' => $filters['q']]))) ?>">
            <span><i class="<?= e($c['icon']) ?>" style="width:20px"></i> <?= e($c['name']) ?></span><span class="count"><?= (int)$c['total'] ?></span></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div class="side-box">
      <h4><i class="fa-solid fa-location-dot" style="color:var(--primary)"></i> Locations</h4>
      <ul class="cat-list">
        <?php foreach ($cities as $c): ?>
          <li><a class="<?= $filters['city_id'] == $c['id'] ? 'active' : '' ?>" href="<?= url('search.php?' . http_build_query(array_filter(['city' => $c['id'], 'category' => $filters['category_id'], 'q' => $filters['q']]))) ?>">
            <span><?= e($c['name']) ?></span><span class="count"><?= (int)$c['total'] ?></span></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div class="side-box" style="background:linear-gradient(135deg,var(--primary),#7c3aed);color:#fff;border:0">
      <h4 style="color:#fff">Can't find the right pro?</h4>
      <p class="small" style="opacity:.9">Tell us what you need and get free quotes from local businesses.</p>
      <a class="btn btn-light btn-block" href="<?= url('quote.php') ?>">Get Free Quotes</a>
    </div>
    <?= show_ad('sidebar') ?>
  </aside>

  <div>
    <div class="results-head">
      <h2><?= number_format($total) ?> results</h2>
      <form method="get">
        <?php foreach (['q', 'category', 'city'] as $k): if (get($k) !== ''): ?><input type="hidden" name="<?= $k ?>" value="<?= e(get($k)) ?>"><?php endif; endforeach; ?>
        <select name="sort" onchange="this.form.submit()">
          <option value="">Sort: Recommended</option>
          <option value="rating" <?= $filters['sort'] === 'rating' ? 'selected' : '' ?>>Highest Rated</option>
          <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Newest</option>
          <option value="name" <?= $filters['sort'] === 'name' ? 'selected' : '' ?>>Name A-Z</option>
        </select>
      </form>
    </div>
    <?php if ($filters['q'] || $cat || $cityName): ?>
      <div class="active-filters">
        <?php if ($filters['q']): ?><a href="<?= filter_url('q') ?>">"<?= e($filters['q']) ?>" <i class="fa-solid fa-xmark"></i></a><?php endif; ?>
        <?php if ($cat): ?><a href="<?= filter_url('category') ?>"><?= e($cat['name']) ?> <i class="fa-solid fa-xmark"></i></a><?php endif; ?>
        <?php if ($cityName): ?><a href="<?= filter_url('city') ?>"><?= e($cityName) ?> <i class="fa-solid fa-xmark"></i></a><?php endif; ?>
      </div>
    <?php endif; ?>

    <?php if (!$members): ?>
      <div class="card empty"><i class="fa-solid fa-magnifying-glass"></i><h3>No businesses found</h3><p>Try a different keyword, category or location.</p><a class="btn" href="<?= url('search.php') ?>">Clear filters</a></div>
    <?php endif; ?>
    <div class="results-grid">
      <?php foreach ($members as $m) include 'includes/member_card.php'; ?>
    </div>
    <?= paginate($total, $perPage, $page) ?>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
