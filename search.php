<?php
// Search results: filters + list + map (ketamineadvisor style)
require 'includes/init.php';
require 'includes/search_query.php';

if (get('state_slug') !== '' && ($sc = db_val("SELECT code FROM states WHERE slug = ?", [get('state_slug')]))) $_GET['state'] = $sc;
$loc = get('loc');
$parsed = parse_location($loc);
$lat = get('lat') !== '' ? max(-90, min(90, (float)get('lat'))) : null;
$lng = get('lng') !== '' ? max(-180, min(180, (float)get('lng'))) : null;
$radius = in_array((int)get('radius'), [10, 25, 50, 100, 250], true) ? (int)get('radius') : 0;
$filters = [
    'q'           => get('q'),
    'category_id' => (int)get('category'),
    'city_id'     => (int)get('city') ?: (($parsed['type'] ?? '') === 'city' ? $parsed['id'] : 0),
    'state'       => preg_match('/^[A-Z]{2}$/', strtoupper(get('state'))) ? strtoupper(get('state')) : (($parsed['type'] ?? '') === 'state' ? $parsed['code'] : ''),
    'zip'         => ($parsed['type'] ?? '') === 'zip' ? $parsed['zip'] : '',
    'loc_text'    => ($parsed['type'] ?? '') === 'text' ? $parsed['text'] : '',
    'treatment'   => get('treatment'),
    'telehealth'  => get('telehealth') === '1',
    'insurance'   => get('insurance') === '1',
    'accepting'   => get('accepting') === '1',
    'rating'      => (int)get('rating'),
    'verified'    => get('verified') === '1',
    'lat'         => $lat,
    'lng'         => $lng,
    'radius'      => $lat !== null ? $radius : 0,
    'sort'        => get('sort') ?: ($lat !== null ? 'distance' : ''),
];
$perPage = max(1, (int)setting('per_page', 12));
$page = max(1, (int)get('page', 1));
[$members, $total] = search_members($filters, $perPage, ($page - 1) * $perPage);

$allCats = db_all("SELECT * FROM categories ORDER BY COALESCE(parent_id, id), parent_id IS NOT NULL, name");
$topCats = array_filter($allCats, fn($c) => !$c['parent_id']);
$treatments = db_all("SELECT t.*, (SELECT COUNT(*) FROM member_treatments mt JOIN users u ON u.id = mt.user_id WHERE mt.treatment_id = t.id AND u.status = 'active') AS n FROM treatments t ORDER BY sort_order, name");
$states = db_all("SELECT s.code, s.name, COUNT(p.user_id) AS n FROM states s JOIN member_profiles p ON p.state_code = s.code JOIN users u ON u.id = p.user_id AND u.status = 'active' AND u.role = 'member' GROUP BY s.code, s.name ORDER BY s.name");
$cat = $filters['category_id'] ? db_one("SELECT * FROM categories WHERE id = ?", [$filters['category_id']]) : null;
$treat = $filters['treatment'] !== '' ? db_one("SELECT * FROM treatments WHERE slug = ?", [$filters['treatment']]) : null;
$cityRow = $filters['city_id'] ? db_one("SELECT * FROM cities WHERE id = ?", [$filters['city_id']]) : null;
$stateName = $filters['state'] ? db_val("SELECT name FROM states WHERE code = ?", [$filters['state']]) : '';
$where = $cityRow ? $cityRow['name'] . ($cityRow['state_code'] ? ', ' . $cityRow['state_code'] : '') : ($stateName ?: ($filters['zip'] ? 'ZIP ' . $filters['zip'] : ($filters['loc_text'] ?: '')));
$what = $treat ? 'Providers for ' . $treat['name'] : ($cat['name'] ?? 'Ketamine Providers');
$pageTitle = trim($what . ($where ? ' in ' . $where : ($lat !== null ? ' near you' : '')));
if ($filters['q']) $pageTitle = 'Results for "' . $filters['q'] . '"' . ($where ? ' in ' . $where : '');
$metaDesc = 'Compare ' . strtolower($what) . ($where ? ' in ' . $where : '') . ': services, credentials, telehealth, insurance options and patient reviews.';
$hasFilters = (bool)array_filter([$filters['q'], $filters['category_id'], $filters['city_id'], $filters['state'], $filters['zip'], $filters['loc_text'], $filters['treatment'], $filters['telehealth'], $filters['insurance'], $filters['accepting'], $filters['rating'], $filters['verified'], $lat]);
if ($page > 1 || get('sort') || $lat !== null || $filters['q'] !== '') $noindex = true;

// Featured strip (sirf pehle page par)
$featured = [];
if ($page === 1 && $lat === null) {
    [$fRows] = search_members(['category_id' => $filters['category_id'], 'city_id' => $filters['city_id'], 'state' => $filters['state'], 'treatment' => $filters['treatment'], 'q' => $filters['q']], 30, 0);
    $featured = array_slice(array_values(array_filter($fRows, fn($r) => $r['featured'])), 0, 3);
}
$keep = function ($except = []) {
    $out = '';
    foreach (['q', 'loc', 'category', 'city', 'state', 'treatment', 'telehealth', 'insurance', 'accepting', 'rating', 'verified', 'lat', 'lng', 'radius', 'sort'] as $k) {
        if (!in_array($k, $except, true) && get($k) !== '') $out .= '<input type="hidden" name="' . $k . '" value="' . e(get($k)) . '">';
    }
    return $out;
};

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
    <div class="breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / <a href="<?= url('search.php') ?>">Find a Provider</a><?= $stateName ? ' / <a href="' . url('search.php?state=' . $filters['state']) . '">' . e($stateName) . '</a>' : '' ?><?= $cat ? ' / ' . e($cat['name']) : '' ?></div>
    <h1><?= e($pageTitle) ?></h1>
    <p>Showing <?= $total ? (($page - 1) * $perPage + 1) . ' - ' . min($total, $page * $perPage) : 0 ?> of <?= number_format($total) ?> results</p>
  </div>
</section>

<?php if ($featured): ?>
<section class="section-sm" style="padding-bottom:0">
  <div class="container">
    <div class="section-head center" style="justify-content:center;text-align:center;margin-bottom:22px"><div><span class="eyebrow">Featured</span><h2>Featured <?= e($cat['name'] ?? 'Providers') ?></h2></div></div>
    <div class="grid grid-3"><?php foreach ($featured as $m) include 'includes/member_card.php'; ?></div>
  </div>
</section>
<?php endif; ?>

<div class="container results-layout">
  <aside class="filters" id="filtersPanel">
    <form method="get" id="filterForm">
      <div class="side-box">
        <div class="results-head" style="margin-bottom:6px"><h4 style="margin:0"><i class="fa-solid fa-sliders" style="color:var(--primary)"></i> Filters</h4>
          <span><?php if ($hasFilters): ?><a class="small" href="<?= url('search.php') ?>">Reset all</a><?php endif; ?> <button type="button" class="drawer-close" onclick="toggleFilters(false)" aria-label="Close filters"><i class="fa-solid fa-xmark"></i></button></span></div>
        <label class="flabel" for="fq">Provider name or keyword</label>
        <div class="input-icon"><i class="fa-solid fa-magnifying-glass"></i><input type="text" id="fq" name="q" value="<?= e($filters['q']) ?>" placeholder="e.g. clinic name, therapy" autocomplete="off" data-suggest="q"></div>
        <label class="flabel" for="floc">Location</label>
        <div class="input-icon"><i class="fa-solid fa-location-dot"></i><input type="text" id="floc" name="loc" value="<?= e($loc) ?>" placeholder="City, state or ZIP" autocomplete="off" data-suggest="loc"></div>
        <button type="button" class="near-me" onclick="nearMe()"><i class="fa-solid fa-location-crosshairs"></i> <?= $lat !== null ? 'Using your location' : 'Use my location' ?></button>
        <?php if ($lat !== null): ?>
          <input type="hidden" name="lat" value="<?= e((string)$lat) ?>"><input type="hidden" name="lng" value="<?= e((string)$lng) ?>">
          <label class="flabel" for="fradius">Distance</label>
          <select id="fradius" name="radius" onchange="this.form.submit()"><option value="">Any distance</option><?php foreach ([10, 25, 50, 100, 250] as $r): ?><option value="<?= $r ?>" <?= $radius === $r ? 'selected' : '' ?>>Within <?= $r ?> miles</option><?php endforeach; ?></select>
          <a class="small" href="<?= url('search.php?' . http_build_query(array_diff_key($_GET, ['lat' => 1, 'lng' => 1, 'radius' => 1, 'sort' => 1]))) ?>">Clear my location</a>
        <?php endif; ?>
        <?php if ($states): ?>
        <label class="flabel" for="fstate">State</label>
        <select id="fstate" name="state" onchange="this.form.submit()"><option value="">All states</option><?php foreach ($states as $st): ?><option value="<?= $st['code'] ?>" <?= $filters['state'] === $st['code'] ? 'selected' : '' ?>><?= e($st['name']) ?> (<?= (int)$st['n'] ?>)</option><?php endforeach; ?></select>
        <?php endif; ?>
        <label class="flabel" for="ftreat">Condition treated</label>
        <select id="ftreat" name="treatment" onchange="this.form.submit()"><option value="">Any condition</option><?php foreach ($treatments as $t): ?><option value="<?= e($t['slug']) ?>" <?= $filters['treatment'] === $t['slug'] ? 'selected' : '' ?>><?= e($t['name']) ?> (<?= (int)$t['n'] ?>)</option><?php endforeach; ?></select>
        <label class="flabel">Provider type</label>
        <div class="radio-list">
          <label><input type="radio" name="category" value="" <?= !$filters['category_id'] ? 'checked' : '' ?> onchange="this.form.submit()"> All types</label>
          <?php foreach ($topCats as $c): ?>
            <label><input type="radio" name="category" value="<?= $c['id'] ?>" <?= ($cat && ($cat['id'] == $c['id'] || $cat['parent_id'] == $c['id'])) ? 'checked' : '' ?> onchange="this.form.submit()"> <?= e($c['name']) ?></label>
          <?php endforeach; ?>
        </div>
        <label class="flabel">Options</label>
        <label class="check"><span class="switch"><input type="checkbox" name="telehealth" value="1" <?= $filters['telehealth'] ? 'checked' : '' ?> onchange="this.form.submit()"><span></span></span> Telehealth available</label>
        <label class="check"><span class="switch"><input type="checkbox" name="insurance" value="1" <?= $filters['insurance'] ? 'checked' : '' ?> onchange="this.form.submit()"><span></span></span> Accepts insurance</label>
        <label class="check"><span class="switch"><input type="checkbox" name="accepting" value="1" <?= $filters['accepting'] ? 'checked' : '' ?> onchange="this.form.submit()"><span></span></span> Accepting new patients</label>
        <label class="check"><span class="switch"><input type="checkbox" name="verified" value="1" <?= $filters['verified'] ? 'checked' : '' ?> onchange="this.form.submit()"><span></span></span> Verified only</label>
        <label class="flabel">Minimum rating</label>
        <div class="rating-filter">
          <?php foreach ([0 => 'Any', 5 => '5', 4 => '4+', 3 => '3+'] as $r => $l): ?>
            <label class="<?= $filters['rating'] == $r ? 'on' : '' ?>"><input type="radio" name="rating" value="<?= $r ?: '' ?>" <?= $filters['rating'] == $r ? 'checked' : '' ?> onchange="this.form.submit()"><?= $r ? '<i class="fa-solid fa-star"></i> ' : '' ?><?= $l ?></label>
          <?php endforeach; ?>
        </div>
        <?php if (get('sort')): ?><input type="hidden" name="sort" value="<?= e(get('sort')) ?>"><?php endif; ?>
        <button class="btn btn-block" type="submit" style="margin-top:16px">Show results</button>
      </div>
    </form>
    <div class="med-disclaimer" style="margin-top:16px"><i class="fa-solid fa-circle-info"></i> Listings are supplied by practices. A "Verified" badge means we reviewed licence details. In a crisis, call or text 988.</div>
    <?= show_ad('sidebar') ?>
  </aside>
  <div class="drawer-backdrop" onclick="toggleFilters(false)"></div>

  <div class="results-main">
    <div class="results-head">
      <button type="button" class="btn btn-light btn-sm filter-open" onclick="toggleFilters(true)"><i class="fa-solid fa-sliders"></i> Filters<?= $hasFilters ? ' •' : '' ?></button>
      <div class="view-toggle">
        <button type="button" class="active" data-view="split"><i class="fa-solid fa-table-columns"></i> <span>List + Map</span></button>
        <button type="button" data-view="list"><i class="fa-solid fa-list"></i> <span>List</span></button>
        <button type="button" data-view="map"><i class="fa-solid fa-map"></i> <span>Map</span></button>
      </div>
      <form method="get">
        <?= $keep(['sort']) ?>
        <select name="sort" onchange="this.form.submit()" aria-label="Sort results">
          <option value="">Sort: Recommended</option>
          <?php if ($lat !== null): ?><option value="distance" <?= $filters['sort'] === 'distance' ? 'selected' : '' ?>>Nearest first</option><?php endif; ?>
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
          <div class="card empty"><i class="fa-solid fa-magnifying-glass"></i><h3>No providers found</h3><p>Try a nearby city, a wider distance, or remove some filters.</p><a class="btn" href="<?= url('search.php') ?>">Clear filters</a></div>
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
                <?php if ($m['city_name']): ?><span><i class="fa-solid fa-location-dot"></i> <?= e($m['city_name']) ?><?= $m['state_code'] ? ', ' . e($m['state_code']) : '' ?></span><?php endif; ?>
                <?php if ($m['distance'] !== null): ?><span><i class="fa-solid fa-route"></i> <?= $m['distance'] < 10 ? number_format((float)$m['distance'], 1) : round((float)$m['distance']) ?> mi</span><?php endif; ?>
                <span class="rating"><?php if ($m['review_count']): ?><i class="fa-solid fa-star" style="color:var(--star)"></i> <?= number_format((float)$m['avg_rating'], 1) ?> <span class="muted">(<?= (int)$m['review_count'] ?>)</span><?php else: ?><span class="muted" style="font-weight:400">No rating</span><?php endif; ?></span>
              </div>
              <div class="tags"><?php foreach ($mcats as $mc): ?><span class="tag"><?= e($mc['name']) ?></span><?php endforeach; ?></div>
              <p class="rc-about"><?= e(mb_strimwidth($m['tagline'] ?: strip_tags((string)$m['about']), 0, 140, '...')) ?></p>
              <div class="rc-flags">
                <?php if ($m['telehealth']): ?><span><i class="fa-solid fa-video"></i> Telehealth</span><?php endif; ?>
                <?php if ($m['accepts_insurance']): ?><span><i class="fa-solid fa-file-invoice-dollar"></i> Insurance</span><?php endif; ?>
                <?php if ($m['accepting_new']): ?><span><i class="fa-solid fa-user-plus"></i> New patients</span><?php endif; ?>
                <?php if ($m['is_demo']): ?><span class="badge-demo">Demo</span><?php endif; ?>
              </div>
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
var DEF = [<?= $lat ?? (float)($cityRow['lat'] ?? setting('map_default_lat', '39.5')) ?>, <?= $lng ?? (float)($cityRow['lng'] ?? setting('map_default_lng', '-98.35')) ?>];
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
function toggleFilters(on){ document.body.classList.toggle('filters-open', on); }
function nearMe(){
  var b = document.querySelector('.near-me');
  if (!navigator.geolocation) { b.textContent = 'Location is not available — type a city or ZIP'; return; }
  b.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Finding you…';
  navigator.geolocation.getCurrentPosition(function(pos){
    var u = new URL(location.href); u.searchParams.set('lat', pos.coords.latitude.toFixed(4)); u.searchParams.set('lng', pos.coords.longitude.toFixed(4));
    ['loc', 'city', 'state', 'page'].forEach(function(k){ u.searchParams.delete(k); });
    if (!u.searchParams.get('radius')) u.searchParams.set('radius', '100'); u.searchParams.set('sort', 'distance'); location.href = u.toString();
  }, function(){ b.innerHTML = '<i class="fa-solid fa-location-crosshairs"></i> Location blocked — type a city or ZIP'; }, {timeout: 10000});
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
