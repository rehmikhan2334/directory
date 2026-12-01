<?php
// Manage Listing: step-by-step listing builder
require '_init.php';
$id = (int)$me['id'];

// Create the listing row if it does not exist
if (!$myProfile) {
    db_exec("INSERT INTO member_profiles (user_id, company, slug) VALUES (?, ?, ?)", [$id, $me['name'], unique_slug('member_profiles', $me['name'], 0, 'user_id')]);
    $myProfile = db_one("SELECT * FROM member_profiles WHERE user_id = ?", [$id]);
}
$p = $myProfile;

require __DIR__ . '/../includes/listing_steps.php';
$legacy = ['details' => 'hours'];
$section = get('section');
$section = $legacy[$section] ?? $section;
if (!isset($steps[$section]) || $section === 'gallery') $section = 'basic';
$keys = array_keys($steps);
$pos = array_search($section, $keys, true);
$nextKey = $keys[$pos + 1] ?? null;
$prevKey = $pos > 0 ? $keys[$pos - 1] : null;
$stepUrl = fn($k) => $k === 'gallery' ? 'account/photos.php' : 'account/listing.php?section=' . $k;

if (is_post()) {
    csrf_check();
    $back = $stepUrl($section);

    if ($section === 'basic') {
        $company = post('company');
        if ($company === '') { flash('error', 'Practice / business name is required.'); redirect($back); }
        $website = post('website');
        if ($website !== '' && !preg_match('#^https?://#i', $website)) $website = 'https://' . $website;
        $pubEmail = post('public_email');
        if ($pubEmail !== '' && !valid_email($pubEmail)) $pubEmail = '';
        db_exec("UPDATE member_profiles SET company=?, slug=?, tagline=?, phone=?, website=?, public_email=? WHERE user_id=?",
            [$company, unique_slug('member_profiles', $company, $id, 'user_id'), post('tagline'), post('phone'), $website, $pubEmail, $id]);
        db_exec("UPDATE users SET name = ? WHERE id = ?", [post('name') ?: $me['name'], $id]);
    } elseif ($section === 'location') {
        $cityId = ((int)post('city_id')) ?: null;
        $lat = post('lat') !== '' ? max(-90, min(90, (float)post('lat'))) : null;
        $lng = post('lng') !== '' ? max(-180, min(180, (float)post('lng'))) : null;
        if (!plan_allows($myPlan, 'map')) { $lat = null; $lng = null; } // free plans: city centre only
        // No pin yet (or the city changed without moving the pin): use the city's centre
        if ($cityId && ($lat === null || ($cityId != $p['city_id'] && (string)$lat === (string)(float)$p['lat']))) {
            $cc = db_one("SELECT lat, lng FROM cities WHERE id = ?", [$cityId]);
            if ($cc && $cc['lat'] !== null) { $lat = $cc['lat']; $lng = $cc['lng']; }
        }
        $state = strtoupper(substr(post('state_code'), 0, 2));
        if ($state === '' && $cityId) $state = (string)db_val("SELECT state_code FROM cities WHERE id = ?", [$cityId]);
        db_exec("UPDATE member_profiles SET address=?, city_id=?, state_code=?, zip=?, lat=?, lng=? WHERE user_id=?",
            [post('address'), $cityId, $state, substr(post('zip'), 0, 20), $lat, $lng, $id]);
    } elseif ($section === 'categories') {
        // Plan limit counts main categories only; sub-categories (services) are unlimited
        $posted = array_map('intval', $_POST['categories'] ?? []);
        $parentIds = array_column(db_all("SELECT id FROM categories WHERE parent_id IS NULL"), 'id');
        $mainSel = array_values(array_filter($posted, fn($c) => in_array($c, $parentIds)));
        $keepMain = array_slice($mainSel, 0, (int)$myPlan['max_categories']);
        $selected = array_values(array_filter($posted, fn($c) => !in_array($c, $parentIds) || in_array($c, $keepMain)));
        db_exec("DELETE FROM member_categories WHERE user_id = ?", [$id]);
        foreach ($selected as $cid) db_exec("INSERT IGNORE INTO member_categories (user_id, category_id) VALUES (?, ?)", [$id, $cid]);
        if (count($mainSel) > (int)$myPlan['max_categories']) flash('info', 'Your plan allows ' . (int)$myPlan['max_categories'] . ' main categories. Upgrade to add more.');
    } elseif ($section === 'care') {
        db_exec("UPDATE member_profiles SET accepts_insurance=?, telehealth=?, accepting_new=? WHERE user_id=?",
            [post('accepts_insurance') ? 1 : 0, post('telehealth') ? 1 : 0, post('accepting_new') ? 1 : 0, $id]);
        db_exec("DELETE FROM member_treatments WHERE user_id = ?", [$id]);
        foreach (array_map('intval', $_POST['treatments'] ?? []) as $tid) db_exec("INSERT IGNORE INTO member_treatments (user_id, treatment_id) VALUES (?, ?)", [$id, $tid]);
    } elseif ($section === 'photo') {
        try {
            $logo = upload_image('logo', 'logos');
            $cover = upload_image('cover', 'covers');
        } catch (Exception $ex) { flash('error', $ex->getMessage()); redirect($back); }
        if ($logo) { delete_upload($p['logo']); db_exec("UPDATE member_profiles SET logo = ? WHERE user_id = ?", [$logo, $id]); }
        if ($cover) { delete_upload($p['cover']); db_exec("UPDATE member_profiles SET cover = ? WHERE user_id = ?", [$cover, $id]); }
        if (post('remove_logo')) { delete_upload($p['logo']); db_exec("UPDATE member_profiles SET logo = '' WHERE user_id = ?", [$id]); }
        if (post('remove_cover')) { delete_upload($p['cover']); db_exec("UPDATE member_profiles SET cover = '' WHERE user_id = ?", [$id]); }
    } elseif ($section === 'about') {
        $about = clean_html(post('about'));
        if (rich_text_length($about) < 100) {
            flash('error', 'Please write a description of at least 100 characters about your practice. It is required for your listing.');
            $_SESSION['about_draft'] = $about;
            redirect($back);
        }
        $_POST['about'] = $about;
        $yrs = post('experience_years') !== '' ? max(0, min(80, (int)post('experience_years'))) : null;
        db_exec("UPDATE member_profiles SET about = ?, experience_years = ?, experience = ? WHERE user_id = ?", [post('about'), $yrs, post('experience'), $id]);
    } elseif ($section === 'hours') {
        $booking = post('booking_url');
        if ($booking !== '' && !preg_match('#^https?://#i', $booking)) $booking = 'https://' . $booking;
        db_exec("UPDATE member_profiles SET hours=?, booking_url=? WHERE user_id=?", [post('hours'), $booking, $id]);
    } elseif ($section === 'social' && plan_allows($myPlan, 'social')) {
        $vals = [];
        foreach (['facebook', 'instagram', 'linkedin', 'twitter', 'youtube', 'tiktok'] as $k) {
            $v = trim(post($k));
            if ($v !== '' && !preg_match('#^https?://#i', $v)) $v = 'https://' . ltrim($v, '/');
            $vals[] = substr($v, 0, 255);
        }
        $vals[] = $id;
        db_exec("UPDATE member_profiles SET facebook=?, instagram=?, linkedin=?, twitter=?, youtube=?, tiktok=? WHERE user_id=?", $vals);
    }
    flash('success', $steps[$section][0] . ' saved.');
    redirect(post('go') === 'next' && $nextKey ? $stepUrl($nextKey) : $back);
}

$cities = db_all("SELECT * FROM cities ORDER BY name");
$categories = db_all("SELECT * FROM categories ORDER BY COALESCE(parent_id, id), parent_id IS NOT NULL, name");
$states = db_all("SELECT code, name FROM states ORDER BY name");
$treatments = db_all("SELECT * FROM treatments ORDER BY sort_order, name");
$myTreat = array_column(db_all("SELECT treatment_id FROM member_treatments WHERE user_id = ?", [$id]), 'treatment_id');
$myCats = array_column(db_all("SELECT category_id FROM member_categories WHERE user_id = ?", [$id]), 'category_id');

$pageTitle = 'Manage Listing';
$pageIcon = 'fa-solid fa-pen-ruler';
require '../includes/account_header.php';
listing_stepper($steps, $section);
?>
<form method="post" enctype="multipart/form-data" class="form wiz-form">
  <?= csrf_field() ?>
  <div class="wiz-card">
    <div class="wiz-card-head">
      <span class="wiz-num"><?= $pos + 1 ?></span>
      <div><h2><?= e($steps[$section][0]) ?></h2><p><?= e($steps[$section][2]) ?></p></div>
    </div>
    <div class="wiz-body">

  <?php if ($section === 'basic'): ?>
      <div class="form-row">
        <div><label>Practice / business name *</label><input type="text" name="company" value="<?= e($p['company']) ?>" required></div>
        <div><label>Contact person</label><input type="text" name="name" value="<?= e($me['name']) ?>"></div>
      </div>
      <label>Tagline <span class="muted small">(one line, shown in search results)</span></label>
      <input type="text" name="tagline" value="<?= e($p['tagline']) ?>" maxlength="255" placeholder="e.g. Supervised ketamine care with a medical team">
      <div class="form-row">
        <div><label>Phone</label><input type="text" name="phone" value="<?= e($p['phone']) ?>" placeholder="(555) 000-0000"></div>
        <div><label>Website</label><input type="text" name="website" value="<?= e($p['website']) ?>" placeholder="https://"></div>
      </div>
      <label>Public email <span class="muted small">(optional — enquiries always reach your login email)</span></label>
      <input type="email" name="public_email" value="<?= e($p['public_email'] ?? '') ?>">

  <?php elseif ($section === 'location'): ?>
      <div class="form-row">
        <div><label>Street address</label><input type="text" name="address" value="<?= e($p['address']) ?>"></div>
        <div><label>City</label>
          <select name="city_id"><option value="">Select city</option><?php foreach ($cities as $c): ?><option value="<?= $c['id'] ?>" <?= $p['city_id'] == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?><?= $c['state_code'] ? ', ' . e($c['state_code']) : '' ?></option><?php endforeach; ?></select></div>
      </div>
      <div class="form-row">
        <div><label>State</label>
          <select name="state_code"><option value="">Select state</option><?php foreach ($states as $st): ?><option value="<?= $st['code'] ?>" <?= ($p['state_code'] ?? '') === $st['code'] ? 'selected' : '' ?>><?= e($st['name']) ?></option><?php endforeach; ?></select></div>
        <div><label>ZIP code</label><input type="text" name="zip" value="<?= e($p['zip'] ?? '') ?>" maxlength="20" inputmode="numeric"></div>
      </div>
    <?php if (!plan_allows($myPlan, 'map')): ?>
      <div class="wiz-sub"><h3><i class="fa-solid fa-map-location-dot"></i> Map pin</h3>
      <?= upgrade_lock('Exact map pin is a paid feature', 'On your current plan patients see your city only. Upgrade to place an exact pin and show a map with directions on your listing.') ?>
      </div>
    <?php else: ?>
    <?php
      $gKey = trim((string)setting('google_maps_key', ''));
      $addrQ = trim(implode(', ', array_filter([$p['address'] ?? '', $p['zip'] ?? ''])));
      $defLat = (float)setting('map_default_lat', '31.5204'); $defLng = (float)setting('map_default_lng', '74.3587');
    ?>
    <div class="wiz-sub"><h3><i class="fa-solid fa-map-location-dot"></i> Map pin</h3>
      <p class="muted small"><?= $gKey ? 'Search your address, click the map or drag the red pin to set your exact location.' : 'Your pin on Google Maps. Use your current location, or paste coordinates from Google Maps (right-click the place → click the numbers to copy).' ?> This pin is shown on your listing and used for distance search.</p>
      <div class="gpick-tools">
        <?php if ($gKey): ?><div class="input-icon gpick-search"><i class="fa-solid fa-magnifying-glass"></i><input type="text" id="gpSearch" placeholder="Search address or place" autocomplete="off"></div><?php endif; ?>
        <input type="text" id="gpPaste" placeholder="Paste &quot;lat, lng&quot; from Google Maps" autocomplete="off" aria-label="Paste coordinates">
        <button type="button" class="btn btn-light btn-sm" id="gpMe"><i class="fa-solid fa-location-crosshairs"></i> Use my location</button>
      </div>
      <div class="gpick-map">
        <?php if ($gKey): ?><div id="pickMap"></div>
        <?php else: ?><iframe id="pickFrame" loading="lazy" title="Google map preview" referrerpolicy="no-referrer-when-downgrade" src=""></iframe><?php endif; ?>
      </div>
      <div class="form-row">
        <div><label>Latitude</label><input type="text" name="lat" id="latIn" value="<?= e($p['lat']) ?>" inputmode="decimal"></div>
        <div><label>Longitude</label><input type="text" name="lng" id="lngIn" value="<?= e($p['lng']) ?>" inputmode="decimal"></div>
      </div>
      <p class="help" id="gpMsg" aria-live="polite"></p>
    </div>
    <style>
      .gpick-tools{display:flex;flex-wrap:wrap;gap:10px;margin:0 0 12px}
      .gpick-tools .gpick-search{flex:1 1 260px;margin:0}
      .gpick-tools #gpPaste{flex:1 1 220px;margin:0}
      .gpick-map{position:relative;height:340px;border-radius:14px;overflow:hidden;border:1px solid var(--border);background:#e8eef0}
      .gpick-map #pickMap,.gpick-map iframe{width:100% !important;height:100% !important;border:0;display:block}
      @media (max-width:560px){.gpick-map{height:260px}}
    </style>
    <script>
    (function(){
      var latIn = document.getElementById('latIn'), lngIn = document.getElementById('lngIn'), msg = document.getElementById('gpMsg');
      var DEF = {lat: <?= $defLat ?>, lng: <?= $defLng ?>}, ADDR = <?= json_encode($addrQ, JSON_HEX_TAG) ?>;
      function cur(){ var a = parseFloat(latIn.value), b = parseFloat(lngIn.value); return (isFinite(a) && isFinite(b)) ? {lat: a, lng: b} : null; }
      function say(t){ msg.textContent = t || ''; }
      var api = { set: function(){} };
      function setPos(ll, pan){ latIn.value = (+ll.lat).toFixed(7); lngIn.value = (+ll.lng).toFixed(7); api.set(ll, pan); }
      window.__gpSet = setPos;
      document.getElementById('gpPaste').addEventListener('input', function(){
        var m = this.value.match(/(-?\d{1,2}(?:\.\d+)?)\s*[, ]\s*(-?\d{1,3}(?:\.\d+)?)/);
        if (m && Math.abs(m[1]) <= 90 && Math.abs(m[2]) <= 180) { setPos({lat: +m[1], lng: +m[2]}, true); say('Pin updated from pasted coordinates.'); }
      });
      document.getElementById('gpMe').addEventListener('click', function(){
        if (!navigator.geolocation) return say('Location is not available in this browser.');
        say('Finding your location…');
        navigator.geolocation.getCurrentPosition(function(p){ setPos({lat: p.coords.latitude, lng: p.coords.longitude}, true); say('Pin set to your current location.'); },
          function(){ say('Could not get your location. Allow location access, or paste coordinates.'); }, {enableHighAccuracy: true, timeout: 10000});
      });
      [latIn, lngIn].forEach(function(i){ i.addEventListener('change', function(){ var c = cur(); if (c) api.set(c, true); }); });

      <?php if ($gKey): ?>
      window.initPick = function(){
        var start = cur() || DEF;
        var map = new google.maps.Map(document.getElementById('pickMap'), {center: start, zoom: cur() ? 15 : 12, mapTypeControl: false, streetViewControl: false, fullscreenControl: true});
        var mk = new google.maps.Marker({position: start, map: map, draggable: true, animation: google.maps.Animation.DROP, title: 'Drag to your exact location'});
        api.set = function(ll, pan){ mk.setPosition(ll); if (pan) { map.panTo(ll); if (map.getZoom() < 14) map.setZoom(15); } };
        map.addListener('click', function(e){ setPos({lat: e.latLng.lat(), lng: e.latLng.lng()}); });
        mk.addListener('dragend', function(){ var p = mk.getPosition(); setPos({lat: p.lat(), lng: p.lng()}); });
        if (google.maps.places) {
          var ac = new google.maps.places.Autocomplete(document.getElementById('gpSearch'), {fields: ['geometry', 'formatted_address']});
          ac.addListener('place_changed', function(){ var pl = ac.getPlace(); if (pl.geometry) { var l = pl.geometry.location; setPos({lat: l.lat(), lng: l.lng()}, true); say('Pin moved to ' + (pl.formatted_address || 'the selected place') + '.'); } });
          document.getElementById('gpSearch').addEventListener('keydown', function(e){ if (e.key === 'Enter') e.preventDefault(); });
        }
      };
      window.gm_authFailure = function(){ say('Google Maps key was rejected. Check the key and its allowed websites in Google Cloud.'); };
      var s = document.createElement('script');
      s.src = 'https://maps.googleapis.com/maps/api/js?key=<?= rawurlencode($gKey) ?>&libraries=places&callback=initPick&loading=async';
      s.async = true; s.onerror = function(){ say('Google Maps could not load.'); }; document.head.appendChild(s);
      <?php else: ?>
      var fr = document.getElementById('pickFrame');
      api.set = function(ll){ fr.src = 'https://maps.google.com/maps?q=' + ll.lat + ',' + ll.lng + '&z=15&output=embed'; };
      var c0 = cur();
      if (c0) api.set(c0); else fr.src = 'https://maps.google.com/maps?q=' + encodeURIComponent(ADDR || (DEF.lat + ',' + DEF.lng)) + '&z=13&output=embed';
      <?php endif; ?>
    })();
    </script>
    <?php endif; ?>


  <?php elseif ($section === 'categories'): ?>
      <p class="help" style="margin-top:0">Choose up to <?= (int)$myPlan['max_categories'] ?> main categor<?= (int)$myPlan['max_categories'] === 1 ? 'y' : 'ies' ?>, then tick the services you offer. Services appear in the "Services &amp; treatments" section of your listing.</p>
      <div class="cat-groups">
        <?php foreach (array_filter($categories, fn($c) => !$c['parent_id']) as $pc): $kids = array_filter($categories, fn($c) => (int)$c['parent_id'] === (int)$pc['id']); ?>
          <div class="cat-group">
            <label class="check cat-main"><input type="checkbox" name="categories[]" value="<?= $pc['id'] ?>" <?= in_array($pc['id'], $myCats) ? 'checked' : '' ?>> <?= e($pc['name']) ?></label>
            <?php if ($kids): ?><div class="cat-subs">
              <?php foreach ($kids as $c): ?><label class="check"><input type="checkbox" name="categories[]" value="<?= $c['id'] ?>" <?= in_array($c['id'], $myCats) ? 'checked' : '' ?>> <?= e($c['name']) ?></label><?php endforeach; ?>
            </div><?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
      <script>
      document.querySelectorAll('.cat-group').forEach(function(g){
        var main = g.querySelector('.cat-main input');
        g.querySelectorAll('.cat-subs input').forEach(function(i){ i.addEventListener('change', function(){ if (i.checked) main.checked = true; }); });
        main.addEventListener('change', function(){ if (!main.checked) g.querySelectorAll('.cat-subs input').forEach(function(i){ i.checked = false; }); });
      });
      </script>

  <?php elseif ($section === 'care'): ?>
      <label style="margin-top:0">Conditions you treat <span class="muted small">(patients can filter search results by these)</span></label>
      <div class="chip-checks">
        <?php foreach ($treatments as $t): ?><label><input type="checkbox" name="treatments[]" value="<?= $t['id'] ?>" <?= in_array($t['id'], $myTreat) ? 'checked' : '' ?>><span><?= e($t['name']) ?></span></label><?php endforeach; ?>
      </div>
      <div class="wiz-sub"><h3><i class="fa-solid fa-circle-info"></i> Availability</h3>
        <label class="check"><span class="switch"><input type="checkbox" name="accepting_new" value="1" <?= !empty($p['accepting_new']) ? 'checked' : '' ?>><span></span></span> Accepting new patients</label>
        <label class="check"><span class="switch"><input type="checkbox" name="telehealth" value="1" <?= !empty($p['telehealth']) ? 'checked' : '' ?>><span></span></span> Telehealth consultations available</label>
        <label class="check"><span class="switch"><input type="checkbox" name="accepts_insurance" value="1" <?= !empty($p['accepts_insurance']) ? 'checked' : '' ?>><span></span></span> Accepts insurance (for some services)</label>
      </div>

  <?php elseif ($section === 'photo'): ?>
      <div class="grid grid-2">
        <div class="upload-box">
          <h3>Logo / profile photo</h3>
          <img src="<?= img_url($p['logo']) ?>" alt="" class="up-logo">
          <input type="file" name="logo" accept="image/*">
          <p class="help">Square image, at least 300×300px (JPG, PNG or WEBP, max <?= MAX_UPLOAD_MB ?>MB)</p>
          <?php if ($p['logo']): ?><label class="check"><input type="checkbox" name="remove_logo" value="1"> Remove photo</label><?php endif; ?>
        </div>
        <div class="upload-box">
          <h3>Cover photo</h3>
          <?php if ($p['cover']): ?><img class="up-cover" src="<?= img_url($p['cover']) ?>" alt=""><?php else: ?><div class="up-empty"><i class="fa-regular fa-image"></i>No cover photo yet</div><?php endif; ?>
          <input type="file" name="cover" accept="image/*">
          <p class="help">Wide image, 1400×500px recommended</p>
          <?php if ($p['cover']): ?><label class="check"><input type="checkbox" name="remove_cover" value="1"> Remove cover</label><?php endif; ?>
        </div>
      </div>

  <?php elseif ($section === 'about'): ?>
      <label style="margin-top:0">Write about you and your practice * <span class="muted small">(the "About" section of your listing — at least 100 characters)</span></label>
      <div class="tip-line"><i class="fa-regular fa-lightbulb"></i> Include your approach, your team, the conditions you help with and what to expect at a first visit. Please avoid promising outcomes or cures.</div>
      <?php $__draft = $_SESSION['about_draft'] ?? null; unset($_SESSION['about_draft']); ?>
      <textarea name="about" rows="12" data-rte data-min="100" aria-label="About your practice" placeholder="Start writing about your practice..."><?= e($__draft ?? (string)$p['about']) ?></textarea>
      <div class="wiz-sub"><h3><i class="fa-solid fa-award"></i> Experience</h3>
        <label>Years of experience</label>
        <input type="number" name="experience_years" min="0" max="80" value="<?= e($p['experience_years'] ?? '') ?>" placeholder="e.g. 10" style="max-width:200px">
        <label>Experience <span class="muted small">(background, training and approach — one paragraph per line)</span></label>
        <textarea name="experience" rows="6" placeholder="Describe your team's background, training and how long you have offered ketamine care..."><?= e($p['experience'] ?? '') ?></textarea>
      </div>
      <script src="<?= url('assets/js/rte.js') ?>?v=1"></script>

  <?php elseif ($section === 'hours'): ?>
      <label style="margin-top:0">Opening hours <span class="muted small">(one line per day or range)</span></label>
      <textarea name="hours" rows="6" placeholder="Mon–Fri: 9:00 AM – 6:00 PM&#10;Saturday: 10:00 AM – 2:00 PM&#10;Sunday: Closed"><?= e($p['hours']) ?></textarea>
      <label>Booking / appointment link <span class="muted small">(used by the "Book a Consultation" button)</span></label>
      <input type="text" name="booking_url" value="<?= e($p['booking_url'] ?? '') ?>" placeholder="https://calendly.com/...">

  <?php elseif ($section === 'social' && !plan_allows($myPlan, 'social')): ?>
      <?= upgrade_lock('Social media links are a paid feature', 'Upgrade your plan to show Facebook, Instagram, LinkedIn, X, YouTube and TikTok links on your listing.') ?>
  <?php elseif ($section === 'social'): ?>
      <div class="social-grid">
        <?php foreach (['facebook' => ['Facebook', 'fa-facebook-f', 'facebook.com/yourpractice'], 'instagram' => ['Instagram', 'fa-instagram', 'instagram.com/yourpractice'], 'linkedin' => ['LinkedIn', 'fa-linkedin-in', 'linkedin.com/company/yourpractice'], 'twitter' => ['X (Twitter)', 'fa-x-twitter', 'x.com/yourpractice'], 'youtube' => ['YouTube', 'fa-youtube', 'youtube.com/@yourpractice'], 'tiktok' => ['TikTok', 'fa-tiktok', 'tiktok.com/@yourpractice']] as $k => [$lb, $ic, $ph]): ?>
          <label class="soc-field soc-<?= $k ?>"><span class="soc-ic"><i class="fa-brands <?= $ic ?>"></i></span><span class="soc-in"><b><?= $lb ?></b><input type="text" name="<?= $k ?>" value="<?= e($p[$k] ?? '') ?>" placeholder="<?= e($ph) ?>"></span></label>
        <?php endforeach; ?>
      </div>
      <p class="help">Links appear as icons on your listing. Leave a field empty to hide it.</p>
  <?php endif; ?>

    </div>
    <div class="wiz-foot">
      <?php if ($prevKey): ?><a class="btn btn-light" href="<?= url($stepUrl($prevKey)) ?>"><i class="fa-solid fa-arrow-left"></i> Back</a><?php else: ?><span></span><?php endif; ?>
      <div class="wiz-foot-r">
        <button class="btn btn-light" type="submit" name="go" value="stay"><i class="fa-regular fa-floppy-disk"></i> Save</button>
        <?php if ($nextKey): ?><button class="btn" type="submit" name="go" value="next">Save &amp; continue <i class="fa-solid fa-arrow-right"></i></button><?php endif; ?>
      </div>
    </div>
  </div>
</form>
<?php require '../includes/account_footer.php'; ?>
