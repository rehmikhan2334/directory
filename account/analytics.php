<?php
// Listing analytics: profile views + enquiries over time, review summary, completeness
require '_init.php';
$id = (int)$me['id'];
$days = in_array((int)get('days'), [7, 30, 90], true) ? (int)get('days') : 30;
$rows = db_all("SELECT day, views, enquiries FROM profile_stats WHERE member_id = ? AND day > DATE_SUB(CURDATE(), INTERVAL ? DAY) ORDER BY day", [$id, $days]);
$byDay = [];
foreach ($rows as $r) $byDay[$r['day']] = $r;
$labels = $views = $enq = [];
for ($i = $days - 1; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i day"));
    $labels[] = date('M j', strtotime($d));
    $views[] = (int)($byDay[$d]['views'] ?? 0);
    $enq[] = (int)($byDay[$d]['enquiries'] ?? 0);
}
$prev = db_one("SELECT COALESCE(SUM(views),0) v, COALESCE(SUM(enquiries),0) e FROM profile_stats WHERE member_id = ? AND day <= DATE_SUB(CURDATE(), INTERVAL ? DAY) AND day > DATE_SUB(CURDATE(), INTERVAL ? DAY)", [$id, $days, $days * 2]);
$tv = array_sum($views); $te = array_sum($enq);
$delta = fn($now, $before) => $before > 0 ? round(($now - $before) / $before * 100) : null;
$rev = db_one("SELECT COUNT(*) n, AVG(rating) a FROM reviews WHERE member_id = ? AND status = 'approved'", [$id]);
$fav = (int)db_val("SELECT COUNT(*) FROM favorites WHERE member_id = ?", [$id]);
$checks = [
    ['Logo / profile photo', !empty($myProfile['logo']), 'listing.php?section=photo'],
    ['Cover photo', !empty($myProfile['cover']), 'listing.php?section=photo'],
    ['Tagline', !empty($myProfile['tagline']), 'listing.php?section=basic'],
    ['About (150+ characters)', mb_strlen((string)($myProfile['about'] ?? '')) >= 150, 'listing.php?section=about'],
    ['Phone', !empty($myProfile['phone']), 'listing.php?section=basic'],
    ['City, state & ZIP', !empty($myProfile['city_id']) && !empty($myProfile['zip']), 'listing.php?section=location'],
    ['Conditions treated', (bool)db_val("SELECT COUNT(*) FROM member_treatments WHERE user_id = ?", [$id]), 'listing.php?section=care'],
    ['Services offered', (bool)db_val("SELECT COUNT(*) FROM member_categories mc JOIN categories c ON c.id = mc.category_id WHERE mc.user_id = ? AND c.parent_id IS NOT NULL", [$id]), 'listing.php?section=categories'],
    ['Map location', $myProfile['lat'] !== null, 'listing.php?section=location'],
    ['Opening hours', !empty($myProfile['hours']), 'listing.php?section=hours'],
    ['Verified badge', !empty($myProfile['verified']), 'verify.php'],
];
$done = count(array_filter($checks, fn($c) => $c[1]));
$pct = (int)round($done / count($checks) * 100);
$pageTitle = 'Listing Analytics';
$pageIcon = 'fa-solid fa-chart-line';
require '../includes/account_header.php';
?>
<div class="an-top">
  <div class="vt"><?php foreach ([7, 30, 90] as $d): ?><a class="<?= $d === $days ? 'active' : '' ?>" href="?days=<?= $d ?>"><?= $d ?> days</a><?php endforeach; ?></div>
</div>
<div class="grid grid-4 stats">
  <?php foreach ([['fa-regular fa-eye', $tv, 'Profile views', $delta($tv, (int)$prev['v'])], ['fa-solid fa-inbox', $te, 'Enquiries', $delta($te, (int)$prev['e'])],
                  ['fa-regular fa-heart', $fav, 'Saved by patients', null], ['fa-solid fa-star', $rev['n'] ? number_format((float)$rev['a'], 1) . ' ★' : '—', ($rev['n'] ?: 0) . ' reviews', null]] as [$ic, $v, $l, $dl]): ?>
    <div class="card stat"><div class="stat-icon"><i class="<?= $ic ?>"></i></div><div><b><?= $v ?></b><span><?= $l ?><?php if ($dl !== null): ?> <em class="delta <?= $dl >= 0 ? 'up' : 'down' ?>"><?= $dl >= 0 ? '▲' : '▼' ?> <?= abs($dl) ?>%</em><?php endif; ?></span></div></div>
  <?php endforeach; ?>
</div>
<div class="panel">
  <div class="panel-head"><h2>Views &amp; enquiries — last <?= $days ?> days</h2><span class="muted small">Conversion: <?= $tv ? round($te / $tv * 100, 1) : 0 ?>% of views became enquiries</span></div>
  <div class="panel-body"><canvas id="anChart" height="110" aria-label="Views and enquiries chart"></canvas></div>
</div>
<div class="grid grid-2">
  <div class="panel" style="margin:0">
    <div class="panel-head"><h2>Profile completeness</h2><b style="color:var(--primary)"><?= $pct ?>%</b></div>
    <div class="panel-body">
      <div class="progress"><span style="width:<?= $pct ?>%"></span></div>
      <ul class="check-todo">
        <?php foreach ($checks as [$l, $ok, $link]): ?><li class="<?= $ok ? 'ok' : '' ?>"><i class="fa-solid <?= $ok ? 'fa-circle-check' : 'fa-circle' ?>"></i> <?= e($l) ?><?php if (!$ok): ?> <a href="<?= $link ?>">Add</a><?php endif; ?></li><?php endforeach; ?>
      </ul>
    </div>
  </div>
  <div class="panel" style="margin:0">
    <div class="panel-head"><h2>Tips</h2></div>
    <div class="panel-body">
      <ul class="check-list">
        <li><i class="fa-solid fa-lightbulb"></i> Complete profiles with photos and services usually get more enquiries.</li>
        <li><i class="fa-solid fa-lightbulb"></i> Reply to enquiries quickly — patients often contact several providers.</li>
        <li><i class="fa-solid fa-lightbulb"></i> Reply professionally to reviews; never include patient health details.</li>
        <li><i class="fa-solid fa-lightbulb"></i> Apply for verification so patients can see your licence was reviewed.</li>
      </ul>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
if (window.Chart) new Chart(document.getElementById('anChart'), {type: 'line', data: {labels: <?= json_encode($labels) ?>, datasets: [
  {label: 'Profile views', data: <?= json_encode($views) ?>, borderColor: '#0E5C63', backgroundColor: 'rgba(14,92,99,.12)', fill: true, tension: .35, pointRadius: 0},
  {label: 'Enquiries', data: <?= json_encode($enq) ?>, borderColor: '#F26B3A', backgroundColor: 'rgba(242,107,58,.15)', fill: true, tension: .35, pointRadius: 0, yAxisID: 'y1'}]},
  options: {interaction: {mode: 'index', intersect: false}, plugins: {legend: {position: 'bottom'}}, scales: {y: {beginAtZero: true, ticks: {precision: 0}}, y1: {beginAtZero: true, position: 'right', grid: {drawOnChartArea: false}, ticks: {precision: 0}}, x: {grid: {display: false}, ticks: {maxTicksLimit: 8}}}}});
</script>
<?php require '../includes/account_footer.php'; ?>
