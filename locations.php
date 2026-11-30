<?php
// Browse by location: interactive US map (states shaded by provider count) + city pins + lists
require 'includes/init.php';
$states = db_all("SELECT s.code, s.name, s.slug, s.lat, s.lng, COUNT(u.id) AS n FROM states s
                  LEFT JOIN member_profiles p ON p.state_code = s.code
                  LEFT JOIN users u ON u.id = p.user_id AND u.status = 'active' AND u.role = 'member'
                  GROUP BY s.code, s.name, s.slug, s.lat, s.lng ORDER BY s.name");
$cities = db_all("SELECT c.*, COUNT(p.user_id) AS n FROM cities c JOIN member_profiles p ON p.city_id = c.id JOIN users u ON u.id = p.user_id AND u.status = 'active' AND u.role = 'member'
                  GROUP BY c.id ORDER BY n DESC, c.name LIMIT 40");
$withProviders = array_values(array_filter($states, fn($s) => $s['n'] > 0));
usort($withProviders, fn($a, $b) => $b['n'] <=> $a['n']);
$totalProviders = array_sum(array_column($states, 'n'));
$stateUrl = fn($s) => pretty_urls_on() ? url('providers/' . $s['slug']) : url('search.php?state=' . $s['code']);
$mapStates = [];
foreach ($states as $s) $mapStates[$s['name']] = ['n' => (int)$s['n'], 'url' => $stateUrl($s), 'code' => $s['code']];
$mapCities = array_map(fn($c) => ['name' => $c['name'] . ($c['state_code'] ? ', ' . $c['state_code'] : ''), 'lat' => (float)$c['lat'], 'lng' => (float)$c['lng'], 'n' => (int)$c['n'], 'url' => url('search.php?city=' . $c['id'])],
    array_filter($cities, fn($c) => $c['lat'] !== null));
$pageTitle = 'Find Ketamine Providers by Location';
$metaDesc = 'Explore ketamine clinics, clinicians and therapists on an interactive US map. Browse ' . $totalProviders . ' providers by state and city.';
require 'includes/header.php';
?>
<section class="page-hero">
  <div class="container">
    <div class="breadcrumb"><a href="<?= url('index.php') ?>">Home</a> / Locations</div>
    <span class="eyebrow">Locations</span>
    <h1 class="reveal">Find care near you</h1>
    <p class="reveal">Explore the map, pick a state or city, or search by ZIP code.</p>
    <div class="loc-stats reveal">
      <div><b data-count="<?= $totalProviders ?>"><?= $totalProviders ?></b><span>providers</span></div>
      <div><b data-count="<?= count($withProviders) ?>"><?= count($withProviders) ?></b><span>states</span></div>
      <div><b data-count="<?= count($cities) ?>"><?= count($cities) ?></b><span>cities</span></div>
    </div>
    <form class="loc-search" action="<?= url('search.php') ?>" method="get">
      <div class="input-icon"><i class="fa-solid fa-location-dot"></i><input type="text" name="loc" placeholder="City, state or ZIP code" autocomplete="off" data-suggest="loc" aria-label="City, state or ZIP"></div>
      <button class="btn" type="submit">Search</button>
    </form>
  </div>
</section>

<div class="container section">
  <div class="map-shell reveal">
    <div id="usMap" role="img" aria-label="Map of the United States showing provider counts by state"></div>
    <div class="map-legend"><span>Fewer</span><i style="background:#d7eeec"></i><i style="background:#9fd4cf"></i><i style="background:#4fa9a8"></i><i style="background:#0e5c63"></i><span>More providers</span></div>
    <div class="map-tip" id="mapTip" hidden></div>
    <a class="btn btn-sm map-near" href="<?= url('search.php?near=1') ?>"><i class="fa-solid fa-location-crosshairs"></i> Near me</a>
  </div>

  <div class="loc-cols">
    <div>
      <div class="section-head"><div><h2>Top states</h2></div></div>
      <div class="top-states reveal-stagger">
        <?php foreach (array_slice($withProviders, 0, 8) as $i => $s): ?>
          <a href="<?= $stateUrl($s) ?>"><span class="ts-rank"><?= $i + 1 ?></span><b><?= e($s['name']) ?></b><span class="ts-bar"><i style="width:<?= max(8, round($s['n'] / max(1, $withProviders[0]['n']) * 100)) ?>%"></i></span><em><?= (int)$s['n'] ?></em></a>
        <?php endforeach; ?>
      </div>
    </div>
    <div>
      <div class="section-head"><div><h2>Popular cities</h2></div></div>
      <div class="city-chips">
        <?php foreach ($cities as $c): ?><a href="<?= url('search.php?city=' . $c['id']) ?>"><b><?= e($c['name']) ?><?= $c['state_code'] ? ', ' . e($c['state_code']) : '' ?></b><span><?= (int)$c['n'] ?></span></a><?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="section-head" style="margin-top:56px"><div><h2>All states A–Z</h2></div></div>
  <div class="state-grid">
    <?php foreach ($states as $s): ?>
      <?php if ($s['n'] > 0): ?><a class="state-link" href="<?= $stateUrl($s) ?>"><?= e($s['name']) ?> <span><?= (int)$s['n'] ?></span></a>
      <?php else: ?><span class="state-link off"><?= e($s['name']) ?> <span>0</span></span><?php endif; ?>
    <?php endforeach; ?>
  </div>
  <div class="med-disclaimer" style="margin-top:28px"><i class="fa-solid fa-circle-info"></i> Don't see a provider near you? Many providers offer telehealth consultations — <a href="<?= url('search.php?telehealth=1') ?>">browse telehealth providers</a>.</div>
</div>

<link rel="stylesheet" href="<?= url('assets/vendor/leaflet/leaflet.css') ?>">
<script src="<?= url('assets/vendor/leaflet/leaflet.js') ?>"></script>
<script>
(function(){
  if (!window.L) return;
  var ST = <?= json_encode($mapStates, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>, CT = <?= json_encode(array_values($mapCities), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;
  var max = Math.max.apply(null, Object.keys(ST).map(function(k){ return ST[k].n; }).concat([1]));
  var map = L.map('usMap', {scrollWheelZoom: false, zoomSnap: .25, attributionControl: true}).setView([38.5, -96.5], window.innerWidth < 700 ? 3 : 4.25);
  L.tileLayer('https://{s}.basemaps.cartocdn.com/light_nolabels/{z}/{x}/{y}{r}.png', {attribution: '&copy; OpenStreetMap &copy; CARTO', maxZoom: 10}).addTo(map);
  function color(n){ if (!n) return '#f1f5f9'; var t = n / max; return t > .66 ? '#0e5c63' : t > .4 ? '#4fa9a8' : t > .15 ? '#9fd4cf' : '#d7eeec'; }
  var tip = document.getElementById('mapTip');
  function show(e, html){ tip.innerHTML = html; tip.hidden = false; var r = document.getElementById('usMap').getBoundingClientRect(); tip.style.left = (e.originalEvent.clientX - r.left + 14) + 'px'; tip.style.top = (e.originalEvent.clientY - r.top + 14) + 'px'; }
  fetch('<?= url('assets/data/us-states.json') ?>').then(function(r){ return r.json(); }).then(function(geo){
    var layer = L.geoJSON(geo, {
      style: function(f){ var s = ST[f.properties.name] || {n: 0}; return {fillColor: color(s.n), weight: 1, color: '#fff', fillOpacity: .92}; },
      onEachFeature: function(f, l){
        var s = ST[f.properties.name] || {n: 0};
        l.on('mouseover', function(e){ l.setStyle({weight: 2.5, color: '#f26b3a'}); l.bringToFront(); show(e, '<b>' + f.properties.name + '</b><span>' + s.n + ' provider' + (s.n === 1 ? '' : 's') + '</span>'); });
        l.on('mousemove', function(e){ show(e, tip.innerHTML); });
        l.on('mouseout', function(){ layer.resetStyle(l); tip.hidden = true; });
        l.on('click', function(){ if (s.n && s.url) location.href = s.url; });
      }
    }).addTo(map);
    CT.forEach(function(c){
      L.circleMarker([c.lat, c.lng], {radius: 5 + Math.min(10, c.n * 2), color: '#fff', weight: 2, fillColor: '#f26b3a', fillOpacity: .95})
        .addTo(map).bindTooltip(c.name + ' · ' + c.n, {direction: 'top'}).on('click', function(){ location.href = c.url; });
    });
  }).catch(function(){ document.getElementById('usMap').classList.add('map-off'); });
})();
</script>
<?php require 'includes/footer.php'; ?>
