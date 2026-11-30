<?php
require 'includes/init.php';

$slug = get('slug');
$m = db_one("SELECT p.*, u.id AS uid, u.name AS owner, u.email, u.status, u.plan_id, u.created_at AS joined, c.name AS city_name
             FROM member_profiles p JOIN users u ON u.id = p.user_id
             LEFT JOIN cities c ON c.id = p.city_id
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

// ---- Forms: contact (lead) ya review ----
if (is_post()) {
    csrf_check();
    $name = post('name');
    $email = post('email');

    if ($name === '' || !valid_email($email)) {
        flash('error', 'Naam aur sahi email zaroori hain.');
    } elseif (post('action') === 'contact') {
        $leadId = db_exec("INSERT INTO leads (name, email, phone, message, source) VALUES (?, ?, ?, ?, 'profile')",
            [$name, $email, post('phone'), post('message')]);
        db_exec("INSERT INTO lead_matches (lead_id, member_id) VALUES (?, ?)", [$leadId, (int)$m['uid']]);
        send_email($m['email'], 'new_lead', ['name' => $m['owner'], 'company' => $m['company'], 'lead_name' => $name, 'lead_email' => $email,
            'lead_phone' => post('phone'), 'lead_message' => post('message')]);
        flash('success', 'Your message has been sent. The business will contact you soon.');
    } elseif (post('action') === 'review') {
        $rating = max(1, min(5, (int)post('rating')));
        $status = setting('auto_approve_reviews') === '1' ? 'approved' : 'pending';
        db_exec("INSERT INTO reviews (member_id, name, email, rating, comment, status) VALUES (?, ?, ?, ?, ?, ?)",
            [(int)$m['uid'], $name, $email, $rating, post('comment'), $status]);
        flash('success', $status === 'approved' ? 'Thank you for your review!' : 'Thank you! Your review will appear after approval.');
    }
    redirect('profile.php?slug=' . urlencode($slug));
}

db_exec("UPDATE member_profiles SET views = views + 1 WHERE user_id = ?", [(int)$m['uid']]);

$cats = db_all("SELECT c.* FROM categories c JOIN member_categories mc ON mc.category_id = c.id WHERE mc.user_id = ? ORDER BY c.parent_id IS NOT NULL, c.name", [(int)$m['uid']]);
$photos = db_all("SELECT * FROM member_photos WHERE user_id = ? ORDER BY id", [(int)$m['uid']]);
$reviews = db_all("SELECT * FROM reviews WHERE member_id = ? AND status = 'approved' ORDER BY id DESC", [(int)$m['uid']]);
$posts = db_all("SELECT p.*, NULL AS company FROM posts p WHERE user_id = ? AND status = 'published' ORDER BY id DESC LIMIT 6", [(int)$m['uid']]);
$avg = $reviews ? array_sum(array_column($reviews, 'rating')) / count($reviews) : 0;
$dist = array_fill(1, 5, 0);
foreach ($reviews as $r) $dist[(int)$r['rating']]++;

$similar = [];
if ($cats) {
    require 'includes/search_query.php';
    $similar = db_all(member_select_sql() . " WHERE u.role='member' AND u.status='active' AND u.id <> ?
        AND EXISTS (SELECT 1 FROM member_categories x WHERE x.user_id = u.id AND x.category_id = ?) ORDER BY pl.search_priority DESC LIMIT 3",
        [(int)$m['uid'], (int)$cats[0]['id']]);
}

$pageTitle = $m['company'] . ($m['city_name'] ? ' - ' . $m['city_name'] : '');
$metaDesc = $m['tagline'] ?: mb_strimwidth(strip_tags((string)$m['about']), 0, 150);
require 'includes/header.php';
$showContact = $plan && $plan['show_contact'];
?>
<div class="profile-cover">
  <?php if ($m['cover']): ?><img src="<?= img_url($m['cover']) ?>" alt=""><?php endif; ?>
</div>

<div class="container profile-head">
  <div class="profile-head-card">
    <img class="profile-logo" src="<?= img_url($m['logo']) ?>" alt="<?= e($m['company']) ?>">
    <div class="profile-title">
      <h1><?= e($m['company']) ?>
        <?php if ($plan && $plan['search_priority'] > 0): ?><i class="fa-solid fa-circle-check" title="Verified"></i><?php endif; ?>
        <?php if ($plan && $plan['featured']): ?><span class="badge badge-featured"><i class="fa-solid fa-crown"></i> Featured</span><?php endif; ?>
      </h1>
      <?php if ($m['tagline']): ?><p class="muted" style="margin-bottom:8px"><?= e($m['tagline']) ?></p><?php endif; ?>
      <div class="meta">
        <?php if ($reviews): ?><span class="rating"><?= stars($avg) ?> <?= number_format($avg, 1) ?> <span class="muted">(<?= count($reviews) ?> reviews)</span></span><?php endif; ?>
        <?php if ($m['city_name']): ?><span><i class="fa-solid fa-location-dot"></i> <?= e($m['city_name']) ?></span><?php endif; ?>
        <span><i class="fa-regular fa-eye"></i> <?= number_format((int)$m['views']) ?> views</span>
      </div>
      <div class="tags"><?php foreach ($cats as $c): ?><a class="tag" href="<?= url('search.php?category=' . $c['id']) ?>"><i class="<?= e($c['icon']) ?>"></i> <?= e($c['name']) ?></a><?php endforeach; ?></div>
    </div>
    <div class="profile-actions">
      <?php if ($showContact && $m['phone']): ?><a class="btn" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $m['phone'])) ?>"><i class="fa-solid fa-phone"></i> Call Now</a><?php endif; ?>
      <a class="btn btn-light" href="#contact"><i class="fa-regular fa-envelope"></i> Message</a>
      <?php if ($showContact && $m['website']): ?><a class="btn btn-light" href="<?= e($m['website']) ?>" target="_blank" rel="nofollow noopener"><i class="fa-solid fa-globe"></i> Website</a><?php endif; ?>
    </div>
  </div>
  <nav class="profile-nav">
    <a href="#about">About</a>
    <?php if ($photos): ?><a href="#photos">Photos (<?= count($photos) ?>)</a><?php endif; ?>
    <a href="#reviews">Reviews (<?= count($reviews) ?>)</a>
    <?php if ($posts): ?><a href="#posts">Posts</a><?php endif; ?>
    <a href="#contact">Contact</a>
    <?php if (empty($m['claimed']) && setting('enable_claims', '1') === '1'): ?><a href="<?= url('claim.php?slug=' . urlencode($m['slug'])) ?>" style="margin-left:auto;color:var(--primary)"><i class="fa-solid fa-hand"></i> Claim this listing</a><?php endif; ?>
  </nav>
</div>

<div class="container layout-sidebar right">
  <div>
    <div class="card" id="about">
      <h2 class="card-title"><i class="fa-solid fa-circle-info"></i> About <?= e($m['company']) ?></h2>
      <p style="font-size:16px;color:var(--ink)"><?= nl2br(e($m['about'] ?: 'No description yet.')) ?></p>
      <div class="meta" style="margin-top:16px">
        <span><i class="fa-regular fa-calendar"></i> Member since <?= date('M Y', strtotime($m['joined'])) ?></span>
        <?php if ($plan): ?><span><i class="fa-solid fa-award"></i> <?= e($plan['name']) ?> Member</span><?php endif; ?>
      </div>
    </div>

    <?php if ($photos): ?>
    <div class="card" id="photos">
      <h2 class="card-title"><i class="fa-solid fa-images"></i> Photo Gallery</h2>
      <div class="gallery">
        <?php foreach ($photos as $ph): ?><a href="<?= img_url($ph['file']) ?>" target="_blank"><img src="<?= img_url($ph['file']) ?>" alt="" loading="lazy"></a><?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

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
        <p class="muted">No reviews yet. Be the first to review this business!</p>
      <?php endif; ?>
      <?php foreach ($reviews as $r): ?>
        <div class="review">
          <div class="avatar"><?= e(mb_strtoupper(mb_substr($r['name'], 0, 1))) ?></div>
          <div class="review-body">
            <div class="review-head"><div><b style="color:var(--ink)"><?= e($r['name']) ?></b> <?= stars($r['rating']) ?></div><span class="muted small"><?= date('M d, Y', strtotime($r['created_at'])) ?></span></div>
            <p style="margin:0"><?= nl2br(e($r['comment'])) ?></p>
            <?php if ($r['reply']): ?><div class="reply"><b><i class="fa-solid fa-reply"></i> Response from the owner</b><br><?= nl2br(e($r['reply'])) ?></div><?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>

      <h3 style="margin-top:24px">Write a review</h3>
      <form method="post" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="review">
        <label>Your rating</label>
        <div class="star-input">
          <?php for ($i = 5; $i >= 1; $i--): ?><input type="radio" id="star<?= $i ?>" name="rating" value="<?= $i ?>" <?= $i === 5 ? 'checked' : '' ?>><label for="star<?= $i ?>"><i class="fa-solid fa-star"></i></label><?php endfor; ?>
        </div>
        <div class="form-row">
          <div><label>Name</label><input type="text" name="name" required></div>
          <div><label>Email</label><input type="email" name="email" required></div>
        </div>
        <label>Your experience</label>
        <textarea name="comment" rows="4" required placeholder="Tell others about your experience..."></textarea>
        <button class="btn" type="submit"><i class="fa-solid fa-paper-plane"></i> Submit Review</button>
      </form>
    </div>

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
          <?php if ($m['address'] || $m['city_name']): ?><li><span class="ci"><i class="fa-solid fa-map-pin"></i></span><div><small>Address</small><?= e(trim($m['address'] . ($m['city_name'] ? ', ' . $m['city_name'] : ''), ', ')) ?></div></li><?php endif; ?>
          <?php if ($m['hours']): ?><li><span class="ci"><i class="fa-regular fa-clock"></i></span><div><small>Opening Hours</small><div class="hours"><?= e($m['hours']) ?></div></div></li><?php endif; ?>
        </ul>
        <?php if (!$showContact): ?><div class="locked"><i class="fa-solid fa-lock"></i> Phone & website are available on paid plans. Send a message below to contact this business.</div><?php endif; ?>
        <div class="social">
          <?php foreach (['facebook' => 'fa-facebook-f', 'instagram' => 'fa-instagram', 'linkedin' => 'fa-linkedin-in'] as $k => $icon): ?>
            <?php if ($m[$k]): ?><a href="<?= e($m[$k]) ?>" target="_blank" rel="nofollow noopener"><i class="fa-brands <?= $icon ?>"></i></a><?php endif; ?>
          <?php endforeach; ?>
        </div>
        <?php if ($m['address'] || $m['city_name']): ?>
          <iframe class="map" loading="lazy" src="https://maps.google.com/maps?q=<?= urlencode($m['address'] . ' ' . $m['city_name']) ?>&output=embed"></iframe>
        <?php endif; ?>
      </div>

      <div class="card" id="contact">
        <h3 class="card-title"><i class="fa-regular fa-paper-plane"></i> Send a Message</h3>
        <form method="post" class="form">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="contact">
          <input type="text" name="name" placeholder="Your name" required style="margin-bottom:10px">
          <input type="email" name="email" placeholder="Your email" required style="margin-bottom:10px">
          <input type="text" name="phone" placeholder="Phone (optional)" style="margin-bottom:10px">
          <textarea name="message" rows="4" placeholder="How can they help you?" required></textarea>
          <button class="btn btn-block" type="submit"><i class="fa-solid fa-paper-plane"></i> Send Message</button>
        </form>
      </div>
      <?= show_ad('profile_sidebar') ?>
    </div>
  </aside>
</div>

<?php if ($similar): ?>
<section class="section section-white">
  <div class="container">
    <div class="section-head"><div><h2>Similar businesses</h2><p>Other options you may like</p></div></div>
    <div class="grid grid-3"><?php foreach ($similar as $m) include 'includes/member_card.php'; ?></div>
  </div>
</section>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
