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
$L = $m; // listing (neeche $m similar cards mein reuse hota hai)

// ---- Forms: contact (lead) ya review ----
if (is_post()) {
    csrf_check();
    $name = post('name');
    $email = post('email');

    if ($name === '' || !valid_email($email)) {
        flash('error', 'Naam aur sahi email zaroori hain.');
    } elseif (post('action') === 'contact') {
        $leadId = db_exec("INSERT INTO leads (name, email, phone, message, source, user_id) VALUES (?, ?, ?, ?, 'profile', ?)",
            [$name, $email, post('phone'), post('message'), current_user()['id'] ?? null]);
        db_exec("INSERT INTO lead_matches (lead_id, member_id) VALUES (?, ?)", [$leadId, (int)$m['uid']]);
        send_email($m['email'], 'new_lead', ['name' => $m['owner'], 'company' => $m['company'], 'lead_name' => $name, 'lead_email' => $email,
            'lead_phone' => post('phone'), 'lead_message' => post('message')]);
        flash('success', 'Your message has been sent. The business will contact you soon.');
    } elseif (post('action') === 'review') {
        $rating = max(1, min(5, (int)post('rating')));
        $status = setting('auto_approve_reviews') === '1' ? 'approved' : 'pending';
        db_exec("INSERT INTO reviews (member_id, name, email, rating, comment, status, user_id) VALUES (?, ?, ?, ?, ?, ?, ?)",
            [(int)$m['uid'], $name, $email, $rating, post('comment'), $status, current_user()['id'] ?? null]);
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
$chatOn = setting('enable_chat', '1') === '1';
$verified = !empty($m['verified']);
?>
<div class="profile-cover">
  <?php if ($m['cover']): ?><img src="<?= img_url($m['cover']) ?>" alt=""><?php endif; ?>
</div>

<div class="container profile-head">
  <div class="profile-head-card">
    <img class="profile-logo" src="<?= img_url($m['logo']) ?>" alt="<?= e($m['company']) ?>">
    <div class="profile-title">
      <h1><?= e($m['company']) ?>
        <?php if ($verified): ?><i class="fa-solid fa-circle-check" title="Verified"></i><?php endif; ?>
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
      <button class="fav-btn" type="button" data-fav="<?= e($m['slug']) ?>" title="Save to favourites" aria-label="Save"><i class="fa-regular fa-heart"></i></button>
      <a class="btn" href="<?= e($m['booking_url'] ?: '#contact') ?>" <?= $m['booking_url'] ? 'target="_blank" rel="nofollow noopener"' : '' ?>><i class="fa-regular fa-calendar-check"></i> Book a Consultation</a>
      <?php if ($chatOn): ?><button class="btn btn-light" type="button" onclick="openChat()"><i class="fa-regular fa-comments"></i> Chat Now</button><?php endif; ?>
      <?php if ($showContact && $m['website']): ?><a class="btn btn-light" href="<?= e($m['website']) ?>" target="_blank" rel="nofollow noopener"><i class="fa-solid fa-globe"></i> Visit Website</a><?php endif; ?>
      <?php if ($showContact && $m['phone']): ?><a class="btn btn-light" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $m['phone'])) ?>"><i class="fa-solid fa-phone"></i> Call</a><?php endif; ?>
    </div>
  </div>
  <nav class="profile-nav">
    <a href="#about">About</a>
    <?php if ($photos): ?><a href="#photos">Photos (<?= count($photos) ?>)</a><?php endif; ?>
    <a href="#reviews">Reviews (<?= count($reviews) ?>)</a>
    <a href="#location">Location</a>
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
      <?php if ($reviews): ?>
      <h3 style="margin-top:22px">What customers are saying</h3>
      <div class="slider" data-slider>
        <button class="slide-btn prev" type="button" aria-label="Previous"><i class="fa-solid fa-chevron-left"></i></button>
        <div class="slider-track review-track">
        <?php foreach ($reviews as $r): ?>
          <div class="quote-card">
            <div class="quote-who"><div class="avatar"><?= e(mb_strtoupper(mb_substr($r['name'], 0, 1))) ?></div><div><b style="color:var(--ink)"><?= e($r['name']) ?></b><br><span class="badge" style="padding:2px 8px;font-size:11px;background:var(--primary-soft);color:var(--primary)"><i class="fa-solid fa-check"></i> Verified Review</span></div></div>
            <div style="margin-top:12px"><?= stars($r['rating']) ?> <span class="muted small"><?= date('M d, Y', strtotime($r['created_at'])) ?></span></div>
            <p class="clamp4"><?= nl2br(e($r['comment'])) ?></p>
            <?php if ($r['reply']): ?><div class="reply"><b><i class="fa-solid fa-reply"></i> Owner</b><br><?= nl2br(e($r['reply'])) ?></div><?php endif; ?>
          </div>
        <?php endforeach; ?>
        </div>
        <button class="slide-btn next" type="button" aria-label="Next"><i class="fa-solid fa-chevron-right"></i></button>
      </div>
      <?php endif; ?>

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

    <?php $mapQ = trim(($m['lat'] !== null ? $m['lat'] . ',' . $m['lng'] : $m['address'] . ' ' . $m['city_name'])); if ($mapQ !== ''): ?>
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
        <?php if ($chatOn): ?><button class="btn btn-block" type="button" onclick="openChat()" style="margin-top:16px"><i class="fa-regular fa-comments"></i> Chat with us</button><?php endif; ?>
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
<?php if ($chatOn): ?>
<button class="chat-fab" type="button" onclick="openChat()"><span class="dot"></span> Chat with us</button>
<div class="chat-widget" id="chatWidget">
  <div class="cw-head"><img src="<?= img_url($L['logo']) ?>" alt=""><div><b><?= e($L['company']) ?></b><span>Usually replies within a few hours</span></div><button class="cw-close" type="button" onclick="closeChat()" aria-label="Close"><i class="fa-solid fa-xmark"></i></button></div>
  <div class="cw-start" id="cwStart">
    <p class="small muted" style="margin:0">Start a conversation. We'll reply here and by email.</p>
    <input type="text" id="cwName" placeholder="Your name">
    <input type="email" id="cwEmail" placeholder="Your email">
    <textarea id="cwFirst" rows="3" placeholder="Your message..."></textarea>
    <div class="cw-err" id="cwErr"></div>
    <button class="btn btn-block" type="button" id="cwStartBtn"><i class="fa-solid fa-paper-plane"></i> Start Chat</button>
  </div>
  <div id="cwChat" style="display:none;flex-direction:column">
    <div class="chat-body" id="cwBody"></div>
    <form class="chat-form" id="cwForm"><textarea id="cwInput" placeholder="Type a message..."></textarea><button class="btn" type="submit"><i class="fa-solid fa-paper-plane"></i></button></form>
  </div>
</div>
<script>
(function(){
  var API = <?= json_encode(url('chat.php')) ?>, MID = <?= (int)$L['uid'] ?>, CSRF = <?= json_encode(csrf_token()) ?>;
  var w = document.getElementById('chatWidget'), body = document.getElementById('cwBody'), conv = null, timer = null;
  function esc(s){ var d=document.createElement('div'); d.textContent=s; return d.innerHTML; }
  function lastId(){ var b=body.querySelectorAll('.bubble'); return b.length ? +b[b.length-1].dataset.id : 0; }
  function add(list){ list.forEach(function(m){ if (body.querySelector('[data-id="'+m.id+'"]')) return;
    body.insertAdjacentHTML('beforeend','<div class="bubble '+(m.sender==='visitor'?'me':'them')+'" data-id="'+m.id+'">'+esc(m.body)+'<small>'+m.time+'</small></div>'); });
    if (list.length) body.scrollTop = body.scrollHeight; }
  function showChat(c, msgs){ conv = c; document.getElementById('cwStart').style.display='none'; var ch=document.getElementById('cwChat'); ch.style.display='flex'; add(msgs||[]);
    clearInterval(timer); timer = setInterval(function(){ fetch(API+'?action=poll&conversation_id='+conv.id+'&after='+lastId(),{credentials:'same-origin'}).then(r=>r.json()).then(d=>{ if(d.messages) add(d.messages); }); }, 4000); }
  function post(data){ var fd=new FormData(); for (var k in data) fd.append(k, data[k]); fd.append('csrf', CSRF); return fetch(API,{method:'POST',body:fd,credentials:'same-origin'}).then(r=>r.json()); }
  window.openChat = function(){ w.classList.add('open'); if (!conv) fetch(API+'?action=find&member_id='+MID,{credentials:'same-origin'}).then(r=>r.json()).then(d=>{ if (d.conversation) showChat(d.conversation, d.messages); }); };
  window.closeChat = function(){ w.classList.remove('open'); };
  document.getElementById('cwStartBtn').onclick = function(){
    var err = document.getElementById('cwErr'); err.textContent='';
    post({action:'start', member_id:MID, name:document.getElementById('cwName').value, email:document.getElementById('cwEmail').value, message:document.getElementById('cwFirst').value})
      .then(function(d){ if (d.error) err.textContent = d.error; else showChat(d.conversation, d.messages); });
  };
  document.getElementById('cwForm').addEventListener('submit', function(e){ e.preventDefault(); var i=document.getElementById('cwInput'), t=i.value.trim(); if(!t||!conv) return; i.value='';
    post({action:'send', conversation_id:conv.id, message:t, after:lastId()}).then(function(d){ if (d.messages) add(d.messages); }); });
  document.getElementById('cwInput').addEventListener('keydown', function(e){ if (e.key==='Enter' && !e.shiftKey){ e.preventDefault(); document.getElementById('cwForm').requestSubmit(); } });
})();
</script>
<?php endif; ?>
<script>
document.querySelectorAll('[data-slider]').forEach(function(sl){ var tr = sl.querySelector('.slider-track');
  sl.querySelector('.prev').onclick = function(){ tr.scrollBy({left: -tr.clientWidth * 0.9, behavior: 'smooth'}); };
  sl.querySelector('.next').onclick = function(){ tr.scrollBy({left: tr.clientWidth * 0.9, behavior: 'smooth'}); }; });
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
<?php require 'includes/footer.php'; ?>
