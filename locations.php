<?php
// Browse by location: interactive US map (states shaded by provider count) + city pins + lists
require 'includes/init.php';
$states = db_all("SELECT s.code, s.name, s.slug, s.lat, s.lng, COUNT(u.id) AS n FROM states s
                  LEFT JOIN member_profiles p ON p.state_code = s.code
                  LEFT JOIN users u ON u.id = p.user_id AND u.status = 'active' AND u.role = 'member'
                  GROUP BY s.code, s.name, s.slug, s.lat, s.lng ORDER BY s.name");
$cities = db_all("SELECT c.*, COUNT(p.user_id) AS n FROM cities c JOIN member_profiles p ON p.city_id = c.id JOIN users u ON u.id = p.user_id AND u.status = 'active' AND u.role = 'member'
                  GROUP BY c.id ORDER BY n DESC, c.name LIMIT 6");
$withProviders = array_values(array_filter($states, fn($s) => $s['n'] > 0));
usort($withProviders, fn($a, $b) => $b['n'] <=> $a['n']);
$totalProviders = array_sum(array_column($states, 'n'));
$stateUrl = fn($s) => pretty_urls_on() ? url('providers/' . $s['slug']) : url('search.php?state=' . $s['code']);
$mapStates = [];
foreach ($states as $s) $mapStates[$s['name']] = ['n' => (int)$s['n'], 'url' => $stateUrl($s), 'code' => $s['code']];
$mapCities = array_map(fn($c) => ['name' => $c['name'] . ($c['state_code'] ? ', ' . $c['state_code'] : ''), 'lat' => (float)$c['lat'], 'lng' => (float)$c['lng'], 'n' => (int)$c['n'], 'url' => url('search.php?city=' . $c['id'])],
    array_filter($cities, fn($c) => $c['lat'] !== null));
$svg = @file_get_contents(__DIR__ . '/assets/data/us-map.svg') ?: '';
$byCode = [];
foreach ($states as $s) $byCode[$s['code']] = ['n' => (int)$s['n'], 'url' => $stateUrl($s), 'name' => $s['name']];
$letters = [];
foreach ($states as $s) $letters[strtoupper($s['name'][0])][] = $s;
$pageTitle = 'Find Ketamine Providers by Location';
$metaDesc = 'Explore ketamine clinics, clinicians and therapists on an interactive US map. Browse ' . $totalProviders . ' providers by state and city.';
require 'includes/header.php';
?>
<section class="page-hero loc-hero" style="--hero-photo:url('<?= stock_img(2437296, 1920) ?>')">
  <div class="container">
    <div class="breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / Locations</div>
    <span class="eyebrow">Locations</span>
    <h1 class="reveal">Find ketamine care near you</h1>
    <p class="reveal">Explore verified providers across the United States. Pick a state on the map, choose a popular city, or search by city and ZIP code.</p>
    <form class="loc-search reveal" action="<?= url('search.php') ?>" method="get">
      <div class="input-icon"><i class="fa-solid fa-location-dot"></i><input type="text" name="loc" placeholder="City, state or ZIP code" autocomplete="off" data-suggest="loc" aria-label="City, state or ZIP"></div>
      <button class="btn" type="submit">Search</button>
    </form>
  </div>
</section>

<div class="container">
  <section class="ka-sec">
    <div class="loc-map-wrap">
      <div class="us-map reveal">
        <h2>Explore by state</h2>
        <?= $svg ?>
        <div class="map-legend2"><span>Fewer providers</span><i></i><span>More providers</span></div>
        <div class="map-tip2" id="mapTip2" hidden></div>
      </div>
      <aside class="state-panel reveal">
        <h3>United States</h3>
        <div class="sp-total" data-count="<?= $totalProviders ?>"><?= $totalProviders ?></div>
        <div class="sp-sub">verified providers in <?= count($withProviders) ?> states</div>
        <div class="sp-title">All states by provider count</div>
        <div class="sp-list">
          <?php foreach ($withProviders as $s): ?>
            <a href="<?= $stateUrl($s) ?>" data-st="<?= e($s['code']) ?>"><?= e($s['name']) ?><span><?= (int)$s['n'] ?><i class="fa-solid fa-chevron-right"></i></span></a>
          <?php endforeach; ?>
          <?php if (!$withProviders): ?><p class="muted">No providers listed yet.</p><?php endif; ?>
        </div>
        <a class="btn" href="#all-states">View all states</a>
      </aside>
    </div>
  </section>

  <?php if ($cities): ?>
  <section class="ka-sec">
    <div class="ka-head"><div><h2>Popular locations</h2><p>Cities with the most listed providers.</p></div><a class="ka-more" href="<?= url('search.php') ?>">View all providers <i class="fa-solid fa-chevron-right"></i></a></div>
    <div class="ka-cities reveal-stagger">
      <?php foreach ($cities as $c) include 'includes/city_card.php'; ?>
    </div>
  </section>
  <?php endif; ?>

  <section class="ka-sec" id="all-states">
    <div class="ka-head"><div><h2>Browse all states</h2><p>Jump to a letter, or pick any state.</p></div></div>
    <div class="az-bar" role="tablist">
      <button type="button" class="on" data-l="all">All</button>
      <?php foreach (range('A', 'Z') as $L): ?><button type="button" data-l="<?= $L ?>"<?= isset($letters[$L]) ? '' : ' disabled' ?>><?= $L ?></button><?php endforeach; ?>
    </div>
    <div class="az-grid reveal-stagger">
      <?php foreach ($letters as $L => $list): ?>
        <div class="az-col" data-l="<?= $L ?>">
          <h3><?= $L ?></h3>
          <?php foreach ($list as $s): ?>
            <?php if ($s['n'] > 0): ?><a href="<?= $stateUrl($s) ?>"><?= e($s['name']) ?> <em><?= (int)$s['n'] ?></em></a>
            <?php else: ?><span class="st0"><?= e($s['name']) ?> <em>0</em></span><?php endif; ?>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="ka-sec" style="padding-bottom:var(--sec-gap)">
    <div class="ka-cta reveal">
      <span class="kcta-ic"><i class="fa-solid fa-laptop-medical" style="font-size:24px"></i></span>
      <div class="kcta-txt"><h2>No provider near you?</h2><p>Many providers offer telehealth consultations in several states.</p></div>
      <a class="btn" href="<?= url('search.php?telehealth=1') ?>">Browse telehealth</a>
    </div>
  </section>
</div>

<script>
(function(){
  var ST = <?= json_encode($byCode, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;
  var svg = document.querySelector('.us-svg'); if (!svg) return;
  var max = 1; Object.keys(ST).forEach(function(k){ if (ST[k].n > max) max = ST[k].n; });
  function mix(a, b, t){ return a.map(function(v, i){ return Math.round(v + (b[i] - v) * t); }); }
  function col(n){ if (!n) return '#eef3f2'; var t = Math.sqrt(n / max), c = t < .5 ? mix([215,238,234],[159,209,198],t*2) : mix([159,209,198],[47,138,115],(t-.5)*2); return 'rgb(' + c.join(',') + ')'; }
  var tip = document.getElementById('mapTip2'), wrap = svg.parentNode;
  svg.querySelectorAll('.st').forEach(function(p, i){
    var s = ST[p.dataset.st] || {n: 0, name: p.dataset.name};
    p.style.fill = col(s.n); p.style.animationDelay = (i * 12) + 'ms';
    if (s.n) p.classList.add('has');
    var lab = svg.querySelector('.labels text[data-st="' + p.dataset.st + '"]');
    if (lab && s.n / max > .55) lab.classList.add('on-dark');
    p.addEventListener('mousemove', function(e){
      var r = wrap.getBoundingClientRect();
      tip.innerHTML = '<b>' + (s.name || p.dataset.name) + '</b>' + s.n + ' provider' + (s.n === 1 ? '' : 's');
      tip.hidden = false;
      var x = e.clientX - r.left + 14; if (x > r.width - 160) x -= 180;
      tip.style.left = x + 'px'; tip.style.top = (e.clientY - r.top + 14) + 'px';
      var li = document.querySelector('.sp-list a[data-st="' + p.dataset.st + '"]');
      document.querySelectorAll('.sp-list a.hl').forEach(function(a){ a.classList.remove('hl'); });
      if (li) li.classList.add('hl');
    });
    p.addEventListener('mouseleave', function(){ tip.hidden = true; });
    p.addEventListener('click', function(){ if (s.url) location.href = s.url; });
  });
  svg.querySelectorAll('.callout').forEach(function(g){ g.style.cursor = 'pointer'; g.addEventListener('click', function(){ var s = ST[g.dataset.st]; if (s && s.url) location.href = s.url; }); });
  document.querySelectorAll('.sp-list a').forEach(function(a){
    var p = svg.querySelector('.st[data-st="' + a.dataset.st + '"]');
    a.addEventListener('mouseenter', function(){ if (p) p.classList.add('hl'); });
    a.addEventListener('mouseleave', function(){ if (p) p.classList.remove('hl'); });
  });
  document.querySelectorAll('.az-bar button').forEach(function(b){
    b.addEventListener('click', function(){
      document.querySelectorAll('.az-bar button').forEach(function(x){ x.classList.toggle('on', x === b); });
      document.querySelectorAll('.az-col').forEach(function(c){ c.classList.toggle('hide', b.dataset.l !== 'all' && c.dataset.l !== b.dataset.l); });
    });
  });
})();
</script>
<?php require 'includes/footer.php'; ?>
