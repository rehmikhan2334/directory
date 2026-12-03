<?php
require 'includes/init.php';

$slug = get('slug');
$m = db_one("SELECT p.*, u.id AS uid, u.name AS owner, u.email, u.status, u.plan_id, u.is_demo, u.created_at AS joined, c.name AS city_name, s.name AS state_name
             FROM member_profiles p JOIN users u ON u.id = p.user_id
             LEFT JOIN cities c ON c.id = p.city_id LEFT JOIN states s ON s.code = p.state_code
             WHERE p.slug = ? AND u.role = 'member'", [$slug]);

if (!$m || ($m['status'] !== 'active' && !is_admin() && (current_user()['id'] ?? 0) != $m['uid'])) {
    http_response_code(404);
    $pageTitle = 'Not found';
    require 'includes/header.php';
    echo '<div class="container section"><div class="card empty"><i class="fa-solid fa-store-slash"></i><h3>Listing not found</h3><a class="btn" href="' . url('search.php') . '">Browse listings</a></div></div>';
    require 'includes/footer.php';
    exit;
}

$plan = user_plan($m['uid']);
$L = $m; // listing ($m is reused below for similar cards)

// ---- Forms: contact (lead) or review ----
if (is_post()) {
    csrf_check();
    $name = post('name');
    $email = post('email');

    if ($name === '' || !valid_email($email)) {
        flash('error', 'Please enter your name and a valid email address.');
    } elseif (post('action') === 'contact') {
        $leadId = db_exec("INSERT INTO leads (name, email, phone, message, source, user_id) VALUES (?, ?, ?, ?, 'profile', ?)",
            [$name, $email, post('phone'), post('message'), current_user()['id'] ?? null]);
        db_exec("INSERT INTO lead_matches (lead_id, member_id) VALUES (?, ?)", [$leadId, (int)$m['uid']]);
        bump_stat($m['uid'], 'enquiries');
        notify($m['uid'], 'New enquiry from ' . $name, mb_strimwidth(post('message'), 0, 120, '…'), 'account/leads.php', 'fa-solid fa-inbox');
        send_email($m['email'], 'new_lead', ['name' => $m['owner'], 'company' => $m['company'], 'lead_name' => $name, 'lead_email' => $email,
            'lead_phone' => post('phone'), 'lead_message' => post('message')]);
        flash('success', 'Your message has been sent. The business will contact you soon.');
    } elseif (post('action') === 'review' && setting('profile_reviews', '1') === '1') {
        $rating = max(1, min(5, (int)post('rating')));
        $status = setting('auto_approve_reviews') === '1' ? 'approved' : 'pending';
        db_exec("INSERT INTO reviews (member_id, name, email, rating, comment, status, user_id) VALUES (?, ?, ?, ?, ?, ?, ?)",
            [(int)$m['uid'], $name, $email, $rating, post('comment'), $status, current_user()['id'] ?? null]);
        notify($m['uid'], 'New ' . $rating . '-star review from ' . $name, $status === 'approved' ? 'It is live on your profile.' : 'It is waiting for moderation.', 'account/reviews.php', 'fa-regular fa-star');
        flash('success', $status === 'approved' ? 'Thank you for your review!' : 'Thank you! Your review will appear after approval.');
    } elseif (post('action') === 'report') {
        $reasons = ['inaccurate' => 'Inaccurate information', 'closed' => 'Practice closed or moved', 'credentials' => 'Credential concern', 'claims' => 'Misleading medical claims', 'spam' => 'Spam or fake listing', 'other' => 'Other'];
        $reason = isset($reasons[post('reason')]) ? post('reason') : 'other';
        db_exec("INSERT INTO listing_reports (member_id, user_id, reason, details, email) VALUES (?, ?, ?, ?, ?)", [(int)$m['uid'], current_user()['id'] ?? null, $reason, mb_substr(post('details'), 0, 2000), $email]);
        log_activity('Listing reported', $m['company'] . ' — ' . $reasons[$reason]);
        flash('success', 'Thank you. Our team will review this listing.');
    }
    redirect('profile.php?slug=' . urlencode($slug));
}

db_exec("UPDATE member_profiles SET views = views + 1 WHERE user_id = ?", [(int)$m['uid']]);
bump_stat($m['uid'], 'views');
if (($cu = current_user()) && $cu['role'] === 'user') db_exec("INSERT INTO recently_viewed (user_id, member_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE viewed_at = NOW()", [(int)$cu['id'], (int)$m['uid']]);

$cats = db_all("SELECT c.* FROM categories c JOIN member_categories mc ON mc.category_id = c.id WHERE mc.user_id = ? ORDER BY c.parent_id IS NOT NULL, c.name", [(int)$m['uid']]);
$photos = db_all("SELECT * FROM member_photos WHERE user_id = ? ORDER BY id", [(int)$m['uid']]);
$reviews = db_all("SELECT * FROM reviews WHERE member_id = ? AND status = 'approved' ORDER BY id DESC", [(int)$m['uid']]);
$posts = db_all("SELECT p.*, NULL AS company FROM posts p WHERE user_id = ? AND status = 'published' ORDER BY id DESC LIMIT 6", [(int)$m['uid']]);
$avg = $reviews ? array_sum(array_column($reviews, 'rating')) / count($reviews) : 0;
$dist = array_fill(1, 5, 0);
foreach ($reviews as $r) $dist[(int)$r['rating']]++;

$similar = [];
if ($cats) {
    require_once 'includes/search_query.php';
    $similar = db_all(member_select_sql() . " WHERE u.role='member' AND u.status='active' AND u.id <> ?
        AND EXISTS (SELECT 1 FROM member_categories x WHERE x.user_id = u.id AND x.category_id = ?) ORDER BY pl.search_priority DESC LIMIT 3",
        [(int)$m['uid'], (int)$cats[0]['id']]);
}

$pageTitle = $m['company'] . ($m['city_name'] ? ' - ' . $m['city_name'] : '');
$mainCats = array_values(array_filter($cats, fn($c) => empty($c['parent_id'])));
$subCats = array_values(array_filter($cats, fn($c) => !empty($c['parent_id'])));
$treat = db_all("SELECT t.* FROM treatments t JOIN member_treatments mt ON mt.treatment_id = t.id WHERE mt.user_id = ? ORDER BY t.sort_order, t.name", [(int)$m['uid']]);
$lines = fn($t) => array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string)$t))));
$services = $lines($m['services'] ?? '');
$credentials = $lines($m['credentials'] ?? '');
$place = trim(($m['city_name'] ?? '') . (($m['state_code'] ?? '') ? ', ' . $m['state_code'] : ''), ', ');
$metaDesc = $m['tagline'] ?: mb_strimwidth(trim(html_entity_decode(strip_tags((string)$m['about']), ENT_QUOTES, 'UTF-8')), 0, 150);
$pageTitle = $m['company'] . ($place ? ' — ' . $place : '');
$ogType = 'profile';
if ($m['logo'] || $m['cover']) $ogImage = img_url($m['cover'] ?: $m['logo']);
$canonical = site_base_url() . url('profile.php?slug=' . urlencode($m['slug']));
$ld = ['@context' => 'https://schema.org', '@type' => 'MedicalBusiness', 'name' => $m['company'], 'url' => $canonical,
       'description' => $metaDesc, 'address' => array_filter(['@type' => 'PostalAddress', 'streetAddress' => $m['address'], 'addressLocality' => $m['city_name'],
       'addressRegion' => $m['state_code'] ?? '', 'postalCode' => $m['zip'] ?? '', 'addressCountry' => 'US'])];
if ($m['logo']) $ld['image'] = preg_match('#^https?://#', $m['logo']) ? $m['logo'] : site_base_url() . img_url($m['logo']);
if ($m['lat'] !== null) $ld['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => (float)$m['lat'], 'longitude' => (float)$m['lng']];
if ($treat) $ld['medicalSpecialty'] = array_column($treat, 'name');
// Ratings structured data only from real (non-demo) reviews
$realReviews = array_filter($reviews, fn($r) => empty($r['is_demo']));
if (setting('profile_reviews', '1') === '1' && count($realReviews) >= 1) $ld['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => round(array_sum(array_column($realReviews, 'rating')) / count($realReviews), 1), 'reviewCount' => count($realReviews)];
$jsonLd = [$ld, ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => site_base_url() . url('')],
    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Find a Provider', 'item' => site_base_url() . url('search.php')],
    ['@type' => 'ListItem', 'position' => 3, 'name' => $m['company']]]]];
require 'includes/header.php';
$showContact = $plan && $plan['show_contact'];
$chatOn = setting('enable_chat', '1') === '1' && plan_allows($plan, 'chat');
$mapOn = plan_allows($plan, 'map');
$socialOn = plan_allows($plan, 'social');
$verified = !empty($m['verified']);
$showReviews = setting('profile_reviews', '1') === '1';
?>
<?php
// ---- Hero data ----
$coverImg = $m['cover'] ? img_url($m['cover']) : img_url(setting('page_hero_image', stock_img(4266947, 1920)));
$initials = '';
foreach (preg_split('/\s+/', trim(preg_replace('/[^\p{L}\p{N}\s]/u', ' ', (string)$m['company']))) as $w) { if ($w !== '' && mb_strlen($initials) < 2) $initials .= mb_strtoupper(mb_substr($w, 0, 1)); }
$providerCount = (int)(db_one("SELECT COUNT(*) AS n FROM users WHERE role = 'member' AND status = 'active'")['n'] ?? 0);
$providerLabel = $providerCount >= 100 ? (floor($providerCount / 50) * 50) . '+' : (string)$providerCount;
?>
<section class="pv-hero">
  <div class="pv-cover" aria-hidden="true"><img src="<?= $coverImg ?>" alt="" fetchpriority="high" decoding="async"></div>
  <svg class="pv-wave" viewBox="0 0 1440 140" preserveAspectRatio="none" aria-hidden="true">
    <path class="pv-wave-accent" d="M780 140 C1060 120 1290 70 1440 6 V30 C1290 92 1060 132 820 140 Z"/>
    <path class="pv-wave-fill" d="M0 52 C240 120 520 140 820 140 C1060 140 1290 92 1440 30 V140 H0 Z"/>
  </svg>

  <div class="container pv-hero-in">
    <div class="pv-card">
      <div class="pv-tools">
        <div class="share-wrap">
          <button class="pv-icon" type="button" onclick="shareListing(this)" title="Share" aria-label="Share"><i class="fa-solid fa-share-nodes"></i></button>
          <div class="share-menu" hidden>
            <a target="_blank" rel="noopener" href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode($canonical) ?>"><i class="fa-brands fa-facebook-f"></i> Facebook</a>
            <a target="_blank" rel="noopener" href="https://twitter.com/intent/tweet?url=<?= urlencode($canonical) ?>&text=<?= urlencode($m['company']) ?>"><i class="fa-brands fa-x-twitter"></i> X</a>
            <a target="_blank" rel="noopener" href="https://www.linkedin.com/sharing/share-offsite/?url=<?= urlencode($canonical) ?>"><i class="fa-brands fa-linkedin-in"></i> LinkedIn</a>
            <a href="mailto:?subject=<?= rawurlencode($m['company']) ?>&body=<?= rawurlencode($canonical) ?>"><i class="fa-regular fa-envelope"></i> Email</a>
            <button type="button" data-copy="<?= e($canonical) ?>"><i class="fa-regular fa-copy"></i> Copy link</button>
          </div>
        </div>
        <button class="pv-icon fav-btn" type="button" data-fav="<?= e($m['slug']) ?>" title="Save to favourites" aria-label="Save"><i class="fa-regular fa-heart"></i></button>
      </div>

      <div class="pv-top">
        <div class="pv-avatar">
          <span class="pv-initials"><?= e($initials ?: 'KA') ?></span>
          <?php if ($m['logo']): ?><img src="<?= img_url($m['logo']) ?>" alt="<?= e($m['company']) ?>" onerror="this.remove()"><?php endif; ?>
        </div>
        <div class="pv-id">
          <?php if (!empty($m['is_demo']) || ($plan && $plan['featured'])): ?>
          <div class="pv-flags">
            <?php if ($plan && $plan['featured']): ?><span class="pv-flag feat"><i class="fa-solid fa-crown"></i> Featured</span><?php endif; ?>
            <?php if (!empty($m['is_demo'])): ?><span class="pv-flag demo">Demo listing</span><?php endif; ?>
          </div>
          <?php endif; ?>
          <h1><?= e($m['company']) ?><?php if ($verified): ?> <i class="fa-solid fa-circle-check pv-verified" title="Verified by <?= e(setting('site_name')) ?>: licence details reviewed"></i><?php endif; ?></h1>
          <?php if ($m['tagline']): ?><p class="pv-tagline"><?= e($m['tagline']) ?></p><?php endif; ?>
          <div class="pv-meta">
            <?php if ($place): ?><span><i class="fa-solid fa-location-dot"></i> <?= e($place) ?></span><?php endif; ?>
            <?php if ($showReviews && $reviews): ?><a href="#reviews" class="pv-rating"><i class="fa-solid fa-star"></i> <b><?= number_format($avg, 1) ?></b> <span>(<?= count($reviews) ?> review<?= count($reviews) === 1 ? '' : 's' ?>)</span></a><?php endif; ?>
            <?php if (!empty($m['accepting_new'])): ?><span class="pv-pill"><i class="fa-solid fa-circle-check"></i> Accepting new patients</span><?php endif; ?>
            <?php if (!empty($m['telehealth'])): ?><span class="pv-pill soft"><i class="fa-solid fa-video"></i> Telehealth</span><?php endif; ?>
          </div>
        </div>
      </div>

      <div class="pv-actions">
        <a class="pv-btn primary" href="<?= e($m['booking_url'] ?: '#contact') ?>" <?= $m['booking_url'] ? 'target="_blank" rel="nofollow noopener"' : '' ?>><i class="fa-regular fa-calendar-check"></i> Book a Consultation</a>
        <?php if ($chatOn): ?><button class="pv-btn" type="button" onclick="openChat()"><i class="fa-regular fa-comments"></i> Chat Now</button><?php endif; ?>
        <?php if ($showContact && $m['website']): ?><a class="pv-btn" href="<?= e($m['website']) ?>" target="_blank" rel="nofollow noopener"><i class="fa-solid fa-arrow-up-right-from-square"></i> Visit Website</a><?php endif; ?>
        <?php if ($showContact && $m['phone']): ?><a class="pv-btn" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $m['phone'])) ?>"><i class="fa-solid fa-phone"></i> Call</a><?php endif; ?>
      </div>
    </div>
  </div>
</section>

<div class="container profile-head pv-after">
  <div class="pv-trust">
    <div><i class="fa-solid fa-shield-halved"></i><span><small><?= $verified ? 'Verified' : 'Trusted' ?></small><b><?= $verified ? 'Provider' : 'Directory' ?></b></span></div>
    <div><i class="fa-solid fa-user-doctor"></i><span><small>Licensed</small><b>Professionals</b></span></div>
    <?php if (!empty($m['accepts_insurance'])): ?>
    <div><i class="fa-solid fa-umbrella"></i><span><small>Insurance</small><b>Accepted</b></span></div>
    <?php elseif (!empty($m['telehealth'])): ?>
    <div><i class="fa-solid fa-video"></i><span><small>Telehealth</small><b>Available</b></span></div>
    <?php else: ?>
    <div><i class="fa-regular fa-calendar-check"></i><span><small>Easy</small><b>Booking</b></span></div>
    <?php endif; ?>
    <div><i class="fa-solid fa-users"></i><span><b class="big"><?= e($providerLabel) ?> Providers</b></span></div>
  </div>
  <nav class="profile-nav">
    <a href="#about">About</a>
    <?php if (!empty($m['experience']) || !empty($m['experience_years'])): ?><a href="#experience">Experience</a><?php endif; ?>
    <?php if ($subCats): ?><a href="#services">Services</a><?php endif; ?>
    <?php if ($photos): ?><a href="#photos">Photos (<?= count($photos) ?>)</a><?php endif; ?>
    <?php if ($mapOn): ?><a href="#location">Location</a><?php endif; ?>
    <?php if ($showReviews): ?><a href="#reviews">Reviews (<?= count($reviews) ?>)</a><?php endif; ?>
    <?php if ($posts): ?><a href="#posts">Posts</a><?php endif; ?>
    <?php if (empty($m['claimed']) && setting('enable_claims', '1') === '1'): ?><a href="<?= url('claim.php?slug=' . urlencode($m['slug'])) ?>" style="margin-left:auto;color:var(--primary)"><i class="fa-solid fa-hand"></i> Claim this listing</a><?php endif; ?>
  </nav>
</div>

<div class="container layout-sidebar right">
  <div>
    <div class="card" id="about">
      <h2 class="card-title"><i class="fa-solid fa-circle-info"></i> About <?= e($m['company']) ?></h2>
      <div class="rich" style="font-size:16px;color:var(--ink)"><?= $m['about'] ? rich_text($m['about']) : '<p>No description yet.</p>' ?></div>
      <div class="meta" style="margin-top:16px">
        <span><i class="fa-regular fa-calendar"></i> Member since <?= date('M Y', strtotime($m['joined'])) ?></span>
      </div>
    </div>

    <?php if (!empty($m['experience']) || !empty($m['experience_years'])): ?>
    <div class="card" id="experience">
      <h2 class="card-title"><i class="fa-solid fa-award"></i> Experience</h2>
      <div class="exp-wrap">
        <?php if (!empty($m['experience_years'])): ?>
          <div class="exp-years"><b><?= (int)$m['experience_years'] ?>+</b><span>years of<br>experience</span></div>
        <?php endif; ?>
        <?php if (!empty($m['experience'])): ?><div class="exp-text"><?php foreach ($lines($m['experience']) as $para): ?><p><?= e($para) ?></p><?php endforeach; ?></div><?php endif; ?>
      </div>
    </div>
    <?php endif; ?>

    <?php if ($subCats): ?>
    <div class="card" id="services">
      <h2 class="card-title"><i class="fa-solid fa-notes-medical"></i> Services &amp; treatments</h2>
      <ul class="sub-cats">
        <?php foreach ($subCats as $sc): ?>
          <li><a href="<?= url('search.php?category=' . $sc['id']) ?>"><span><i class="fa-solid fa-check"></i></span><?= e($sc['name']) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>

    <?php if ($photos): ?>
    <div class="card" id="photos">
      <h2 class="card-title"><i class="fa-solid fa-images"></i> Photo Gallery</h2>
      <div class="gallery">
        <?php foreach ($photos as $ph): ?><a href="<?= img_url($ph['file']) ?>" target="_blank"><img src="<?= img_url($ph['file']) ?>" alt="" loading="lazy"></a><?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>


    <?php $mapQ = trim(($m['lat'] !== null ? $m['lat'] . ',' . $m['lng'] : $m['address'] . ' ' . $m['city_name'])); if ($mapOn && $mapQ !== ''): ?>
    <div class="card" id="location">
      <h2 class="card-title"><i class="fa-solid fa-map-location-dot"></i> Location</h2>
      <iframe class="map" style="height:340px" loading="lazy" src="https://maps.google.com/maps?q=<?= urlencode($mapQ) ?>&z=14&output=embed"></iframe>
      <div class="results-head" style="margin:14px 0 0">
        <span><i class="fa-solid fa-location-dot" style="color:var(--primary)"></i> <?= e(trim($m['address'] . ($m['city_name'] ? ', ' . $m['city_name'] : ''), ', ')) ?></span>
        <div class="actions">
          <a class="btn btn-sm" target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&destination=<?= urlencode($mapQ) ?>"><i class="fa-solid fa-diamond-turn-right"></i> Get Directions</a>
          <a class="btn btn-sm btn-light" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query=<?= urlencode($mapQ) ?>">View larger map</a>
        </div>
      </div>
    </div>
    <?php endif; ?>

    <?php if ($showReviews): ?>
    <div class="card" id="reviews">
      <h2 class="card-title"><i class="fa-solid fa-star"></i> Reviews</h2>
      <?php if ($reviews): ?>
        <div class="rating-summary">
          <div class="rating-big"><b><?= number_format($avg, 1) ?></b><?= stars($avg) ?><div class="muted small"><?= count($reviews) ?> reviews</div></div>
          <div class="rating-bars">
            <?php for ($i = 5; $i >= 1; $i--): $pct = count($reviews) ? $dist[$i] / count($reviews) * 100 : 0; ?>
              <div class="rating-bar"><span><?= $i ?> <i class="fa-solid fa-star" style="color:var(--star)"></i></span><div class="bar"><span style="width:<?= round($pct) ?>%"></span></div><span class="muted"><?= $dist[$i] ?></span></div>
            <?php endfor; ?>
          </div>
        </div>
      <?php else: ?>
        <p class="muted">No reviews yet. Be the first to share your experience.</p>
      <?php endif; ?>
      <?php if ($reviews): ?>
      <h3 style="margin-top:22px">What customers are saying</h3>
      <div class="slider" data-slider>
        <button class="slide-btn prev" type="button" aria-label="Previous"><i class="fa-solid fa-chevron-left"></i></button>
        <div class="slider-track review-track">
        <?php foreach ($reviews as $r): ?>
          <div class="quote-card">
            <div class="quote-who"><div class="avatar"><?= e(mb_strtoupper(mb_substr($r['name'], 0, 1))) ?></div><div><b style="color:var(--ink)"><?= e($r['name']) ?></b><br><?php if (!empty($r['is_demo'])): ?><span class="badge badge-demo">Demo review</span><?php else: ?><span class="muted small">Patient review</span><?php endif; ?></div></div>
            <div style="margin-top:12px"><?= stars($r['rating']) ?> <span class="muted small"><?= date('M d, Y', strtotime($r['created_at'])) ?></span></div>
            <p class="clamp4"><?= nl2br(e($r['comment'])) ?></p>
            <?php if ($r['reply']): ?><div class="reply"><b><i class="fa-solid fa-reply"></i> Owner</b><br><?= nl2br(e($r['reply'])) ?></div><?php endif; ?>
          </div>
        <?php endforeach; ?>
        </div>
        <button class="slide-btn next" type="button" aria-label="Next"><i class="fa-solid fa-chevron-right"></i></button>
      </div>
      <?php endif; ?>

      <p class="small muted" style="margin-top:14px">Reviews describe individual experiences and are moderated before they appear. They are not medical advice and results vary from person to person.</p>
      <h3 style="margin-top:24px">Write a review</h3>
      <form method="post" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="review">
        <label>Your rating</label>
        <div class="star-input">
          <?php for ($i = 5; $i >= 1; $i--): ?><input type="radio" id="star<?= $i ?>" name="rating" value="<?= $i ?>" <?= $i === 5 ? 'checked' : '' ?>><label for="star<?= $i ?>"><i class="fa-solid fa-star"></i></label><?php endfor; ?>
        </div>
        <div class="form-row">
          <div><label>Name <span class="muted small">(first name or initials is fine)</span></label><input type="text" name="name" value="<?= e(current_user()['name'] ?? '') ?>" required></div>
          <div><label>Email <span class="muted small">(never shown)</span></label><input type="email" name="email" value="<?= e(current_user()['email'] ?? '') ?>" required></div>
        </div>
        <label>Your experience</label>
        <textarea name="comment" rows="4" required placeholder="Tell others about your experience. Please don't include private medical details."></textarea>
        <button class="btn" type="submit"><i class="fa-solid fa-paper-plane"></i> Submit Review</button>
      </form>
    </div>
    <?php endif; ?>

    <?php if ($posts): ?>
    <div id="posts">
      <h2 class="card-title"><i class="fa-solid fa-newspaper"></i> Latest from <?= e($m['company']) ?></h2>
      <div class="grid grid-2"><?php foreach ($posts as $p) include 'includes/post_card.php'; ?></div>
    </div>
    <?php endif; ?>
  </div>

  <aside>
    <div class="sticky-side">
      <div class="card">
        <h3 class="card-title"><i class="fa-solid fa-address-card"></i> Contact Information</h3>
        <ul class="contact-list">
          <?php if ($showContact && $m['phone']): ?><li><span class="ci"><i class="fa-solid fa-phone"></i></span><div><small>Phone</small><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $m['phone'])) ?>"><?= e($m['phone']) ?></a></div></li><?php endif; ?>
          <?php if ($showContact && $m['website']): ?><li><span class="ci"><i class="fa-solid fa-globe"></i></span><div><small>Website</small><a href="<?= e($m['website']) ?>" target="_blank" rel="nofollow noopener"><?= e(preg_replace('#^https?://#', '', $m['website'])) ?></a></div></li><?php endif; ?>
          <?php if ($showContact && !empty($m['public_email'])): ?><li><span class="ci"><i class="fa-regular fa-envelope"></i></span><div><small>Email</small><a href="mailto:<?= e($m['public_email']) ?>"><?= e($m['public_email']) ?></a></div></li><?php endif; ?>
          <?php if ($m['address'] || $place): ?><li><span class="ci"><i class="fa-solid fa-map-pin"></i></span><div><small>Address</small><?= e(trim($m['address'] . ($place ? ', ' . $place : '') . (!empty($m['zip']) ? ' ' . $m['zip'] : ''), ', ')) ?></div></li><?php endif; ?>
          <?php if ($m['hours']): ?><li><span class="ci"><i class="fa-regular fa-clock"></i></span><div><small>Opening Hours</small><div class="hours"><?= e($m['hours']) ?></div></div></li><?php endif; ?>
        </ul>
        <?php if (!$showContact): ?><div class="locked"><i class="fa-solid fa-lock"></i> Send a message below to contact this provider.</div><?php endif; ?>
        <?php if ($socialOn): ?><div class="social">
          <?php foreach (['facebook' => 'fa-facebook-f', 'instagram' => 'fa-instagram', 'linkedin' => 'fa-linkedin-in', 'twitter' => 'fa-x-twitter', 'youtube' => 'fa-youtube', 'tiktok' => 'fa-tiktok'] as $k => $icon): ?>
            <?php if (!empty($m[$k])): ?><a href="<?= e($m[$k]) ?>" target="_blank" rel="nofollow noopener"><i class="fa-brands <?= $icon ?>"></i></a><?php endif; ?>
          <?php endforeach; ?>
        </div><?php endif; ?>
        <?php if ($chatOn): ?><button class="btn btn-block" type="button" onclick="openChat()" style="margin-top:16px"><i class="fa-regular fa-comments"></i> Chat with us</button><?php endif; ?>
      </div>

      <div class="card" id="contact">
        <h3 class="card-title"><i class="fa-regular fa-paper-plane"></i> Send a Message</h3>
        <form method="post" class="form">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="contact">
          <input type="text" name="name" placeholder="Your name" value="<?= e(current_user()['name'] ?? '') ?>" required style="margin-bottom:10px">
          <input type="email" name="email" placeholder="Your email" value="<?= e(current_user()['email'] ?? '') ?>" required style="margin-bottom:10px">
          <input type="text" name="phone" placeholder="Phone (optional)" style="margin-bottom:10px">
          <textarea name="message" rows="4" placeholder="Ask about availability, costs or insurance. Please avoid sharing detailed medical history here." required></textarea>
          <button class="btn btn-block" type="submit"><i class="fa-solid fa-paper-plane"></i> Send Message</button>
          <p class="small muted" style="margin-top:8px">Your message goes only to this provider. In a crisis, call or text 988 or dial 911.</p>
        </form>
      </div>
      <details class="card report-box">
        <summary><i class="fa-regular fa-flag"></i> Report this listing</summary>
        <form method="post" class="form" style="margin-top:12px">
          <?= csrf_field() ?><input type="hidden" name="action" value="report">
          <label>Reason</label>
          <select name="reason"><option value="inaccurate">Inaccurate information</option><option value="closed">Practice closed or moved</option><option value="credentials">Credential concern</option><option value="claims">Misleading medical claims</option><option value="spam">Spam or fake listing</option><option value="other">Other</option></select>
          <label>Details</label><textarea name="details" rows="3" placeholder="What should our team check?"></textarea>
          <input type="hidden" name="name" value="<?= e(current_user()['name'] ?? 'Visitor') ?>">
          <label>Your email</label><input type="email" name="email" value="<?= e(current_user()['email'] ?? '') ?>" required>
          <button class="btn btn-light btn-block" type="submit">Send report</button>
        </form>
      </details>
      <?= show_ad('profile_sidebar') ?>
    </div>
  </aside>
</div>

<?php if ($similar): ?>
<section class="section section-white">
  <div class="container">
    <div class="section-head"><div><h2>Related providers</h2><p>Other providers offering similar care</p></div></div>
    <div class="grid grid-3"><?php foreach ($similar as $m) include 'includes/member_card.php'; ?></div>
  </div>
</section>
<?php endif; ?>
<?php if ($chatOn): ?>
<button class="chat-fab" id="chatFab" type="button" onclick="toggleChat()" aria-expanded="false" aria-controls="chatWidget"><span class="dot"></span><span class="fab-txt">Chat with us</span></button>
<?php $cu = current_user(); $chatMode = !$cu ? 'guest' : ($cu['role'] === 'user' ? 'client' : 'other');
      $back = url('profile.php?slug=' . urlencode($L['slug'])) . '#chat'; ?>
<div class="chat-widget" id="chatWidget" role="dialog" aria-label="Chat with <?= e($L['company']) ?>">
  <div class="cw-head"><img src="<?= img_url($L['logo']) ?>" alt=""><div><b><?= e($L['company']) ?></b><span><i class="cw-online"></i> Usually replies within a few hours</span></div><button class="cw-close" type="button" onclick="closeChat()" aria-label="Close"><i class="fa-solid fa-xmark"></i></button></div>
  <?php if ($chatMode === 'guest'): ?>
  <div class="cw-gate">
    <span class="cw-gate-ic"><i class="fa-regular fa-comments"></i></span>
    <h3>Log in to chat with <?= e($L['company']) ?></h3>
    <p>Chat is available to patients with a free account, so the provider knows who they are talking to and you can find your conversations later.</p>
    <a class="btn btn-block" href="<?= url('login.php?next=' . urlencode($back)) ?>"><i class="fa-solid fa-right-to-bracket"></i> Log in</a>
    <a class="btn btn-light btn-block" href="<?= url('register.php?type=user&next=' . urlencode($back)) ?>">Create a free patient account</a>
    <p class="cw-gate-alt">Prefer not to sign up? <a href="#contact" onclick="closeChat()">Send a message with the contact form</a>.</p>
  </div>
  <?php elseif ($chatMode === 'other'): ?>
  <div class="cw-gate">
    <span class="cw-gate-ic"><i class="fa-solid fa-user-doctor"></i></span>
    <h3>Chat is for patients</h3>
    <p>You're signed in as <?= $cu['role'] === 'member' ? 'a provider' : 'an administrator' ?>. Live chat lets patients message providers; you can reply to your own patients from your dashboard.</p>
    <a class="btn btn-block" href="<?= url($cu['role'] === 'member' ? 'account/messages.php' : dashboard_url($cu)) ?>">Go to my messages</a>
  </div>
  <?php else: ?>
  <div class="chat-body" id="cwBody" aria-live="polite">
    <div class="bubble them cw-hello">Hi <?= e(explode(' ', $cu['name'])[0]) ?> 👋 Thanks for visiting <?= e($L['company']) ?>. How can we help you today?<small>Automatic message</small></div>
    <div class="cw-quick" id="cwQuick">
      <?php foreach (['I\'d like to book a consultation', 'Do you accept insurance?', !empty($L['telehealth']) ? 'Can I start with a telehealth visit?' : 'Where are you located?', 'What does treatment cost?'] as $q): ?>
        <button type="button" data-q="<?= e($q) ?>"><?= e($q) ?></button>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="cw-err" id="cwErr" role="alert"></div>
  <form class="chat-form" id="cwForm"><textarea id="cwInput" rows="1" placeholder="Type your message…" aria-label="Message"></textarea><button class="btn" type="submit" aria-label="Send"><i class="fa-solid fa-paper-plane"></i></button></form>
  <p class="cw-note">Signed in as <?= e($cu['name']) ?> · <a href="<?= url('user/messages.php') ?>">All my chats</a> · Please don't share private medical details here. In an emergency call 911.</p>
  <?php endif; ?>
</div>
<script>
(function(){
  var w = document.getElementById('chatWidget');
  var fab = document.getElementById('chatFab');
  function paint(on){ if (!fab) return; fab.classList.toggle('is-open', on); fab.setAttribute('aria-expanded', on ? 'true' : 'false');
    fab.querySelector('.fab-txt').textContent = on ? 'Close chat' : 'Chat with us'; }
  window.openChat = function(){ w.classList.add('open'); paint(true); if (window.__chatOpen) window.__chatOpen(); };
  window.closeChat = function(){ w.classList.remove('open'); paint(false); };
  window.toggleChat = function(){ w.classList.contains('open') ? closeChat() : openChat(); };
  document.addEventListener('keydown', function(e){ if (e.key === 'Escape' && w.classList.contains('open')) closeChat(); });
  if (location.hash === '#chat') setTimeout(openChat, 300);
  <?php if ($chatMode === 'client'): ?>
  var API = <?= json_encode(url('chat.php')) ?>, MID = <?= (int)$L['uid'] ?>, CSRF = <?= json_encode(csrf_token()) ?>;
  var body = document.getElementById('cwBody'), input = document.getElementById('cwInput'), err = document.getElementById('cwErr'),
      quick = document.getElementById('cwQuick'), conv = null, timer = null, busy = false, looked = false;
  function esc(s){ var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
  function lastId(){ var b = body.querySelectorAll('.bubble[data-id]'); return b.length ? +b[b.length - 1].dataset.id : 0; }
  function add(list){
    list.forEach(function(m){
      if (body.querySelector('[data-id="' + m.id + '"]')) return;
      var tmp = body.querySelector('.bubble.pending'); if (tmp && m.sender === 'visitor') tmp.remove();
      body.insertAdjacentHTML('beforeend', '<div class="bubble ' + (m.sender === 'visitor' ? 'me' : 'them') + '" data-id="' + m.id + '">' + esc(m.body) + '<small>' + m.time + '</small></div>');
    });
    if (list.length) body.scrollTop = body.scrollHeight;
  }
  function poll(){ if (!conv) return; fetch(API + '?action=poll&conversation_id=' + conv.id + '&after=' + lastId(), {credentials: 'same-origin'}).then(function(r){ return r.json(); }).then(function(d){ if (d.messages) add(d.messages); }).catch(function(){}); }
  function attach(c, msgs){ conv = c; if (quick) quick.hidden = true; add(msgs || []); clearInterval(timer); timer = setInterval(poll, 4000); }
  function post(data){ var fd = new FormData(); for (var k in data) fd.append(k, data[k]); fd.append('csrf', CSRF); return fetch(API, {method: 'POST', body: fd, credentials: 'same-origin'}).then(function(r){ return r.json(); }); }
  function grow(){ input.style.height = 'auto'; input.style.height = Math.min(120, input.scrollHeight) + 'px'; }
  function send(text){
    text = (text || '').trim(); if (!text || busy) return;
    busy = true; err.textContent = ''; input.value = ''; grow();
    body.insertAdjacentHTML('beforeend', '<div class="bubble me pending">' + esc(text) + '<small>Sending…</small></div>'); body.scrollTop = body.scrollHeight;
    (conv ? post({action: 'send', conversation_id: conv.id, message: text, after: lastId()}) : post({action: 'start', member_id: MID, message: text}))
      .then(function(d){
        busy = false;
        if (d.error) { var p = body.querySelector('.bubble.pending'); if (p) p.remove(); err.textContent = d.error; input.value = text; return; }
        if (d.conversation) attach(d.conversation, d.messages); else if (d.messages) add(d.messages);
      }).catch(function(){ busy = false; err.textContent = 'Could not send. Please check your connection.'; });
  }
  window.__chatOpen = function(){
    setTimeout(function(){ input.focus(); }, 200);
    if (!looked) { looked = true; fetch(API + '?action=find&member_id=' + MID, {credentials: 'same-origin'}).then(function(r){ return r.json(); }).then(function(d){ if (d.conversation) attach(d.conversation, d.messages); }); }
  };
  document.getElementById('cwForm').addEventListener('submit', function(e){ e.preventDefault(); send(input.value); });
  input.addEventListener('keydown', function(e){ if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); send(input.value); } });
  input.addEventListener('input', grow);
  if (quick) quick.addEventListener('click', function(e){ var b = e.target.closest('[data-q]'); if (b) send(b.dataset.q); });
  <?php endif; ?>
})();
</script>
<?php endif; ?>
<script>
document.querySelectorAll('[data-slider]').forEach(function(sl){ var tr = sl.querySelector('.slider-track');
  sl.querySelector('.prev').onclick = function(){ tr.scrollBy({left: -tr.clientWidth * 0.9, behavior: 'smooth'}); };
  sl.querySelector('.next').onclick = function(){ tr.scrollBy({left: tr.clientWidth * 0.9, behavior: 'smooth'}); }; });
function shareListing(btn){
  var url = <?= json_encode($canonical) ?>, title = <?= json_encode($L['company']) ?>;
  if (navigator.share && window.matchMedia('(max-width: 760px)').matches) { navigator.share({title: title, url: url}).catch(function(){}); return; }
  var m = btn.parentNode.querySelector('.share-menu'); m.hidden = !m.hidden;
}
document.addEventListener('click', function(e){
  var c = e.target.closest('[data-copy]');
  if (c) { navigator.clipboard && navigator.clipboard.writeText(c.dataset.copy); c.innerHTML = '<i class="fa-solid fa-check"></i> Copied'; return; }
  if (!e.target.closest('.share-wrap')) document.querySelectorAll('.share-menu').forEach(function(m){ m.hidden = true; });
});
document.querySelectorAll('[data-fav]').forEach(function(b){
  var key = 'bd_favs', slug = b.dataset.fav, server = <?= is_logged_in() ? 'true' : 'false' ?>, on = <?= (is_logged_in() && db_val("SELECT COUNT(*) FROM favorites WHERE user_id = ? AND member_id = ?", [(int)current_user()['id'], (int)$L['uid']])) ? 'true' : 'false' ?>;
  var get = function(){ try { return JSON.parse(localStorage.getItem(key) || '[]'); } catch (e) { return []; } };
  if (!server) on = get().indexOf(slug) > -1;
  var paint = function(){ b.classList.toggle('on', on); b.innerHTML = '<i class="fa-' + (on ? 'solid' : 'regular') + ' fa-heart"></i>'; b.title = on ? 'Saved' : 'Save provider'; };
  b.onclick = function(){
    if (server) {
      var fd = new FormData(); fd.append('slug', slug); fd.append('csrf', '<?= csrf_token() ?>');
      fetch('<?= url('fav.php') ?>', {method: 'POST', body: fd, credentials: 'same-origin'}).then(function(r){ return r.json(); }).then(function(d){ if (d.ok) { on = d.saved; paint(); } });
    } else { var f = get(), i = f.indexOf(slug); if (i > -1) f.splice(i, 1); else f.push(slug); try { localStorage.setItem(key, JSON.stringify(f)); } catch (e) {} on = !on; paint(); }
  };
  paint();
});
</script>
<div class="m-cta" aria-label="Contact this provider">
  <?php if ($chatOn): ?><button class="btn btn-light" type="button" onclick="openChat()"><i class="fa-regular fa-comments"></i> Chat</button><?php endif; ?>
  <?php if ($showContact && $L['phone']): ?><a class="btn btn-light" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $L['phone'])) ?>"><i class="fa-solid fa-phone"></i> Call</a><?php endif; ?>
  <a class="btn" href="<?= e($L['booking_url'] ?: '#contact') ?>" <?= $L['booking_url'] ? 'target="_blank" rel="nofollow noopener"' : '' ?>><i class="fa-regular fa-calendar-check"></i> <?= $L['booking_url'] ? 'Book consultation' : 'Request info' ?></a>
</div>
<?php require 'includes/footer.php'; ?>
