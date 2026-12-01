<?php
// Homepage: all content comes from Admin > Homepage Builder
require 'includes/init.php';
require_once 'includes/search_query.php';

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
    if ($center) {
        echo '<div class="ka-head center"><h2><span class="ka-line"></span>' . e($s['title']) . '<span class="ka-line"></span></h2>';
        if ($s['subtitle'] !== '') echo '<p>' . e($s['subtitle']) . '</p>';
        echo '</div>';
        return;
    }
    echo '<div class="ka-head"><div>';
    if ($s['eyebrow'] !== '') echo '<span class="eyebrow">' . e($s['eyebrow']) . '</span>';
    echo '<h2>' . e($s['title']) . '</h2>';
    if ($s['subtitle'] !== '') echo '<p>' . e($s['subtitle']) . '</p>';
    echo '</div>';
    if ($link) echo '<a class="ka-more" href="' . url($link) . '">' . e($linkText) . ' <i class="fa-solid fa-chevron-right"></i></a>';
    echo '</div>';
}

// ---------------- HERO ----------------
if ($hero['enabled']):
    $title = e($hero['title']);
    if ($hero['highlight'] !== '' && stripos($hero['title'], $hero['highlight']) !== false) {
        $title = str_ireplace(e($hero['highlight']), '<span>' . e($hero['highlight']) . '</span>', $title);
    }
?>
<?php if ($hero['layout'] === 'clinic'):
    $heroImg = $hero['side_image'] ?: stock_img(7579831, 1400);
    $heroCats = db_all("SELECT id, name, icon FROM categories WHERE parent_id IS NULL ORDER BY name"); ?>
<section class="ka-hero">
  <div class="ka-hero-bg">
    <div class="ka-hero-img" style="background-image:url('<?= e(img_url($heroImg)) ?>')" role="img" aria-label="A clinician talking with a patient"></div>
    <div class="ka-hero-shade" aria-hidden="true"></div>
  </div>
  <div class="container ka-hero-inner">
    <div class="ka-hero-copy">
      <h1 class="reveal"><?= $title ?></h1>
      <?php if ($hero['subtitle'] !== ''): ?><p class="reveal"><?= e($hero['subtitle']) ?></p><?php endif; ?>
      <?php if ($hero['show_search']): ?>
      <form class="ka-search reveal" action="<?= url('search.php') ?>" method="get" role="search">
        <div class="ks-field ks-cat" data-ks-select>
          <i class="fa-solid fa-table-cells-large"></i>
          <span><b>All Categories</b>
            <select name="category" aria-label="Category"><option value="">Clinics, Coaches, Retreats…</option><?php foreach ($heroCats as $hc): ?><option value="<?= $hc['id'] ?>" data-icon="<?= e($hc['icon'] ?: 'fa-solid fa-stethoscope') ?>"><?= e($hc['name']) ?></option><?php endforeach; ?></select>
          </span>
        </div>
        <label class="ks-field ks-loc">
          <i class="fa-solid fa-location-dot"></i>
          <span><b>City or ZIP Code</b><input type="text" name="loc" placeholder="Search your area" autocomplete="off" data-suggest="loc" aria-label="City or ZIP code"></span>
          <button type="button" class="ks-clear" aria-label="Clear location" hidden><i class="fa-solid fa-xmark"></i></button>
        </label>
        <button class="btn" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
      </form>
      <?php endif; ?>
    </div>
  </div>
  <svg class="ka-hero-wave" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true"><path d="M0 90V52C240 8 520 0 760 30s500 52 680 10V90z" fill="var(--page-bg, #faf8f5)"/></svg>
</section>
<?php elseif ($hero['layout'] === 'studio'):
    $spot = db_one(member_select_sql() . " WHERE u.role = 'member' AND u.status = 'active' AND p.logo <> '' ORDER BY pl.featured DESC, p.verified DESC, u.id LIMIT 1");
    $spotTreat = $spot ? db_all("SELECT t.name FROM treatments t JOIN member_treatments mt ON mt.treatment_id = t.id WHERE mt.user_id = ? ORDER BY t.sort_order LIMIT 3", [(int)$spot['id']]) : [];
    $topStates = db_all("SELECT p.state_code, COUNT(*) n FROM member_profiles p JOIN users u ON u.id = p.user_id AND u.status = 'active' AND u.role = 'member' WHERE p.state_code <> '' GROUP BY p.state_code ORDER BY n DESC LIMIT 3");
    $popular = db_all("SELECT t.name, t.slug, COUNT(mt.user_id) n FROM treatments t JOIN member_treatments mt ON mt.treatment_id = t.id GROUP BY t.id ORDER BY n DESC LIMIT 4");
?>
<section class="hero-studio">
  <div class="hs-bg" aria-hidden="true"><span class="orb o1"></span><span class="orb o2"></span><span class="orb o3"></span><span class="hs-grid"></span></div>
  <div class="container hs-wrap">
    <div class="hs-copy">
      <?php if ($hero['badge'] !== ''): ?><div class="hs-badge reveal"><span class="pulse"></span> <?= e(str_replace('{count}', number_format($stats['listings']), $hero['badge'])) ?></div><?php endif; ?>
      <h1 class="reveal"><?= $title ?></h1>
      <?php if ($hero['subtitle'] !== ''): ?><p class="hs-sub reveal"><?= e($hero['subtitle']) ?></p><?php endif; ?>
      <?php if ($hero['show_search']): ?>
      <form class="hs-search reveal" action="<?= url('search.php') ?>" method="get" role="search">
        <div class="hs-field"><i class="fa-solid fa-magnifying-glass"></i><input type="text" name="q" placeholder="Try “PTSD care in Austin with telehealth”" autocomplete="off" data-suggest="q" aria-label="What are you looking for?"></div>
        <div class="hs-field hs-loc"><i class="fa-solid fa-location-dot"></i><input type="text" name="loc" placeholder="City, state or ZIP" autocomplete="off" data-suggest="loc" aria-label="Location"></div>
        <button class="btn btn-lg" type="submit"><span>Search</span> <i class="fa-solid fa-arrow-right"></i></button>
      </form>
      <?php endif; ?>
      <?php if ($popular): ?>
      <div class="hs-popular reveal"><span>Popular:</span><?php foreach ($popular as $pp): ?><a href="<?= url('search.php?treatment=' . urlencode($pp['slug'])) ?>"><?= e($pp['name']) ?></a><?php endforeach; ?></div>
      <?php endif; ?>
      <div class="hs-ctas reveal">
        <a class="link-light" href="<?= url($hero['btn1_link'] ?: 'search.php') ?>"><?= e($hero['btn1_text'] ?: 'Browse all providers') ?> <i class="fa-solid fa-arrow-right"></i></a>
        <a class="link-light muted-light" href="<?= url($hero['btn2_link'] ?: 'join.php') ?>"><?= e($hero['btn2_text'] ?: 'Are you a provider? List your practice') ?></a>
      </div>
    </div>
    <div class="hs-visual" aria-hidden="true">
      <div class="hs-map float-a">
        <svg viewBox="0 0 360 260" class="hs-map-svg"><defs><linearGradient id="mg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#E6F2F1"/><stop offset="1" stop-color="#d4ebe8"/></linearGradient></defs>
          <rect width="360" height="260" rx="22" fill="url(#mg)"/>
          <path d="M-10 190 C60 150 110 210 170 170 S280 120 380 150" stroke="#fff" stroke-width="14" fill="none" opacity=".9"/>
          <path d="M60 -10 C90 60 70 120 120 160 S160 240 150 280" stroke="#fff" stroke-width="9" fill="none" opacity=".8"/>
          <path d="M250 -10 C240 50 280 90 260 140 S300 220 330 270" stroke="#fff" stroke-width="7" fill="none" opacity=".7"/>
          <g transform="translate(-55 45)"><circle cx="205" cy="118" r="46" fill="#0E5C63" opacity=".08"/><circle cx="205" cy="118" r="26" fill="#0E5C63" opacity=".12"/>
          <g class="pin p1"><path d="M205 118c-11 0-19-8-19-18 0-14 19-30 19-30s19 16 19 30c0 10-8 18-19 18z" fill="#F26B3A"/><circle cx="205" cy="99" r="6" fill="#fff"/></g></g>
          <g class="pin p2"><path d="M98 160c-8 0-14-6-14-13 0-10 14-22 14-22s14 12 14 22c0 7-6 13-14 13z" fill="#0E5C63"/><circle cx="98" cy="146" r="4.5" fill="#fff"/></g>
          <g class="pin p3"><path d="M292 196c-8 0-14-6-14-13 0-10 14-22 14-22s14 12 14 22c0 7-6 13-14 13z" fill="#0E5C63"/><circle cx="292" cy="182" r="4.5" fill="#fff"/></g>
        </svg>
        <?php if ($topStates): ?><div class="hs-map-chip"><i class="fa-solid fa-location-crosshairs"></i> <?= implode(' · ', array_map(fn($r) => e($r['state_code']) . ' ' . (int)$r['n'], $topStates)) ?></div><?php endif; ?>
      </div>
      <?php if ($spot): ?>
      <a class="hs-card float-b" href="<?= url('profile.php?slug=' . urlencode($spot['slug'])) ?>" tabindex="-1">
        <img src="<?= img_url($spot['logo']) ?>" alt="" loading="lazy">
        <div><b><?= e($spot['company']) ?></b><span><i class="fa-solid fa-location-dot"></i> <?= e($spot['city_name']) ?><?= $spot['state_code'] ? ', ' . e($spot['state_code']) : '' ?></span>
          <?php if ($spot['review_count']): ?><span class="r"><i class="fa-solid fa-star"></i> <?= number_format((float)$spot['avg_rating'], 1) ?> · <?= (int)$spot['review_count'] ?> reviews</span><?php endif; ?></div>
        <?php if ($spotTreat): ?><div class="hs-tags"><?php foreach ($spotTreat as $st): ?><em><?= e($st['name']) ?></em><?php endforeach; ?></div><?php endif; ?>
      </a>
      <?php endif; ?>
      <div class="hs-chip c1 float-c"><i class="fa-solid fa-shield-halved"></i> Verification labels you can trust</div>
      <div class="hs-chip c2 float-a"><i class="fa-solid fa-video"></i> Filter by telehealth</div>
      <div class="hs-stat float-b"><b data-count="<?= (int)$stats['listings'] ?>"><?= (int)$stats['listings'] ?></b><span>providers</span><b data-count="<?= (int)$stats['reviews'] ?>"><?= (int)$stats['reviews'] ?></b><span>reviews</span></div>
    </div>
  </div>
</section>
<?php else: ?>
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
<?php endif; ?>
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
            <div class="ka-trust">
              <?php foreach ($s['items'] as $it): ?>
                <div class="kt-item"><i class="<?= e($it['icon']) ?>"></i><div><b><?= e(str_replace('{count}', number_format($stats['listings']), $it['title'])) ?></b><span><?= e($it['text']) ?></span></div></div>
              <?php endforeach; ?>
            </div>
            <?php break;

        case 'providers':
            $bul = array_filter(array_map('trim', explode("\n", (string)$s['bullets']))); ?>
            <div class="ka-grow">
              <div class="kg-copy">
                <h2><?= nl2br(e($s['title'])) ?></h2>
                <p><?= e($s['subtitle']) ?></p>
                <?php if ($s['btn_text']): ?><a class="btn" href="<?= e(link_url($s['btn_link'] ?: 'join.php')) ?>"><?= e($s['btn_text']) ?> <i class="fa-solid fa-arrow-right"></i></a><?php endif; ?>
              </div>
              <div class="kg-img"><?php if ($s['image']): ?><img src="<?= img_url($s['image']) ?>" alt="A healthcare provider" loading="lazy"><?php endif; ?></div>
              <ul class="kg-list"><?php foreach ($bul as $b): ?><li><i class="fa-solid fa-circle-check"></i> <?= e($b) ?></li><?php endforeach; ?></ul>
              <svg class="kg-leaf" viewBox="0 0 200 200" aria-hidden="true"><path d="M100 190C40 150 30 80 100 10c70 70 60 140 0 180z" fill="currentColor"/><path d="M100 190C70 140 20 120 5 70c60 0 95 40 95 120z" fill="currentColor" opacity=".6"/></svg>
            </div>
            <?php break;

        case 'categories':
            $rows = db_all("SELECT c.*, (SELECT COUNT(DISTINCT mc.user_id) FROM member_categories mc JOIN categories cc ON cc.id = mc.category_id
                    WHERE cc.id = c.id OR cc.parent_id = c.id) AS total FROM categories c WHERE c.parent_id IS NULL ORDER BY total DESC, c.name LIMIT ?", [$lim($key)]);
            if (!$rows) break;
            sec_head($s, 'categories.php', 'View all');
            $catIcons = ['clinic' => 'fa-solid fa-stethoscope', 'coach' => 'fa-solid fa-people-group', 'retreat' => 'fa-solid fa-spa', 'doula' => 'fa-solid fa-hand-holding-heart', 'therap' => 'fa-regular fa-comments']; ?>
            <div class="ka-cats">
              <?php foreach ($rows as $c):
                  $ic = 'fa-solid fa-notes-medical'; foreach ($catIcons as $k => $v) if (stripos($c['name'], $k) !== false) { $ic = $v; break; }
                  if (!empty($c['icon']) && $ic === 'fa-solid fa-notes-medical') $ic = $c['icon']; ?>
                <a class="kc-card" href="<?= url('search.php?category=' . $c['id']) ?>">
                  <span class="kc-img"><img src="<?= img_url($c['image'] ?? '') ?>" alt="" loading="lazy"></span>
                  <span class="kc-ic"><i class="<?= e($ic) ?>"></i></span>
                  <span class="kc-foot"><b><?= e($c['name']) ?></b><i class="fa-solid fa-arrow-right"></i></span>
                </a>
              <?php endforeach; ?>
            </div>
            <?php break;

        case 'featured':
            $rows = db_all(member_select_sql() . " WHERE $active AND (pl.featured = 1 OR p.verified = 1) ORDER BY pl.featured DESC, p.verified DESC, avg_rating DESC LIMIT ?", [$lim($key)]);
            if (!$rows) break;
            sec_head($s, 'search.php', 'View all providers'); ?>
            <div class="ka-pros">
              <?php foreach ($rows as $m): $purl = url('profile.php?slug=' . urlencode($m['slug'])); ?>
                <a class="kp-card" href="<?= $purl ?>">
                  <?php if ($m['verified']): ?><span class="kp-badge">Verified</span><?php elseif ($m['featured']): ?><span class="kp-badge feat">Featured</span><?php endif; ?>
                  <span class="kp-photo"><img src="<?= img_url($m['logo']) ?>" alt="" loading="lazy"></span>
                  <b class="kp-name" title="<?= e($m['company']) ?>"><?= e($m['company']) ?></b>
                  <span class="kp-loc"><?= e($m['city_name'] ?: '') ?><?= $m['state_code'] ? ($m['city_name'] ? ', ' : '') . e($m['state_code']) : '' ?></span>
                  <span class="kp-rate"><?= stars((float)$m['avg_rating']) ?> <small>(<?= (int)$m['review_count'] ?>)</small></span>
                  <span class="btn btn-teal btn-sm">View Profile</span>
                </a>
              <?php endforeach; ?>
            </div>
            <?php break;

        case 'how':
            if (empty($s['steps'])) break;
            sec_head($s, '', '', true); ?>
            <div class="ka-how">
              <?php foreach ($s['steps'] as $i => $st): ?>
                <div class="kh-step">
                  <span class="kh-ic"><i class="<?= e($st['icon']) ?>"></i></span>
                  <h3><?= $i + 1 ?>. <?= e($st['title']) ?></h3>
                  <p><?= e($st['text']) ?></p>
                </div>
                <?php if ($i < count($s['steps']) - 1): ?><span class="kh-arrow" aria-hidden="true"><svg viewBox="0 0 60 12"><path d="M0 6h56M50 1l6 5-6 5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg></span><?php endif; ?>
              <?php endforeach; ?>
            </div>
            <?php break;

        case 'cities':
            $rows = db_all("SELECT c.*, (SELECT COUNT(*) FROM member_profiles p JOIN users u ON u.id = p.user_id WHERE p.city_id = c.id AND u.status='active' AND u.role='member') AS total
                            FROM cities c ORDER BY total DESC, c.name LIMIT ?", [$lim($key)]);
            if (!$rows) break;
            sec_head($s, 'locations.php', 'All locations'); ?>
            <div class="ka-cities"><?php foreach ($rows as $c) include 'includes/city_card.php'; ?></div>
            <?php break;

        case 'ad':
            $ad = db_one("SELECT * FROM ads WHERE position = 'home_middle' AND status = 'active' AND (start_date IS NULL OR start_date <= CURDATE()) AND (end_date IS NULL OR end_date >= CURDATE()) ORDER BY RAND() LIMIT 1");
            if (!$ad || setting('enable_ads', '1') !== '1') break;
            db_exec("UPDATE ads SET impressions = impressions + 1 WHERE id = ?", [(int)$ad['id']]); ?>
            <a class="ad-card" href="<?= url('ad.php?id=' . $ad['id']) ?>" target="_blank" rel="sponsored noopener">
              <div class="ad-media"><img src="<?= img_url($ad['image']) ?>" alt="" loading="lazy"><span class="ad-tag">Sponsored</span></div>
              <div class="ad-body">
                <span class="eyebrow"><?= e($ad['advertiser'] ?: 'Sponsored') ?></span>
                <h3><?= e($ad['title']) ?></h3>
                <?php if (!empty($ad['description'])): ?><p><?= e($ad['description']) ?></p><?php endif; ?>
                <span class="btn"><?= e(($ad['btn_text'] ?? '') ?: 'Learn more') ?> <i class="fa-solid fa-arrow-right"></i></span>
              </div>
            </a>
            <?php break;

        case 'events':
        case 'deals':
        case 'blog':
            $type = ['events' => 'event', 'deals' => 'coupon', 'blog' => 'blog'][$key];
            $rows = db_all("SELECT p.*, mp.company FROM posts p JOIN users u ON u.id = p.user_id LEFT JOIN member_profiles mp ON mp.user_id = p.user_id
                            WHERE p.type = ? AND p.status = 'published' AND u.status = 'active'
                            ORDER BY " . ($type === 'event' ? 'p.event_date' : 'p.id DESC') . " LIMIT ?", [$type, $lim($key)]);
            if (!$rows) break;
            sec_head($s, $type === 'blog' ? 'blog.php' : 'posts.php?type=' . $type, $type === 'blog' ? 'View all posts' : 'View all'); ?>
            <div class="ka-blog"><?php foreach ($rows as $p) include 'includes/blog_card.php'; ?></div>
            <?php break;

        case 'treatments':
            $rows = db_all("SELECT t.*, (SELECT COUNT(*) FROM member_treatments mt JOIN users u ON u.id = mt.user_id AND u.status = 'active' WHERE mt.treatment_id = t.id) AS n FROM treatments t ORDER BY t.sort_order LIMIT ?", [$lim($key)]);
            if (!$rows) break;
            sec_head($s, 'treatments.php', 'All conditions'); ?>
            <div class="treat-grid three">
              <?php foreach ($rows as $t): ?>
                <a class="treat-card" href="<?= url('treatment.php?slug=' . urlencode($t['slug'])) ?>"><span class="tc-ic"><i class="<?= e($t['icon'] ?: 'fa-solid fa-notes-medical') ?>"></i></span><h3><?= e($t['name']) ?></h3><p><?= e($t['summary']) ?></p>
                  <span class="tc-foot"><span><?= (int)$t['n'] ?> providers</span><span class="tc-go">Learn more <i class="fa-solid fa-arrow-right"></i></span></span></a>
              <?php endforeach; ?>
            </div>
            <?php break;

        case 'faq':
            $faqs = [
                ['Is ' . setting('site_name') . ' a healthcare provider?', 'No. We are an independent directory. We do not provide care, diagnose conditions or recommend treatments. Always talk to a qualified clinician.'],
                ['What does the "Verified" label mean?', 'It means our team has reviewed the provider\'s licence details. It is not an endorsement of any treatment or outcome.'],
                ['Is ketamine FDA-approved for depression?', 'Esketamine nasal spray (Spravato) is FDA-approved for certain adults with depression, given in certified settings. Other uses of ketamine for mental health are off-label. See our condition pages for details.'],
                ['Does it cost anything to search?', 'No. Searching, saving providers and sending enquiries are free for patients.'],
            ];
            sec_head($s, 'faq.php', 'All FAQs'); ?>
            <div class="faq-split">
              <div class="faq-side"><?= illo('faq') ?><p>Can't find what you're looking for?</p><a class="btn btn-light" href="<?= url('contact.php') ?>">Ask our team</a></div>
              <div class="home-faq"><?php foreach ($faqs as $i => [$fq, $fa]): ?><details <?= $i === 0 ? 'open' : '' ?>><summary><?= e($fq) ?></summary><p><?= e($fa) ?></p></details><?php endforeach; ?></div>
            </div>
            <?php break;

        case 'newsletter': ?>
            <div class="newsletter">
              <div><span class="eyebrow" style="color:var(--seafoam)"><?= e($s['eyebrow']) ?></span><h2><?= e($s['title']) ?></h2><p><?= e($s['subtitle']) ?></p></div>
              <div data-nl>
                <form class="nl-form" action="<?= url('subscribe.php') ?>" method="post">
                  <?= csrf_field() ?><input type="text" name="website_hp" value="" style="display:none" tabindex="-1" autocomplete="off">
                  <input type="email" name="email" placeholder="Your email address" required aria-label="Email address"><button class="btn" type="submit">Subscribe</button>
                </form>
                <div class="nl-note">One email a month at most. Unsubscribe any time. We never share your address.</div>
              </div>
            </div>
            <?php break;

        case 'testimonials':
            $rows = db_all("SELECT r.*, mp.company, mp.slug, c.name AS city_name, mp.state_code FROM reviews r JOIN member_profiles mp ON mp.user_id = r.member_id LEFT JOIN cities c ON c.id = mp.city_id
                            WHERE r.status = 'approved' AND r.rating >= 4 AND CHAR_LENGTH(r.comment) > 25 ORDER BY r.id DESC LIMIT ?", [$lim($key)]);
            if (!$rows) break;
            sec_head($s, '', '', true); ?>
            <div class="ka-quotes" data-carousel>
              <div class="kq-track">
              <?php foreach ($rows as $r): ?>
                <figure class="kq-card">
                  <i class="fa-solid fa-quote-left kq-mark" aria-hidden="true"></i>
                  <blockquote>“<?= e(mb_strimwidth($r['comment'], 0, 170, '…')) ?>”</blockquote>
                  <figcaption>
                    <span class="kq-av"><?= e(mb_strtoupper(mb_substr($r['name'], 0, 1))) ?></span>
                    <span class="kq-who"><b><?= e($r['name']) ?></b><small><?= e(trim(($r['city_name'] ?? '') . (!empty($r['state_code']) ? ', ' . $r['state_code'] : ''), ', ') ?: $r['company']) ?></small></span>
                    <span class="kq-stars"><?= stars($r['rating']) ?></span>
                  </figcaption>
                  <?php if (!empty($r['is_demo'])): ?><span class="badge-demo kq-demo">Demo review</span><?php endif; ?>
                </figure>
              <?php endforeach; ?>
              </div>
              <div class="kq-dots" role="tablist" aria-label="Testimonials"></div>
            </div>
            <p class="ka-note">*Individual results may vary. Ketamine therapy is not suitable for everyone. Always consult a qualified healthcare provider.</p>
            <?php break;

        case 'cta': ?>
            <div class="ka-cta">
              <span class="kcta-ic"><?= brand_mark_svg(34) ?></span>
              <div class="kcta-txt"><h2><?= e($s['title']) ?></h2><p><?= e($s['subtitle']) ?></p></div>
              <?php if ($s['btn1_text']): ?><a class="btn" href="<?= e(link_url($s['btn1_link'])) ?>"><?= e($s['btn1_text']) ?> <i class="fa-solid fa-arrow-right"></i></a><?php endif; ?>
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
    $cls = $key === 'trust' ? 'ka-sec ka-sec-trust' : 'ka-sec';
    echo '<section class="' . $cls . '" id="sec-' . $key . '"><div class="container">' . $html . '</div></section>';
endforeach;

?>
<script>
document.querySelectorAll('[data-carousel]').forEach(function(c){
  var tr = c.querySelector('.kq-track'), dots = c.querySelector('.kq-dots'), cards = tr.children;
  function per(){ return window.innerWidth < 700 ? 1 : window.innerWidth < 1000 ? 2 : 3; }
  function build(){ dots.innerHTML = ''; var pages = Math.ceil(cards.length / per());
    for (var i = 0; i < pages; i++) (function(i){ var b = document.createElement('button'); b.type = 'button'; b.setAttribute('aria-label', 'Show slide ' + (i + 1));
      b.onclick = function(){ tr.scrollTo({left: tr.clientWidth * i, behavior: 'smooth'}); }; dots.appendChild(b); })(i);
    mark(); }
  function mark(){ var i = Math.round(tr.scrollLeft / Math.max(1, tr.clientWidth)); [].forEach.call(dots.children, function(d, k){ d.classList.toggle('on', k === i); }); }
  tr.addEventListener('scroll', function(){ clearTimeout(tr._t); tr._t = setTimeout(mark, 80); }, {passive: true});
  window.addEventListener('resize', build); build();
});
document.querySelectorAll('[data-slider]').forEach(function(sl){
  var tr = sl.querySelector('.slider-track');
  sl.querySelector('.prev').onclick = function(){ tr.scrollBy({left: -tr.clientWidth * 0.9, behavior: 'smooth'}); };
  sl.querySelector('.next').onclick = function(){ tr.scrollBy({left: tr.clientWidth * 0.9, behavior: 'smooth'}); };
});
</script>
<?php require 'includes/footer.php';
