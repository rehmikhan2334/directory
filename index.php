<?php
// Homepage: saara content admin > Homepage Builder se aata hai
require 'includes/init.php';
require 'includes/search_query.php';

$hp = homepage_config();
$hero = $hp['hero'];
$S = $hp['sections'];
$active = "u.role='member' AND u.status='active'";
$allCities = db_all("SELECT * FROM cities ORDER BY name");
$stats = [
    'listings' => (int)db_val("SELECT COUNT(*) FROM users WHERE role='member' AND status='active'"),
    'cats'     => (int)db_val("SELECT COUNT(*) FROM categories"),
    'reviews'  => (int)db_val("SELECT COUNT(*) FROM reviews WHERE status='approved'"),
    'cities'   => (int)db_val("SELECT COUNT(*) FROM cities"),
];
$lim = fn($k) => max(1, (int)($S[$k]['limit'] ?? 6));

$pageTitle = '';
$metaDesc = setting('meta_description', setting('site_tagline'));
require 'includes/header.php';

/** Section heading helper */
function sec_head($s, $link = '', $linkText = '', $center = false)
{
    if ($s['title'] === '' && $s['eyebrow'] === '') return;
    echo '<div class="section-head"' . ($center ? ' style="justify-content:center;text-align:center"' : '') . '><div>';
    if ($s['eyebrow'] !== '') echo '<span class="eyebrow">' . e($s['eyebrow']) . '</span>';
    if ($s['title'] !== '') echo '<h2>' . e($s['title']) . '</h2>';
    if ($s['subtitle'] !== '') echo '<p>' . e($s['subtitle']) . '</p>';
    echo '</div>';
    if ($link && !$center) echo '<a class="link-arrow" href="' . url($link) . '">' . e($linkText) . ' <i class="fa-solid fa-arrow-right"></i></a>';
    echo '</div>';
}

// ---------------- HERO ----------------
if ($hero['enabled']):
    $title = e($hero['title']);
    if ($hero['highlight'] !== '' && stripos($hero['title'], $hero['highlight']) !== false) {
        $title = str_ireplace(e($hero['highlight']), '<span>' . e($hero['highlight']) . '</span>', $title);
    }
?>
<section class="hero <?= $hero['layout'] === 'split' ? 'hero-split' : '' ?>" style="--overlay:<?= (int)$hero['overlay'] / 100 ?>">
  <?php if ($hero['bg_image']): ?><div class="hero-bg" style="background-image:url('<?= img_url($hero['bg_image']) ?>')"></div><?php endif; ?>
  <?php if ($hero['layout'] === 'split' && $hero['side_image']): ?><div class="hero-photo"><img src="<?= img_url($hero['side_image']) ?>" alt=""></div><?php endif; ?>
  <div class="container">
    <?php if ($hero['badge'] !== ''): ?><div class="hero-badge"><i class="fa-solid fa-bolt"></i> <?= e(str_replace('{count}', number_format($stats['listings']), $hero['badge'])) ?></div><?php endif; ?>
    <h1><?= $title ?></h1>
    <?php if ($hero['subtitle'] !== ''): ?><p class="hero-sub"><?= e($hero['subtitle']) ?></p><?php endif; ?>
    <?php if ($hero['show_search']): ?>
    <form class="search-box" action="<?= url('search.php') ?>" method="get">
      <div class="search-field"><i class="fa-solid fa-magnifying-glass"></i><input type="text" name="q" placeholder="Condition, treatment or provider name" autocomplete="off" data-suggest="q" aria-label="Condition, treatment or provider"></div>
      <div class="search-field"><i class="fa-solid fa-notes-medical"></i>
        <select name="treatment" aria-label="Condition treated"><option value="">Any condition</option>
          <?php foreach (db_all("SELECT name, slug FROM treatments ORDER BY sort_order, name") as $t): ?><option value="<?= e($t['slug']) ?>"><?= e($t['name']) ?></option><?php endforeach; ?>
        </select></div>
      <div class="search-field"><i class="fa-solid fa-location-dot"></i><input type="text" name="loc" placeholder="City, state or ZIP" autocomplete="off" data-suggest="loc" aria-label="City, state or ZIP"></div>
      <button class="btn btn-lg" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
    </form>
    <?php endif; ?>
    <?php if ($hero['btn1_text'] || $hero['btn2_text']): ?>
      <div class="cta-actions" style="margin-top:24px">
        <?php if ($hero['btn1_text']): ?><a class="btn btn-lg" href="<?= e(link_url($hero['btn1_link'] ?: 'plans.php')) ?>"><?= e($hero['btn1_text']) ?></a><?php endif; ?>
        <?php if ($hero['btn2_text']): ?><a class="btn btn-lg btn-ghost" href="<?= e(link_url($hero['btn2_link'] ?: 'search.php')) ?>"><?= e($hero['btn2_text']) ?></a><?php endif; ?>
      </div>
    <?php endif; ?>
    <?php if ($hero['show_popular']): ?>
    <div class="popular">
      <span>Popular:</span>
      <?php foreach (db_all("SELECT * FROM categories WHERE parent_id IS NOT NULL ORDER BY id LIMIT 5") as $c): ?><a href="<?= url('search.php?category=' . $c['id']) ?>"><?= e($c['name']) ?></a><?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php if ($hero['show_stats']): ?>
    <div class="hero-stats">
      <div><b><?= number_format($stats['listings']) ?>+</b><span>Businesses</span></div>
      <div><b><?= number_format($stats['cats']) ?></b><span>Categories</span></div>
      <div><b><?= number_format($stats['reviews']) ?>+</b><span>Verified Reviews</span></div>
      <div><b><?= number_format($stats['cities']) ?></b><span>Cities</span></div>
    </div>
    <?php endif; ?>
  </div>
</section>
<?php endif;

// Top banner ad (Banner Ads > home_top)
if ($ad = show_ad('home_top')) echo '<div class="container" style="margin-top:32px">' . $ad . '</div>';

// ---------------- SECTIONS (admin order) ----------------
$alt = false;
foreach ($S as $key => $s):
    if (empty($s['enabled'])) continue;
    ob_start();
    switch ($key):
        case 'trust':
            if (empty($s['items'])) break; ?>
            <div class="trust-bar">
              <?php foreach ($s['items'] as $it): ?>
                <div class="trust-item"><i class="<?= e($it['icon']) ?>"></i><div><b><?= e(str_replace('{count}', number_format($stats['listings']), $it['title'])) ?></b><span><?= e($it['text']) ?></span></div></div>
              <?php endforeach; ?>
            </div>
            <?php break;

        case 'providers': ?>
            <div class="providers-block">
              <div>
                <?php if ($s['eyebrow'] !== ''): ?><span class="eyebrow"><?= e($s['eyebrow']) ?></span><?php endif; ?>
                <h2><?= e($s['title']) ?></h2>
                <p class="muted" style="font-size:17px"><?= e($s['subtitle']) ?></p>
                <ul class="check-list">
                  <?php foreach (array_filter(array_map('trim', explode("\n", (string)$s['bullets']))) as $b): ?><li><i class="fa-solid fa-circle-check"></i> <?= e($b) ?></li><?php endforeach; ?>
                </ul>
                <?php if ($s['btn_text']): ?><a class="btn btn-lg" href="<?= e(link_url($s['btn_link'] ?: 'plans.php')) ?>"><?= e($s['btn_text']) ?> <i class="fa-solid fa-arrow-right"></i></a><?php endif; ?>
              </div>
              <?php if ($s['image']): ?><div class="providers-img"><img src="<?= img_url($s['image']) ?>" alt="" loading="lazy"></div><?php endif; ?>
            </div>
            <?php break;

        case 'categories':
            $rows = db_all("SELECT c.*, (SELECT COUNT(DISTINCT mc.user_id) FROM member_categories mc JOIN categories cc ON cc.id = mc.category_id
                    WHERE cc.id = c.id OR cc.parent_id = c.id) AS total FROM categories c WHERE c.parent_id IS NULL ORDER BY total DESC, c.name LIMIT ?", [$lim($key)]);
            if (!$rows) break;
            sec_head($s, 'search.php', 'View all'); ?>
            <div class="slider" data-slider>
              <button class="slide-btn prev" type="button" aria-label="Previous"><i class="fa-solid fa-chevron-left"></i></button>
              <div class="slider-track cat-track">
              <?php foreach ($rows as $c): ?>
                <a class="cat-photo" href="<?= url('search.php?category=' . $c['id']) ?>">
                  <img src="<?= img_url($c['image'] ?? '') ?>" alt="<?= e($c['name']) ?>" loading="lazy">
                  <div class="cp-body"><div><h3><?= e($c['name']) ?></h3><span><?= (int)$c['total'] ?> provider<?= (int)$c['total'] === 1 ? '' : 's' ?></span></div><span class="cp-go"><i class="fa-solid fa-arrow-right"></i></span></div>
                </a>
              <?php endforeach; ?>
              </div>
              <button class="slide-btn next" type="button" aria-label="Next"><i class="fa-solid fa-chevron-right"></i></button>
            </div>
            <?php break;

        case 'featured':
            $rows = db_all(member_select_sql() . " WHERE $active AND (pl.featured = 1 OR p.verified = 1) ORDER BY pl.featured DESC, RAND() LIMIT ?", [$lim($key)]);
            if (!$rows) break;
            sec_head($s, 'search.php', 'View all providers'); ?>
            <div class="grid grid-4"><?php foreach ($rows as $m) include 'includes/pro_card.php'; ?></div>
            <?php break;

        case 'how':
            if (empty($s['steps'])) break;
            sec_head($s, '', '', true); ?>
            <div class="grid grid-<?= min(4, count($s['steps'])) ?> steps">
              <?php foreach ($s['steps'] as $i => $st): ?>
                <div class="step"><div class="step-icon"><i class="<?= e($st['icon']) ?>"></i></div><div><h3><?= e($st['title']) ?></h3><p class="muted"><?= e($st['text']) ?></p></div>
                  <?php if ($i < count($s['steps']) - 1): ?><i class="fa-solid fa-arrow-right-long step-arrow"></i><?php endif; ?></div>
              <?php endforeach; ?>
            </div>
            <?php break;

        case 'cities':
            $rows = db_all("SELECT c.*, (SELECT COUNT(*) FROM member_profiles p JOIN users u ON u.id = p.user_id WHERE p.city_id = c.id AND u.status='active') AS total
                            FROM cities c ORDER BY total DESC, c.name LIMIT ?", [$lim($key)]);
            if (!$rows) break;
            sec_head($s); ?>
            <div class="grid grid-cities">
              <?php foreach ($rows as $c): ?>
                <a class="city-tile" href="<?= url('search.php?city=' . $c['id']) ?>"><img src="https://picsum.photos/seed/city-<?= e($c['slug']) ?>/800/600" alt="<?= e($c['name']) ?>" loading="lazy"><div><h3><?= e($c['name']) ?></h3><span><?= (int)$c['total'] ?> provider<?= (int)$c['total'] === 1 ? '' : 's' ?><?= $c['state_code'] ? ' · ' . e($c['state_code']) : '' ?></span></div></a>
              <?php endforeach; ?>
            </div>
            <?php break;

        case 'ad':
            $ad = show_ad('home_middle');
            if (!$ad) break;
            sec_head($s);
            echo $ad;
            break;

        case 'events':
        case 'deals':
        case 'blog':
            $type = ['events' => 'event', 'deals' => 'coupon', 'blog' => 'blog'][$key];
            $rows = db_all("SELECT p.*, mp.company FROM posts p JOIN users u ON u.id = p.user_id LEFT JOIN member_profiles mp ON mp.user_id = p.user_id
                            WHERE p.type = ? AND p.status = 'published' AND u.status = 'active'
                            ORDER BY " . ($type === 'event' ? 'p.event_date' : 'p.id DESC') . " LIMIT ?", [$type, $lim($key)]);
            if (!$rows) break;
            sec_head($s, 'posts.php?type=' . $type, 'View all'); ?>
            <div class="grid grid-<?= min(4, max(2, count($rows))) ?>"><?php foreach ($rows as $p) include 'includes/post_card.php'; ?></div>
            <?php break;

        case 'testimonials':
            $rows = db_all("SELECT r.*, mp.company, mp.slug FROM reviews r JOIN member_profiles mp ON mp.user_id = r.member_id
                            WHERE r.status = 'approved' AND r.rating >= 4 AND CHAR_LENGTH(r.comment) > 25 ORDER BY r.id DESC LIMIT ?", [$lim($key)]);
            if (!$rows) break;
            sec_head($s, '', '', true); ?>
            <div class="slider" data-slider>
              <button class="slide-btn prev" type="button" aria-label="Previous"><i class="fa-solid fa-chevron-left"></i></button>
              <div class="slider-track">
              <?php foreach ($rows as $r): ?>
                <div class="quote-card"><?= stars($r['rating']) ?><p>"<?= e($r['comment']) ?>"</p>
                  <div class="quote-who"><div class="avatar"><?= e(mb_substr($r['name'], 0, 1)) ?></div><div><b style="color:var(--ink)"><?= e($r['name']) ?></b> <?php if (!empty($r['is_demo'])): ?><span class="badge-demo">Demo review</span><?php endif; ?><br><span class="muted small">on <a href="<?= url('profile.php?slug=' . urlencode($r['slug'])) ?>"><?= e($r['company']) ?></a></span></div></div>
                </div>
              <?php endforeach; ?>
              </div>
              <button class="slide-btn next" type="button" aria-label="Next"><i class="fa-solid fa-chevron-right"></i></button>
            </div>
            <?php break;

        case 'cta': ?>
            <div class="cta">
              <div class="cta-left"><div class="cta-icon"><i class="fa-regular fa-compass"></i></div><div><h2><?= e($s['title']) ?></h2><p><?= e($s['subtitle']) ?></p></div></div>
              <div class="cta-actions">
                <?php if ($s['btn1_text']): ?><a class="btn btn-lg btn-white" href="<?= e(link_url($s['btn1_link'])) ?>"><?= e($s['btn1_text']) ?></a><?php endif; ?>
                <?php if ($s['btn2_text']): ?><a class="btn btn-lg btn-ghost" href="<?= e(link_url($s['btn2_link'])) ?>"><?= e($s['btn2_text']) ?></a><?php endif; ?>
              </div>
            </div>
            <?php break;

        case 'recent':
            $rows = db_all(member_select_sql() . " WHERE $active ORDER BY u.id DESC LIMIT ?", [$lim($key)]);
            if (!$rows) break;
            sec_head($s); ?>
            <div class="grid grid-4"><?php foreach ($rows as $m) include 'includes/member_card.php'; ?></div>
            <?php break;
    endswitch;
    $html = trim(ob_get_clean());
    if ($html === '') continue;
    $cls = in_array($key, ['cta', 'ad'], true) ? 'section-sm' : ($key === 'trust' ? 'section-trust' : 'section' . ($alt ? ' section-white' : ''));
    if ($cls !== 'section-sm') $alt = !$alt;
    echo '<section class="' . $cls . '" id="sec-' . $key . '"><div class="container">' . $html . '</div></section>';
endforeach;

?>
<script>
document.querySelectorAll('[data-slider]').forEach(function(sl){
  var tr = sl.querySelector('.slider-track');
  sl.querySelector('.prev').onclick = function(){ tr.scrollBy({left: -tr.clientWidth * 0.9, behavior: 'smooth'}); };
  sl.querySelector('.next').onclick = function(){ tr.scrollBy({left: tr.clientWidth * 0.9, behavior: 'smooth'}); };
});
</script>
<?php require 'includes/footer.php';
