<?php
// Search results: filters + list + map (ketamineadvisor style)
require 'includes/init.php';
require 'includes/search_query.php';

$filters = [
    'q'           => get('q'),
    'category_id' => (int)get('category'),
    'city_id'     => (int)get('city'),
    'rating'      => (int)get('rating'),
    'verified'    => get('verified') === '1',
    'sort'        => get('sort'),
];
$perPage = max(1, (int)setting('per_page', 12));
$page = max(1, (int)get('page', 1));
[$members, $total] = search_members($filters, $perPage, ($page - 1) * $perPage);

$allCats = db_all("SELECT * FROM categories ORDER BY COALESCE(parent_id, id), parent_id IS NOT NULL, name");
$topCats = array_filter($allCats, fn($c) => !$c['parent_id']);
$cities = db_all("SELECT * FROM cities ORDER BY name");
$cat = $filters['category_id'] ? db_one("SELECT * FROM categories WHERE id = ?", [$filters['category_id']]) : null;
$cityName = $filters['city_id'] ? db_val("SELECT name FROM cities WHERE id = ?", [$filters['city_id']]) : '';
$pageTitle = trim(($cat['name'] ?? 'Businesses') . ($cityName ? ' in ' . $cityName : ''));
if ($filters['q']) $pageTitle = 'Results for "' . $filters['q'] . '"';

// Featured strip (sirf pehle page par)
$featured = [];
if ($page === 1) {
    [$fRows] = search_members(['category_id' => $filters['category_id'], 'city_id' => $filters['city_id'], 'q' => $filters['q']], 30, 0);
    $featured = array_slice(array_values(array_filter($fRows, fn($r) => $r['featured'])), 0, 3);
}

// Map pins
$pins = [];
foreach ($members as $m) {
    if ($m['lat'] === null || $m['lng'] === null) continue;
    $pins[] = ['lat' => (float)$m['lat'], 'lng' => (float)$m['lng'], 'name' => $m['company'], 'city' => $m['city_name'],
               'url' => url('profile.php?slug=' . urlencode($m['slug'])), 'logo' => html_entity_decode(img_url($m['logo'])),
               'rating' => $m['review_count'] ? number_format((float)$m['avg_rating'], 1) : null, 'id' => (int)$m['id']];
}

require 'includes/header.php';
?>
<section class="page-head">
  <div class="container">
    <div class="breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / <a href="<?= url('search.php') ?>">Explore</a><?= $cat ? ' / ' . e($cat['name']) : '' ?></div>
    <h1><?= e($pageTitle) ?></h1>
    <p>Showing <?= $total ? (($page - 1) * $perPage + 1) . ' - ' . min($total, $page * $perPage) : 0 ?> of <?= number_format($total) ?> results</p>
  </div>
</section>

<?php if ($featured): ?>
<section class="section-sm" style="padding-bottom:0">
  <div class="container">
    <div class="section-head center" style="justify-content:center;text-align:center;margin-bottom:22px"><div><span class="eyebrow">Top professionals</span><h2>Featured <?= e($cat['name'] ?? 'Businesses') ?></h2></div></div>
    <div class="grid grid-3"><?php foreach ($featured as $m) include 'includes/member_card.php'; ?></div>
  </div>
</section>
<?php endif; ?>

<div class="container results-layout">
  <aside class="filters">
    <form method="get" id="filterForm">
      <div class="side-box">
        <div class="results-head" style="margin-bottom:6px"><h4 style="margin:0"><i class="fa-solid fa-sliders" style="color:var(--primary)"></i> Filters</h4><a class="small" href="<?= url('search.php') ?>">Reset all</a></div>
        <label class="flabel">Keyword</label>
        <div class="input-icon"><i class="fa-solid fa-magnifying-glass"></i><input type="text" name="q" value="<?= e($filters['q']) ?>" placeholder="Name or service"></div>
        <label class="flabel">Category</label>
        <div class="radio-list">
          <label><input type="radio" name="category" value="" <?= !$filters['category_id'] ? 'checked' : '' ?> onchange="this.form.submit()"> All Categories</label>
          <?php foreach ($topCats as $c): ?>
            <label><input type="radio" name="category" value="<?= $c['id'] ?>" <?= ($cat && ($cat['id'] == $c['id'] || $cat['parent_id'] == $c['id'])) ? 'checked' : '' ?> onchange="this.form.submit()"> <?= e($c['name']) ?></label>
          <?php endforeach; ?>
        </div>
        <label class="flabel">Location</label>
        <div class="input-icon"><i class="fa-solid fa-location-dot"></i>
          <select name="city" onchange="this.form.submit()"><option value="">All Locations</option><?php foreach ($cities as $c): ?><option value="<?= $c['id'] ?>" <?= $filters['city_id'] == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
        <label class="flabel">Minimum Rating</label>
        <div class="rating-filter">
          <?php foreach ([0 => 'Any', 5 => '5', 4 => '4+', 3 => '3+'] as $r => $l): ?>
            <label class="<?= $filters['rating'] == $r ? 'on' : '' ?>"><input type="radio" name="rating" value="<?= $r ?: '' ?>" <?= $filters['rating'] == $r ? 'checked' : '' ?> onchange="this.form.submit()"><?= $r ? '<i class="fa-solid fa-star"></i> ' : '' ?><?= $l ?></label>
          <?php endforeach; ?>
        </div>
        <label class="check" style="margin-top:16px !important"><span class="switch"><input type="checkbox" name="verified" value="1" <?= $filters['verified'] ? 'checked' : '' ?> onchange="this.form.submit()"><span></span></span> Verified only</label>
        <?php if ($filters['sort']): ?><input type="hidden" name="sort" value="<?= e($filters['sort']) ?>"><?php endif; ?>
        <button class="btn btn-block" type="submit">Search Now</button>
      </div>
    </form>
    <?= show_ad('sidebar') ?>
  </aside>

  <div class="results-main">
    <div class="results-head">
      <div class="view-toggle">
        <button type="button" class="active" data-view="split"><i class="fa-solid fa-table-columns"></i> <span>List + Map</span></button>
        <button type="button" data-view="list"><i class="fa-solid fa-list"></i> <span>List</span></button>
        <button type="button" data-view="map"><i class="fa-solid fa-map"></i> <span>Map</span></button>
      </div>
      <form method="get">
        <?php foreach (['q', 'category', 'city', 'rating', 'verified'] as $k): if (get($k) !== ''): ?><input type="hidden" name="<?= $k ?>" value="<?= e(get($k)) ?>"><?php endif; endforeach; ?>
        <select name="sort" onchange="this.form.submit()">
          <option value="">Sort: Recommended</option>
          <option value="rating" <?= $filters['sort'] === 'rating' ? 'selected' : '' ?>>Highest Rated</option>
          <option value="reviews" <?= $filters['sort'] === 'reviews' ? 'selected' : '' ?>>Most Reviews</option>
          <option value="name" <?= $filters['sort'] === 'name' ? 'selected' : '' ?>>Name A-Z</option>
          <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Newest</option>
        </select>
      </form>
    </div>

    <div class="split-view" id="splitView" data-view="split">
      <div class="result-list">
        <?php if (!$members): ?>
          <div class="card empty"><i class="fa-solid fa-magnifying-glass"></i><h3>No businesses found</h3><p>Try a different keyword, category or location.</p><a class="btn" href="<?= url('search.php') ?>">Clear filters</a></div>
        <?php endif; ?>
        <?php foreach ($members as $m):
            $mcats = db_all("SELECT c.name FROM categories c JOIN member_categories mc ON mc.category_id = c.id WHERE mc.user_id = ? ORDER BY c.parent_id IS NULL, c.name LIMIT 3", [(int)$m['id']]); ?>
          <article class="result-card" data-pin="<?= (int)$m['id'] ?>">
            <a href="<?= url('profile.php?slug=' . urlencode($m['slug'])) ?>" class="rc-logo"><img src="<?= img_url($m['logo']) ?>" alt="<?= e($m['company']) ?>" loading="lazy"></a>
            <div class="rc-body">
              <div class="rc-top">
                <h3><a href="<?= url('profile.php?slug=' . urlencode($m['slug'])) ?>"><?= e($m['company']) ?></a></h3>
                <?php if ($m['featured']): ?><span class="badge badge-featured"><i class="fa-solid fa-crown"></i> Featured</span><?php elseif ($m['verified']): ?><span class="badge" style="background:var(--primary-soft);color:var(--primary)"><i class="fa-solid fa-circle-check"></i> Verified</span><?php endif; ?>
              </div>
              <div class="meta">
                <?php if ($m['city_name']): ?><span><i class="fa-solid fa-location-dot"></i> <?= e($m['city_name']) ?><?= $m['country'] ? ', ' . e($m['country']) : '' ?></span><?php endif; ?>
                <span class="rating"><?php if ($m['review_count']): ?><i class="fa-solid fa-star" style="color:var(--star)"></i> <?= number_format((float)$m['avg_rating'], 1) ?> <span class="muted">(<?= (int)$m['review_count'] ?>)</span><?php else: ?><span class="muted" style="font-weight:400">No rating</span><?php endif; ?></span>
              </div>
              <div class="tags"><?php foreach ($mcats as $mc): ?><span class="tag"><?= e($mc['name']) ?></span><?php endforeach; ?></div>
              <p class="rc-about"><?= e(mb_strimwidth($m['tagline'] ?: strip_tags((string)$m['about']), 0, 140, '...')) ?></p>
              <a class="btn btn-sm" href="<?= url('profile.php?slug=' . urlencode($m['slug'])) ?>">View Profile <i class="fa-solid fa-arrow-right"></i></a>
            </div>
          </article>
        <?php endforeach; ?>
        <?= paginate($total, $perPage, $page) ?>
      </div>
      <div class="result-map"><div id="resultsMap"></div></div>
    </div>
  </div>
</div>

<?php $gkey = setting('google_maps_key'); ?>
<?php if (!$gkey): ?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<?php endif; ?>
<script>
var PINS = <?= json_encode($pins, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
var DEF = [<?= (float)setting('map_default_lat', '31.5204') ?>, <?= (float)setting('map_default_lng', '74.3587') ?>];
function pinHtml(p){ var d=document.createElement('div'); d.innerHTML='<div class="map-pop"><img src="" alt=""><div><b></b><span></span><a>View profile &rarr;</a></div></div>';
  d.querySelector('img').src=p.logo; d.querySelector('b').textContent=p.name; d.querySelector('span').textContent=(p.city||'')+(p.rating?' · ★ '+p.rating:''); d.querySelector('a').href=p.url; return d.innerHTML; }
var markers = {};
function initLeaflet(){
  var map = L.map('resultsMap', {scrollWheelZoom: false}).setView(DEF, 11);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {attribution: '&copy; OpenStreetMap'}).addTo(map);
  var b = [];
  PINS.forEach(function(p){ var m = L.marker([p.lat, p.lng]).addTo(map).bindPopup(pinHtml(p)); markers[p.id] = {open: function(){ m.openPopup(); }}; b.push([p.lat, p.lng]); });
  if (b.length) map.fitBounds(b, {padding: [40, 40], maxZoom: 14});
  window._resize = function(){ map.invalidateSize(); };
}
function initGoogle(){
  var map = new google.maps.Map(document.getElementById('resultsMap'), {center: {lat: DEF[0], lng: DEF[1]}, zoom: 11, mapTypeControl: false, streetViewControl: false});
  var bounds = new google.maps.LatLngBounds(), info = new google.maps.InfoWindow();
  PINS.forEach(function(p){ var m = new google.maps.Marker({position: {lat: p.lat, lng: p.lng}, map: map, title: p.name});
    var open = function(){ info.setContent(pinHtml(p)); info.open(map, m); }; m.addListener('click', open); markers[p.id] = {open: open}; bounds.extend(m.getPosition()); });
  if (PINS.length) { map.fitBounds(bounds); if (PINS.length === 1) map.setZoom(14); }
  window._resize = function(){ google.maps.event.trigger(map, 'resize'); };
}
document.querySelectorAll('.result-card').forEach(function(c){ c.addEventListener('mouseenter', function(){ var m = markers[c.dataset.pin]; if (m && window.innerWidth > 1200) m.open(); }); });
document.querySelectorAll('.view-toggle button').forEach(function(b){ b.addEventListener('click', function(){
  document.querySelectorAll('.view-toggle button').forEach(function(x){ x.classList.remove('active'); }); b.classList.add('active');
  document.getElementById('splitView').dataset.view = b.dataset.view; setTimeout(function(){ window._resize && window._resize(); }, 50); }); });
<?php if ($gkey): ?>
</script>
<script src="https://maps.googleapis.com/maps/api/js?key=<?= e($gkey) ?>&callback=initGoogle" async defer></script>
<?php else: ?>
if (window.L) initLeaflet();
</script>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
