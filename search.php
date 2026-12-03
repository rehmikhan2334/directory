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

// Featured providers slider (first page only): featured plans first, topped up with verified listings so at least 4 show
$featured = [];
if ($page === 1) {
    $fSql = member_select_sql() . " WHERE u.role = 'member' AND u.status = 'active' AND %s
             ORDER BY pl.featured DESC, p.verified DESC, pl.search_priority DESC, avg_rating DESC, p.company LIMIT 12";
    $featured = db_all(sprintf($fSql, 'pl.featured = 1'));
    if (count($featured) < 4) {
        $have = array_column($featured, 'id') ?: [0];
        $featured = array_merge($featured, db_all(sprintf($fSql, 'p.verified = 1 AND u.id NOT IN (' . implode(',', array_map('intval', $have)) . ')')));
        $featured = array_slice($featured, 0, max(4, count($featured)));
    }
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



<?php if ($featured): ?>
<section class="fp-sec" aria-labelledby="fpTitle">
  <div class="container">
    <div class="fp-head">
      <span class="fp-eyebrow"><i></i>Top professionals<i></i></span>
      <h2 id="fpTitle">Featured Providers</h2>
      <p>Hand-picked practices from across the country, highlighted by our team.</p>
    </div>
    <div class="fp-slider" data-fp>
      <button class="fp-nav prev" type="button" aria-label="Previous providers"><i class="fa-solid fa-chevron-left"></i></button>
      <div class="fp-track">
        <?php foreach ($featured as $f): $furl = url('profile.php?slug=' . urlencode($f['slug'])); $fPlace = trim(($f['city_name'] ?? '') . ($f['state_code'] ? ', ' . $f['state_code'] : ''), ', '); ?>
        <article class="fp-card">
          <a class="fp-img" href="<?= $furl ?>" tabindex="-1" aria-hidden="true">
            <img src="<?= $f['cover'] ? img_url($f['cover']) : e(stock_img(4266947, 600)) ?>" alt="" loading="lazy">
            <span class="fp-badge"><i class="fa-solid fa-star"></i> <?= $f['featured'] ? 'Featured' : 'Verified' ?></span>
            <span class="fp-logo"><img src="<?= img_url($f['logo']) ?>" alt=""></span>
          </a>
          <div class="fp-body">
            <h3><a href="<?= $furl ?>"><?= e($f['company']) ?></a><?php if ($f['verified']): ?> <i class="fa-solid fa-circle-check" title="Verified: licence details reviewed"></i><?php endif; ?></h3>
            <?php if ($f['tagline']): ?><p class="fp-tag"><?= e($f['tagline']) ?></p><?php endif; ?>
            <div class="fp-meta">
              <?php if ($fPlace): ?><span><i class="fa-solid fa-location-dot"></i> <?= e($fPlace) ?></span><?php endif; ?>
              <?php if ($f['cat_name']): ?><span><i class="<?= e($f['cat_icon'] ?: 'fa-solid fa-stethoscope') ?>"></i> <?= e($f['cat_name']) ?></span><?php endif; ?>
            </div>
            <p class="fp-about"><?= e(mb_strimwidth(trim(html_entity_decode(strip_tags((string)$f['about']), ENT_QUOTES, 'UTF-8')), 0, 120, '…')) ?></p>
            <div class="fp-foot">
              <a class="fp-more" href="<?= $furl ?>">View profile <i class="fa-solid fa-arrow-right"></i></a>
              <?php if (setting('profile_reviews', '1') === '1' && $f['review_count']): ?><span class="fp-rate"><i class="fa-solid fa-star"></i> <?= number_format((float)$f['avg_rating'], 1) ?></span><?php endif; ?>
            </div>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
      <button class="fp-nav next" type="button" aria-label="Next providers"><i class="fa-solid fa-chevron-right"></i></button>
    </div>
    <div class="fp-dots" aria-hidden="true"></div>
  </div>
</section>
<script>
(function(){
  var root = document.querySelector('[data-fp]'); if (!root) return;
  var track = root.querySelector('.fp-track'), dots = document.querySelector('.fp-dots'), cards = track.children, timer;
  function per(){ var w = track.clientWidth, c = cards[0]; return c ? Math.max(1, Math.floor((w + 20) / (c.offsetWidth + 20) + 0.05)) : 1; }
  function pages(){ return Math.max(1, Math.ceil(cards.length / per())); }
  function off(k){ return cards[k].offsetLeft - cards[0].offsetLeft; }
  function cur(){ var best = 0, d = Infinity; for (var k = 0; k < cards.length; k++) { var x = Math.abs(off(k) - track.scrollLeft); if (x < d) { d = x; best = k; } } return Math.round(best / per()); }
  function go(i){ var n = pages(); i = (i + n) % n; track.scrollTo({left: off(Math.min(cards.length - 1, i * per())), behavior: 'smooth'}); }
  function build(){
    dots.innerHTML = ''; var n = pages();
    root.classList.toggle('static', n < 2); dots.hidden = n < 2;
    for (var i = 0; i < n; i++) { var b = document.createElement('button'); b.type = 'button'; b.setAttribute('aria-label', 'Go to slide ' + (i + 1)); (function(k){ b.onclick = function(){ go(k); restart(); }; })(i); dots.appendChild(b); }
    mark();
  }
  function mark(){ var c = cur(); Array.prototype.forEach.call(dots.children, function(d, k){ d.classList.toggle('on', k === c); }); }
  function restart(){ clearInterval(timer); if (pages() > 1 && !matchMedia('(prefers-reduced-motion: reduce)').matches) timer = setInterval(function(){ go(cur() + 1); }, 5000); }
  root.querySelector('.prev').onclick = function(){ go(cur() - 1); restart(); };
  root.querySelector('.next').onclick = function(){ go(cur() + 1); restart(); };
  track.addEventListener('scroll', function(){ clearTimeout(track._t); track._t = setTimeout(mark, 80); });
  root.addEventListener('mouseenter', function(){ clearInterval(timer); });
  root.addEventListener('mouseleave', restart);
  addEventListener('resize', function(){ clearTimeout(root._r); root._r = setTimeout(build, 150); });
  build(); restart();
})();
</script>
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
        <?php // Keep filters that arrive from links (hero search, locations, category pages) ?>
        <?php if ($filters['category_id']): ?><input type="hidden" name="category" value="<?= (int)$filters['category_id'] ?>"><?php endif; ?>
        <?php if ($filters['state']): ?><input type="hidden" name="state" value="<?= e($filters['state']) ?>"><?php endif; ?>
        <?php if ($filters['treatment'] !== ''): ?><input type="hidden" name="treatment" value="<?= e($filters['treatment']) ?>"><?php endif; ?>
        <label class="flabel">Options</label>
        <label class="check"><span class="switch"><input type="checkbox" name="telehealth" value="1" <?= $filters['telehealth'] ? 'checked' : '' ?> onchange="this.form.submit()"><span></span></span> Telehealth available</label>
        <label class="check"><span class="switch"><input type="checkbox" name="insurance" value="1" <?= $filters['insurance'] ? 'checked' : '' ?> onchange="this.form.submit()"><span></span></span> Accepts insurance</label>
        <label class="check"><span class="switch"><input type="checkbox" name="accepting" value="1" <?= $filters['accepting'] ? 'checked' : '' ?> onchange="this.form.submit()"><span></span></span> Accepting new patients</label>
        <label class="check"><span class="switch"><input type="checkbox" name="verified" value="1" <?= $filters['verified'] ? 'checked' : '' ?> onchange="this.form.submit()"><span></span></span> Verified only</label>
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
            <?php if (setting('profile_reviews', '1') === '1'): ?>
            <option value="rating" <?= $filters['sort'] === 'rating' ? 'selected' : '' ?>>Highest rated</option>
            <option value="reviews" <?= $filters['sort'] === 'reviews' ? 'selected' : '' ?>>Most reviews</option>
            <?php endif; ?>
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
            <?php if ($m['cover']): ?><img src="<?= img_sized($m['cover'], 720, 300) ?>" alt="" loading="lazy" decoding="async"><?php endif; ?>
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
              <?php if (setting('profile_reviews', '1') === '1'): ?><div class="dc-rate"><?php if ($m['review_count']): ?><b><i class="fa-solid fa-star"></i> <?= number_format((float)$m['avg_rating'], 1) ?></b><small><?= (int)$m['review_count'] ?> review<?= $m['review_count'] == 1 ? '' : 's' ?></small><?php else: ?><small>No reviews yet</small><?php endif; ?></div><?php endif; ?>
            </div>
            <p class="dc-about"><?= e(mb_strimwidth($m['tagline'] ?: html_entity_decode(strip_tags((string)$m['about']), ENT_QUOTES, 'UTF-8'), 0, 150, '…')) ?></p>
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
<?php if (get('near') === '1' && $lat === null): ?>if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', nearMe); else nearMe();<?php endif; ?>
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
