<?php
require 'includes/init.php';
require 'includes/search_query.php';

$filters = [
    'q'           => get('q'),
    'category_id' => (int)get('category'),
    'city_id'     => (int)get('city'),
];
$perPage = max(1, (int)setting('per_page', 10));
$page = max(1, (int)get('page', 1));
[$members, $total] = search_members($filters, $perPage, ($page - 1) * $perPage);

$categories = db_all("SELECT * FROM categories ORDER BY parent_id IS NOT NULL, name");
$cities = db_all("SELECT * FROM cities ORDER BY name");

// SEO title jaise "Dentists in Lahore"
$catName = $filters['category_id'] ? db_val("SELECT name FROM categories WHERE id = ?", [$filters['category_id']]) : '';
$cityName = $filters['city_id'] ? db_val("SELECT name FROM cities WHERE id = ?", [$filters['city_id']]) : '';
$pageTitle = trim(($catName ?: 'Businesses') . ($cityName ? ' in ' . $cityName : ''));

require 'includes/header.php';
?>
<section class="page-head">
  <div class="container">
    <h1><?= e($pageTitle) ?></h1>
    <p class="muted"><?= $total ?> results found</p>
  </div>
</section>

<div class="container layout-sidebar">
  <aside class="card filter-box">
    <form method="get">
      <label>Keyword</label>
      <input type="text" name="q" value="<?= e($filters['q']) ?>" placeholder="Name or service">
      <label>Category</label>
      <select name="category">
        <option value="">All Categories</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= $c['id'] ?>" <?= $filters['category_id'] == $c['id'] ? 'selected' : '' ?>><?= $c['parent_id'] ? '— ' : '' ?><?= e($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <label>Location</label>
      <select name="city">
        <option value="">All Locations</option>
        <?php foreach ($cities as $c): ?>
          <option value="<?= $c['id'] ?>" <?= $filters['city_id'] == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-block" type="submit">Search</button>
    </form>
  </aside>

  <div>
    <?php if (!$members): ?>
      <div class="card empty">Koi result nahi mila. Filters change karke dobara try karein.</div>
    <?php endif; ?>
    <div class="list">
      <?php foreach ($members as $m) include 'includes/member_card.php'; ?>
    </div>
    <?= paginate($total, $perPage, $page) ?>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
