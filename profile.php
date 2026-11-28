<?php
require 'includes/init.php';

$slug = get('slug');
$m = db_one("SELECT p.*, u.id AS uid, u.name AS owner, u.email, u.status, u.plan_id, c.name AS city_name
             FROM member_profiles p JOIN users u ON u.id = p.user_id
             LEFT JOIN cities c ON c.id = p.city_id
             WHERE p.slug = ? AND u.role = 'member'", [$slug]);

if (!$m || ($m['status'] !== 'active' && !is_admin() && (current_user()['id'] ?? 0) != $m['uid'])) {
    http_response_code(404);
    $pageTitle = 'Not found';
    require 'includes/header.php';
    echo '<div class="container section"><div class="card empty">Listing nahi mili.</div></div>';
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
        flash('success', 'Aapka message bhej diya gaya hai.');
    } elseif (post('action') === 'review') {
        $rating = max(1, min(5, (int)post('rating')));
        $status = setting('auto_approve_reviews') === '1' ? 'approved' : 'pending';
        db_exec("INSERT INTO reviews (member_id, name, email, rating, comment, status) VALUES (?, ?, ?, ?, ?, ?)",
            [(int)$m['uid'], $name, $email, $rating, post('comment'), $status]);
        flash('success', $status === 'approved' ? 'Review shukriya!' : 'Review shukriya! Approval ke baad show hoga.');
    }
    redirect('profile.php?slug=' . urlencode($slug));
}

db_exec("UPDATE member_profiles SET views = views + 1 WHERE user_id = ?", [(int)$m['uid']]);

$cats = db_all("SELECT c.* FROM categories c JOIN member_categories mc ON mc.category_id = c.id WHERE mc.user_id = ?", [(int)$m['uid']]);
$photos = db_all("SELECT * FROM member_photos WHERE user_id = ? ORDER BY id DESC", [(int)$m['uid']]);
$reviews = db_all("SELECT * FROM reviews WHERE member_id = ? AND status = 'approved' ORDER BY id DESC", [(int)$m['uid']]);
$posts = db_all("SELECT * FROM posts WHERE user_id = ? AND status = 'published' ORDER BY id DESC LIMIT 6", [(int)$m['uid']]);
$avg = $reviews ? array_sum(array_column($reviews, 'rating')) / count($reviews) : 0;

$pageTitle = $m['company'];
$metaDesc = $m['tagline'] ?: mb_strimwidth(strip_tags((string)$m['about']), 0, 150);
require 'includes/header.php';
?>
<section class="profile-head">
  <div class="container profile-head-inner">
    <img class="profile-logo" src="<?= img_url($m['logo']) ?>" alt="<?= e($m['company']) ?>">
    <div>
      <h1><?= e($m['company']) ?> <?php if ($plan && $plan['featured']): ?><span class="badge-featured"><i class="fa-solid fa-crown"></i> Featured</span><?php endif; ?></h1>
      <?php if ($m['tagline']): ?><p class="muted"><?= e($m['tagline']) ?></p><?php endif; ?>
      <div class="meta">
        <?php if ($m['city_name']): ?><span><i class="fa-solid fa-location-dot"></i> <?= e($m['city_name']) ?></span><?php endif; ?>
        <?php if ($reviews): ?><span><?= stars($avg) ?> <?= number_format($avg, 1) ?> (<?= count($reviews) ?> reviews)</span><?php endif; ?>
      </div>
      <div class="tags">
        <?php foreach ($cats as $c): ?><a class="tag" href="<?= url('search.php?category=' . $c['id']) ?>"><?= e($c['name']) ?></a><?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<div class="container layout-sidebar right">
  <div>
    <div class="card">
      <h2>About</h2>
      <p><?= nl2br(e($m['about'])) ?></p>
    </div>

    <?php if ($photos): ?>
    <div class="card">
      <h2>Photos</h2>
      <div class="gallery">
        <?php foreach ($photos as $ph): ?><a href="<?= img_url($ph['file']) ?>" target="_blank"><img src="<?= img_url($ph['file']) ?>" alt=""></a><?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <?php if ($posts): ?>
    <div class="card">
      <h2>Posts</h2>
      <?php foreach ($posts as $p): ?>
        <div class="row-item"><span class="tag"><?= e(post_types()[$p['type']]) ?></span> <a href="<?= url('post.php?id=' . $p['id']) ?>"><?= e($p['title']) ?></a></div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="card">
      <h2>Reviews</h2>
      <?php if (!$reviews): ?><p class="muted">Abhi koi review nahi. Pehla review aap likhein!</p><?php endif; ?>
      <?php foreach ($reviews as $r): ?>
        <div class="review">
          <strong><?= e($r['name']) ?></strong> <?= stars($r['rating']) ?>
          <span class="muted small"><?= date('M d, Y', strtotime($r['created_at'])) ?></span>
          <p><?= nl2br(e($r['comment'])) ?></p>
          <?php if ($r['reply']): ?><div class="reply"><strong>Owner reply:</strong> <?= nl2br(e($r['reply'])) ?></div><?php endif; ?>
        </div>
      <?php endforeach; ?>

      <h3>Write a Review</h3>
      <form method="post" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="review">
        <div class="form-row">
          <input type="text" name="name" placeholder="Your name" required>
          <input type="email" name="email" placeholder="Your email" required>
        </div>
        <select name="rating">
          <?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>"><?= $i ?> Star<?= $i > 1 ? 's' : '' ?></option><?php endfor; ?>
        </select>
        <textarea name="comment" rows="4" placeholder="Your experience" required></textarea>
        <button class="btn" type="submit">Submit Review</button>
      </form>
    </div>
  </div>

  <aside>
    <div class="card">
      <h3>Contact Info</h3>
      <?php if ($plan && $plan['show_contact']): ?>
        <?php if ($m['phone']): ?><p><i class="fa-solid fa-phone"></i> <a href="tel:<?= e($m['phone']) ?>"><?= e($m['phone']) ?></a></p><?php endif; ?>
        <?php if ($m['website']): ?><p><i class="fa-solid fa-globe"></i> <a href="<?= e($m['website']) ?>" target="_blank" rel="nofollow noopener">Visit Website</a></p><?php endif; ?>
      <?php endif; ?>
      <?php if ($m['address']): ?><p><i class="fa-solid fa-map-pin"></i> <?= e($m['address']) ?><?= $m['city_name'] ? ', ' . e($m['city_name']) : '' ?></p><?php endif; ?>
      <div class="social">
        <?php foreach (['facebook' => 'fa-facebook', 'instagram' => 'fa-instagram', 'linkedin' => 'fa-linkedin'] as $k => $icon): ?>
          <?php if ($m[$k]): ?><a href="<?= e($m[$k]) ?>" target="_blank" rel="nofollow noopener"><i class="fa-brands <?= $icon ?>"></i></a><?php endif; ?>
        <?php endforeach; ?>
      </div>
      <?php if ($m['address']): ?>
        <iframe class="map" loading="lazy" src="https://maps.google.com/maps?q=<?= urlencode($m['address'] . ' ' . $m['city_name']) ?>&output=embed"></iframe>
      <?php endif; ?>
    </div>

    <div class="card">
      <h3>Send a Message</h3>
      <form method="post" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="contact">
        <input type="text" name="name" placeholder="Your name" required>
        <input type="email" name="email" placeholder="Your email" required>
        <input type="text" name="phone" placeholder="Phone (optional)">
        <textarea name="message" rows="4" placeholder="How can they help you?" required></textarea>
        <button class="btn btn-block" type="submit">Send Message</button>
      </form>
    </div>
  </aside>
</div>
<?php require 'includes/footer.php'; ?>
