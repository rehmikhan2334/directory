<?php
require '_init.php';

$months = [];
for ($i = 11; $i >= 0; $i--) $months[date('Y-m', strtotime("first day of -$i month"))] = 0;
$series = function ($sql) use ($months) {
    $out = $months;
    foreach (db_all($sql) as $r) if (isset($out[$r['ym']])) $out[$r['ym']] = (float)$r['v'];
    return array_values($out);
};
$from = array_key_first($months) . '-01';
$revenue = $series("SELECT DATE_FORMAT(paid_at,'%Y-%m') ym, SUM(amount) v FROM invoices WHERE status='paid' AND paid_at >= '$from' GROUP BY ym");
$signups = $series("SELECT DATE_FORMAT(created_at,'%Y-%m') ym, COUNT(*) v FROM users WHERE role='member' AND created_at >= '$from' GROUP BY ym");
$leads   = $series("SELECT DATE_FORMAT(created_at,'%Y-%m') ym, COUNT(*) v FROM leads WHERE created_at >= '$from' GROUP BY ym");
$reviews = $series("SELECT DATE_FORMAT(created_at,'%Y-%m') ym, COUNT(*) v FROM reviews WHERE created_at >= '$from' GROUP BY ym");
$labels = array_map(fn($m) => date('M y', strtotime($m . '-01')), array_keys($months));

$byPlan = db_all("SELECT pl.name, COUNT(u.id) AS total FROM plans pl LEFT JOIN users u ON u.plan_id = pl.id AND u.role='member' GROUP BY pl.id ORDER BY pl.sort_order");
$topCats = db_all("SELECT c.name, COUNT(DISTINCT mc.user_id) total FROM categories c JOIN member_categories mc ON mc.category_id = c.id
                   WHERE c.parent_id IS NULL GROUP BY c.id ORDER BY total DESC LIMIT 8");
$topViews = db_all("SELECT p.company, p.slug, p.views, p.logo FROM member_profiles p JOIN users u ON u.id = p.user_id WHERE u.role='member' ORDER BY p.views DESC LIMIT 8");
$topRated = db_all("SELECT p.company, p.slug, p.logo, AVG(r.rating) avg_r, COUNT(r.id) cnt FROM reviews r JOIN member_profiles p ON p.user_id = r.member_id
                    WHERE r.status='approved' GROUP BY r.member_id HAVING cnt >= 2 ORDER BY avg_r DESC, cnt DESC LIMIT 8");
$topAds = db_all("SELECT title, impressions, clicks FROM ads ORDER BY clicks DESC LIMIT 5");

$kpi = [
    ['fa-solid fa-sack-dollar', money(array_sum($revenue)), 'Revenue (12 months)'],
    ['fa-solid fa-calendar-check', money(end($revenue)), 'Revenue this month'],
    ['fa-solid fa-user-plus', (int)array_sum($signups), 'New members (12 months)'],
    ['fa-solid fa-inbox', (int)array_sum($leads), 'Leads (12 months)'],
];

$pageTitle = 'Reports & Analytics';
require '../includes/dash_header.php';
?>
<div class="grid grid-4 stats">
  <?php foreach ($kpi as [$icon, $val, $label]): ?>
    <div class="card stat"><div class="stat-icon"><i class="<?= $icon ?>"></i></div><div><b><?= e($val) ?></b><span><?= e($label) ?></span></div></div>
  <?php endforeach; ?>
</div>

<div class="grid grid-2-1">
  <div class="card"><h2 class="card-title"><i class="fa-solid fa-chart-line"></i> Revenue (last 12 months)</h2><div class="chart-box"><canvas id="cRevenue"></canvas></div></div>
  <div class="card"><h2 class="card-title"><i class="fa-solid fa-chart-pie"></i> Members by plan</h2><div class="chart-box"><canvas id="cPlans"></canvas></div></div>
</div>
<div class="grid grid-2" style="margin-top:24px">
  <div class="card"><h2 class="card-title"><i class="fa-solid fa-user-plus"></i> New members</h2><div class="chart-box sm"><canvas id="cSignups"></canvas></div></div>
  <div class="card"><h2 class="card-title"><i class="fa-solid fa-inbox"></i> Leads & reviews</h2><div class="chart-box sm"><canvas id="cLeads"></canvas></div></div>
</div>
<div class="grid grid-3" style="margin-top:24px">
  <div class="card"><h2 class="card-title"><i class="fa-solid fa-eye"></i> Most viewed</h2>
    <?php foreach ($topViews as $t): ?><div class="row-item"><img src="<?= img_url($t['logo']) ?>" style="width:32px !important;height:32px !important;max-width:32px !important;border-radius:8px" alt=""><a href="<?= url('profile.php?slug=' . urlencode($t['slug'])) ?>" target="_blank"><?= e($t['company']) ?></a><b style="margin-left:auto"><?= number_format($t['views']) ?></b></div><?php endforeach; ?>
  </div>
  <div class="card"><h2 class="card-title"><i class="fa-solid fa-star"></i> Top rated</h2>
    <?php foreach ($topRated as $t): ?><div class="row-item"><img src="<?= img_url($t['logo']) ?>" style="width:32px !important;height:32px !important;max-width:32px !important;border-radius:8px" alt=""><a href="<?= url('profile.php?slug=' . urlencode($t['slug'])) ?>" target="_blank"><?= e($t['company']) ?></a><b style="margin-left:auto"><i class="fa-solid fa-star" style="color:var(--star)"></i> <?= number_format($t['avg_r'], 1) ?></b></div><?php endforeach; ?>
  </div>
  <div class="card"><h2 class="card-title"><i class="fa-solid fa-folder-tree"></i> Top categories</h2><div class="chart-box sm"><canvas id="cCats"></canvas></div></div>
</div>
<?php if ($topAds): ?>
<div class="card table-wrap" style="margin-top:24px"><h2 class="card-title"><i class="fa-solid fa-rectangle-ad"></i> Banner ad performance</h2>
  <table class="table"><tr><th>Ad</th><th>Impressions</th><th>Clicks</th><th>CTR</th></tr>
  <?php foreach ($topAds as $a): ?><tr><td><?= e($a['title']) ?></td><td><?= number_format($a['impressions']) ?></td><td><?= number_format($a['clicks']) ?></td><td><?= $a['impressions'] ? number_format($a['clicks'] / $a['impressions'] * 100, 2) : 0 ?>%</td></tr><?php endforeach; ?>
  </table></div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const P = getComputedStyle(document.documentElement).getPropertyValue('--primary').trim() || '#4f46e5';
const L = <?= json_encode($labels) ?>;
Chart.defaults.font.family = 'Inter, system-ui, sans-serif';
Chart.defaults.plugins.legend.labels.usePointStyle = true;
const opt = {responsive:true, maintainAspectRatio:false, plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true, grid:{color:'#f1f5f9'}}, x:{grid:{display:false}}}};
new Chart(cRevenue, {type:'line', data:{labels:L, datasets:[{data:<?= json_encode($revenue) ?>, borderColor:P, backgroundColor:P+'22', fill:true, tension:.35, pointRadius:3}]}, options:opt});
new Chart(cSignups, {type:'bar', data:{labels:L, datasets:[{data:<?= json_encode($signups) ?>, backgroundColor:P, borderRadius:6}]}, options:opt});
new Chart(cLeads, {type:'line', data:{labels:L, datasets:[{label:'Leads', data:<?= json_encode($leads) ?>, borderColor:'#10b981', tension:.35},{label:'Reviews', data:<?= json_encode($reviews) ?>, borderColor:'#f59e0b', tension:.35}]}, options:{...opt, plugins:{legend:{display:true, position:'bottom'}}}});
new Chart(cPlans, {type:'doughnut', data:{labels:<?= json_encode(array_column($byPlan, 'name')) ?>, datasets:[{data:<?= json_encode(array_map('intval', array_column($byPlan, 'total'))) ?>, backgroundColor:['#cbd5e1',P,'#f59e0b','#10b981','#ec4899']}]}, options:{responsive:true, maintainAspectRatio:false, cutout:'65%', plugins:{legend:{position:'bottom'}}}});
new Chart(cCats, {type:'bar', data:{labels:<?= json_encode(array_column($topCats, 'name')) ?>, datasets:[{data:<?= json_encode(array_map('intval', array_column($topCats, 'total'))) ?>, backgroundColor:P, borderRadius:6}]}, options:{...opt, indexAxis:'y'}});
</script>
<?php require '../includes/dash_footer.php'; ?>
