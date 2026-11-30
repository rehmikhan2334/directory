<?php
// Search results: filters + list + map (ketamineadvisor style)
require 'includes/init.php';
require_once 'includes/search_query.php';

if (get('state_slug') !== '' && ($sc = db_val("SELECT code FROM states WHERE slug = ?", [get('state_slug')]))) $_GET['state'] = $sc;
// Natural-language query -> structured filters (only when the sentence names something we know)
$nlSummary = [];
if (get('q') !== '' && count(preg_split('/\s+/', trim(get('q')))) >= 2 && get('nl') !== '0') {
    [$nf, $left, $nlSummary] = parse_natural_query(get('q'));
    if ($nlSummary) {
        $map = ['treatment' => 'treatment', 'category_id' => 'category', 'city_id' => 'city', 'state' => 'state', 'zip' => 'loc', 'telehealth' => 'telehealth', 'insurance' => 'insurance', 'accepting' => 'accepting', 'verified' => 'verified'];
        foreach ($map as $k => $param) if (isset($nf[$k]) && get($param) === '') $_GET[$param] = $nf[$k] === true ? '1' : (string)$nf[$k];
        $_GET['q'] = $left;
        if (!empty($nf['near']) && get('lat') === '') $_GET['near'] = '1';
    }
}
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


require 'includes/header.php';
?>
<section class="page-head">
  <div class="container">
    <div class="breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / <a href="<?= url('search.php') ?>">Find a Provider</a><?= $stateName ? ' / <a href="' . url('search.php?state=' . $filters['state']) . '">' . e($stateName) . '</a>' : '' ?><?= $cat ? ' / ' . e($cat['name']) : '' ?></div>
    <h1><?= e($pageTitle) ?></h1>
    <p>Showing <?= $total ? (($page - 1) * $perPage + 1) . ' - ' . min($total, $page * $perPage) : 0 ?> of <?= number_format($total) ?> results</p>
  </div>
</section>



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
    <?php
    // Treatments + categories for all cards in one query each
    $ids = array_map(fn($r) => (int)$r['id'], $members) ?: [0];
    $in = implode(',', $ids);
    $tmap = $cmap = [];
    foreach (db_all("SELECT mt.user_id, t.name FROM member_treatments mt JOIN treatments t ON t.id = mt.treatment_id WHERE mt.user_id IN ($in) ORDER BY t.sort_order") as $r) $tmap[$r['user_id']][] = $r['name'];
    foreach (db_all("SELECT mc.user_id, c.name FROM member_categories mc JOIN categories c ON c.id = mc.category_id WHERE mc.user_id IN ($in) ORDER BY c.parent_id IS NULL DESC") as $r) $cmap[$r['user_id']][] = $r['name'];
    // Active filter chips
    $chips = [];
    $drop = function (...$keys) { $q = $_GET; foreach ($keys as $k) unset($q[$k]); unset($q['page']); return url('search.php' . ($q ? '?' . http_build_query($q) : '')); };
    if ($filters['q'] !== '') $chips[] = ['"' . $filters['q'] . '"', $drop('q')];
    if ($loc !== '') $chips[] = [$parsed['label'] ?? $loc, $drop('loc')];
    if ($cityRow && get('city')) $chips[] = [$cityRow['name'], $drop('city')];
    if ($stateName && get('state')) $chips[] = [$stateName, $drop('state', 'state_slug')];
    if ($treat) $chips[] = [$treat['name'], $drop('treatment')];
    if ($cat) $chips[] = [$cat['name'], $drop('category')];
    if ($lat !== null) $chips[] = ['Near me' . ($radius ? ' · ' . $radius . ' mi' : ''), $drop('lat', 'lng', 'radius', 'sort')];
    foreach (['telehealth' => 'Telehealth', 'insurance' => 'Insurance', 'accepting' => 'New patients', 'verified' => 'Verified'] as $k => $l) if ($filters[$k]) $chips[] = [$l, $drop($k)];
    if ($filters['rating']) $chips[] = [$filters['rating'] . '+ stars', $drop('rating')];
    ?>
    <div class="results-bar">
      <div class="rb-left">
        <button type="button" class="btn btn-light btn-sm filter-open" onclick="toggleFilters(true)"><i class="fa-solid fa-sliders"></i> Filters<?= $chips ? ' (' . count($chips) . ')' : '' ?></button>
        <div class="rb-count"><b><?= number_format($total) ?></b> provider<?= $total === 1 ? '' : 's' ?> found</div>
      </div>
      <div class="rb-right">
        <form method="get" class="rb-sort">
          <?= $keep(['sort']) ?>
          <label for="sortSel" class="sr-only">Sort</label>
          <select id="sortSel" name="sort" onchange="this.form.submit()">
            <option value="">Recommended</option>
            <?php if ($lat !== null): ?><option value="distance" <?= $filters['sort'] === 'distance' ? 'selected' : '' ?>>Nearest first</option><?php endif; ?>
            <option value="rating" <?= $filters['sort'] === 'rating' ? 'selected' : '' ?>>Highest rated</option>
            <option value="reviews" <?= $filters['sort'] === 'reviews' ? 'selected' : '' ?>>Most reviews</option>
            <option value="name" <?= $filters['sort'] === 'name' ? 'selected' : '' ?>>Name A–Z</option>
            <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Newest</option>
          </select>
        </form>
        <div class="vt" role="group" aria-label="Layout">
          <button type="button" data-layout="grid" class="active" aria-label="Grid view" title="Grid view"><i class="fa-solid fa-grip"></i><span>Grid</span></button>
          <button type="button" data-layout="list" aria-label="List view" title="List view"><i class="fa-solid fa-list-ul"></i><span>List</span></button>
        </div>
      </div>
    </div>
    <?php if ($chips): ?>
    <div class="active-chips">
      <?php foreach ($chips as [$lbl, $href]): ?><a class="chip on" href="<?= e($href) ?>"><?= e($lbl) ?> <i class="fa-solid fa-xmark"></i></a><?php endforeach; ?>
      <a class="clear-all" href="<?= url('search.php') ?>">Clear all</a>
      <?php if (is_logged_in() && current_user()['role'] === 'user'): ?>
        <form method="post" action="<?= url('user/searches.php') ?>" class="save-search"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="query" value="<?= e(http_build_query(array_diff_key($_GET, ['page' => 1]))) ?>"><input type="hidden" name="label" value="<?= e($pageTitle) ?>"><button type="submit"><i class="fa-regular fa-bookmark"></i> Save this search</button></form>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if ($nlSummary): ?><div class="nl-note-bar"><i class="fa-solid fa-wand-magic-sparkles"></i> We understood: <b><?= e(implode(' · ', $nlSummary)) ?></b><?= get('q') !== '' ? ' + keyword “' . e(get('q')) . '”' : '' ?>.</div><?php endif; ?>
    <?php if (!$members): ?>
      <div class="card empty"><i class="fa-solid fa-magnifying-glass"></i><h3>No providers found</h3><p>Try a nearby city, a wider distance, or remove some filters.</p><a class="btn" href="<?= url('search.php') ?>">Clear filters</a></div>
    <?php endif; ?>

    <div class="dir-results" id="dirResults" data-layout="grid">
      <?php foreach ($members as $m):
          $purl = url('profile.php?slug=' . urlencode($m['slug']));
          $tr = array_slice($tmap[$m['id']] ?? [], 0, 3);
          $more = max(0, count($tmap[$m['id']] ?? []) - 3); ?>
        <article class="dir-card">
          <a class="dc-cover" href="<?= $purl ?>" tabindex="-1" aria-hidden="true">
            <?php if ($m['cover']): ?><img src="<?= img_url($m['cover']) ?>" alt="" loading="lazy"><?php endif; ?>
            <span class="dc-type"><?= e($cmap[$m['id']][0] ?? 'Provider') ?></span>
            <?php if ($m['featured']): ?><span class="dc-flag feat"><i class="fa-solid fa-crown"></i> Featured</span><?php endif; ?>
          </a>
          <div class="dc-body">
            <div class="dc-head">
              <a class="dc-logo" href="<?= $purl ?>"><img src="<?= img_url($m['logo']) ?>" alt="<?= e($m['company']) ?>" loading="lazy"></a>
              <div class="dc-title">
                <h3><a href="<?= $purl ?>"><?= e($m['company']) ?></a><?php if ($m['verified']): ?> <i class="fa-solid fa-circle-check dc-ver" title="Verified: licence details reviewed"></i><?php endif; ?></h3>
                <div class="dc-meta">
                  <?php if ($m['city_name']): ?><span><i class="fa-solid fa-location-dot"></i> <?= e($m['city_name']) ?><?= $m['state_code'] ? ', ' . e($m['state_code']) : '' ?></span><?php endif; ?>
                  <?php if ($m['distance'] !== null): ?><span><i class="fa-solid fa-route"></i> <?= $m['distance'] < 10 ? number_format((float)$m['distance'], 1) : round((float)$m['distance']) ?> mi</span><?php endif; ?>
                </div>
              </div>
              <div class="dc-rate"><?php if ($m['review_count']): ?><b><i class="fa-solid fa-star"></i> <?= number_format((float)$m['avg_rating'], 1) ?></b><small><?= (int)$m['review_count'] ?> review<?= $m['review_count'] == 1 ? '' : 's' ?></small><?php else: ?><small>No reviews yet</small><?php endif; ?></div>
            </div>
            <p class="dc-about"><?= e(mb_strimwidth($m['tagline'] ?: strip_tags((string)$m['about']), 0, 150, '…')) ?></p>
            <?php if ($tr): ?><div class="dc-tags"><?php foreach ($tr as $t): ?><span><?= e($t) ?></span><?php endforeach; ?><?php if ($more): ?><span class="more">+<?= $more ?></span><?php endif; ?></div><?php endif; ?>
            <div class="dc-flags">
              <?php if ($m['telehealth']): ?><span><i class="fa-solid fa-video"></i> Telehealth</span><?php endif; ?>
              <?php if ($m['accepts_insurance']): ?><span><i class="fa-solid fa-file-invoice-dollar"></i> Insurance</span><?php endif; ?>
              <?php if ($m['accepting_new']): ?><span><i class="fa-solid fa-user-plus"></i> New patients</span><?php endif; ?>
              <?php if ($m['is_demo']): ?><span class="badge-demo">Demo</span><?php endif; ?>
            </div>
            <div class="dc-actions">
              <a class="btn btn-sm" href="<?= $purl ?>">View profile <i class="fa-solid fa-arrow-right"></i></a>
              <a class="btn btn-sm btn-light" href="<?= $purl ?>#contact">Request info</a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <?= paginate($total, $perPage, $page) ?>
  </div>
</div>

<script>
function toggleFilters(on){ document.body.classList.toggle('filters-open', on); }
function nearMe(){
  var b = document.querySelector('.near-me');
  if (!navigator.geolocation) { b.textContent = 'Location is not available — type a city or ZIP'; return; }
  b.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Finding you…';
  navigator.geolocation.getCurrentPosition(function(pos){
    var u = new URL(location.href); u.searchParams.set('lat', pos.coords.latitude.toFixed(4)); u.searchParams.set('lng', pos.coords.longitude.toFixed(4));
    ['loc', 'city', 'state', 'page', 'near'].forEach(function(k){ u.searchParams.delete(k); });
    if (!u.searchParams.get('radius')) u.searchParams.set('radius', '100'); u.searchParams.set('sort', 'distance'); location.href = u.toString();
  }, function(){ b.innerHTML = '<i class="fa-solid fa-location-crosshairs"></i> Location blocked — type a city or ZIP'; }, {timeout: 10000});
}
<?php if (get('near') === '1' && $lat === null): ?>document.addEventListener('DOMContentLoaded', nearMe);<?php endif; ?>
(function(){
  var box = document.getElementById('dirResults'), btns = document.querySelectorAll('.vt button'), key = 'cc_layout';
  function set(l){ box.dataset.layout = l; btns.forEach(function(b){ b.classList.toggle('active', b.dataset.layout === l); b.setAttribute('aria-pressed', b.dataset.layout === l); }); try { localStorage.setItem(key, l); } catch (e) {} }
  btns.forEach(function(b){ b.addEventListener('click', function(){ set(b.dataset.layout); }); });
  var saved = null; try { saved = localStorage.getItem(key); } catch (e) {}
  set(saved === 'list' ? 'list' : 'grid');
  // Remember this search (recent searches)
  try { var q = location.search; if (q && q.length > 1) { var r = JSON.parse(localStorage.getItem('cc_recent_searches') || '[]').filter(function(x){ return x.q !== q; });
    r.unshift({q: q, t: <?= json_encode($pageTitle) ?>}); localStorage.setItem('cc_recent_searches', JSON.stringify(r.slice(0, 6))); } } catch (e) {}
})();
</script>
<?php require 'includes/footer.php'; ?>
