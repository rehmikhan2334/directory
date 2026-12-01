<?php
// Manage Listing: Basic Information / Profile Photo / Additional Details / About Me
require '_init.php';
$id = (int)$me['id'];

$sections = [
    'basic'   => ['Basic Information', 'fa-solid fa-id-card'],
    'photo'   => ['Profile Photo & Cover', 'fa-solid fa-image'],
    'care'    => ['Services & Treatments', 'fa-solid fa-notes-medical'],
    'details' => ['Additional Details', 'fa-solid fa-list-check'],
    'about'   => ['About Me', 'fa-solid fa-align-left'],
];
$section = isset($sections[get('section')]) ? get('section') : 'basic';

// Create the listing row if it does not exist
if (!$myProfile) {
    db_exec("INSERT INTO member_profiles (user_id, company, slug) VALUES (?, ?, ?)", [$id, $me['name'], unique_slug('member_profiles', $me['name'], 0, 'user_id')]);
    $myProfile = db_one("SELECT * FROM member_profiles WHERE user_id = ?", [$id]);
}
$p = $myProfile;

if (is_post()) {
    csrf_check();
    $back = 'account/listing.php?section=' . $section;

    if ($section === 'basic') {
        $company = post('company');
        if ($company === '') {
            flash('error', 'Practice / business name is required.');
            redirect($back);
        }
        $website = post('website');
        if ($website !== '' && !preg_match('#^https?://#i', $website)) $website = 'https://' . $website;
        $cityId = ((int)post('city_id')) ?: null;
        // If the city changed and no map location is set, use the city's centre
        $lat = $p['lat'];
        $lng = $p['lng'];
        if ($cityId && ($cityId != $p['city_id'] || $lat === null)) {
            $cc = db_one("SELECT lat, lng FROM cities WHERE id = ?", [$cityId]);
            if ($cc && $cc['lat'] !== null) { $lat = $cc['lat']; $lng = $cc['lng']; }
        }
        $state = strtoupper(substr(post('state_code'), 0, 2));
        if ($state === '' && $cityId) $state = (string)db_val("SELECT state_code FROM cities WHERE id = ?", [$cityId]);
        $pubEmail = post('public_email');
        if ($pubEmail !== '' && !valid_email($pubEmail)) $pubEmail = '';
        db_exec("UPDATE member_profiles SET company=?, slug=?, tagline=?, phone=?, website=?, address=?, city_id=?, lat=?, lng=?, state_code=?, zip=?, public_email=? WHERE user_id=?",
            [$company, unique_slug('member_profiles', $company, $id, 'user_id'), post('tagline'), post('phone'), $website, post('address'), $cityId, $lat, $lng, $state, substr(post('zip'), 0, 20), $pubEmail, $id]);
        db_exec("UPDATE users SET name = ? WHERE id = ?", [post('name') ?: $me['name'], $id]);

        // Plan limit counts main categories only; sub-categories (services) are unlimited
        $posted = array_map('intval', $_POST['categories'] ?? []);
        $parentIds = array_column(db_all("SELECT id FROM categories WHERE parent_id IS NULL"), 'id');
        $mainSel = array_values(array_filter($posted, fn($c) => in_array($c, $parentIds)));
        $keepMain = array_slice($mainSel, 0, (int)$myPlan['max_categories']);
        $selected = array_values(array_filter($posted, fn($c) => !in_array($c, $parentIds) || in_array($c, $keepMain)));
        db_exec("DELETE FROM member_categories WHERE user_id = ?", [$id]);
        foreach ($selected as $cid) db_exec("INSERT IGNORE INTO member_categories (user_id, category_id) VALUES (?, ?)", [$id, $cid]);
        if (count($mainSel) > (int)$myPlan['max_categories']) {
            flash('info', 'Your plan allows ' . (int)$myPlan['max_categories'] . ' categories. Upgrade to add more.');
        }
    } elseif ($section === 'photo') {
        try {
            $logo = upload_image('logo', 'logos');
            $cover = upload_image('cover', 'covers');
        } catch (Exception $ex) {
            flash('error', $ex->getMessage());
            redirect($back);
        }
        if ($logo) { delete_upload($p['logo']); db_exec("UPDATE member_profiles SET logo = ? WHERE user_id = ?", [$logo, $id]); }
        if ($cover) { delete_upload($p['cover']); db_exec("UPDATE member_profiles SET cover = ? WHERE user_id = ?", [$cover, $id]); }
        if (post('remove_logo')) { delete_upload($p['logo']); db_exec("UPDATE member_profiles SET logo = '' WHERE user_id = ?", [$id]); }
        if (post('remove_cover')) { delete_upload($p['cover']); db_exec("UPDATE member_profiles SET cover = '' WHERE user_id = ?", [$id]); }
    } elseif ($section === 'care') {
        db_exec("UPDATE member_profiles SET services=?, credentials=?, accepts_insurance=?, telehealth=?, accepting_new=? WHERE user_id=?",
            [post('services'), post('credentials'), post('accepts_insurance') ? 1 : 0, post('telehealth') ? 1 : 0, post('accepting_new') ? 1 : 0, $id]);
        db_exec("DELETE FROM member_treatments WHERE user_id = ?", [$id]);
        foreach (array_map('intval', $_POST['treatments'] ?? []) as $tid) db_exec("INSERT IGNORE INTO member_treatments (user_id, treatment_id) VALUES (?, ?)", [$id, $tid]);
    } elseif ($section === 'details') {
        $booking = post('booking_url');
        if ($booking !== '' && !preg_match('#^https?://#i', $booking)) $booking = 'https://' . $booking;
        $lat = post('lat') !== '' ? max(-90, min(90, (float)post('lat'))) : null;
        $lng = post('lng') !== '' ? max(-180, min(180, (float)post('lng'))) : null;
        db_exec("UPDATE member_profiles SET hours=?, booking_url=?, facebook=?, instagram=?, linkedin=?, lat=?, lng=? WHERE user_id=?",
            [post('hours'), $booking, post('facebook'), post('instagram'), post('linkedin'), $lat, $lng, $id]);
    } elseif ($section === 'about') {
        $yrs = post('experience_years') !== '' ? max(0, min(80, (int)post('experience_years'))) : null;
        db_exec("UPDATE member_profiles SET about = ?, experience_years = ?, experience = ? WHERE user_id = ?", [post('about'), $yrs, post('experience'), $id]);
    }
    flash('success', $sections[$section][0] . ' saved.');
    redirect($back);
}

$cities = db_all("SELECT * FROM cities ORDER BY name");
$categories = db_all("SELECT * FROM categories ORDER BY COALESCE(parent_id, id), parent_id IS NOT NULL, name");
$states = db_all("SELECT code, name FROM states ORDER BY name");
$treatments = db_all("SELECT * FROM treatments ORDER BY sort_order, name");
$myTreat = array_column(db_all("SELECT treatment_id FROM member_treatments WHERE user_id = ?", [$id]), 'treatment_id');
$myCats = array_column(db_all("SELECT category_id FROM member_categories WHERE user_id = ?", [$id]), 'category_id');

$pageTitle = $sections[$section][0];
$pageIcon = $sections[$section][1];
require '../includes/account_header.php';
?>
<div class="sec-tabs">
  <?php foreach ($sections as $k => [$l, $ic]): ?><a class="<?= $k === $section ? 'active' : '' ?>" href="?section=<?= $k ?>"><i class="<?= $ic ?>"></i> <?= e($l) ?></a><?php endforeach; ?>
</div>

<form method="post" enctype="multipart/form-data" class="form">
  <?= csrf_field() ?>

  <?php if ($section === 'basic'): ?>
    <div class="panel"><div class="panel-head"><h2><i class="fa-solid fa-house-medical"></i> Practice</h2></div><div class="panel-body">
      <div class="form-row">
        <div><label>Practice / Business Name *</label><input type="text" name="company" value="<?= e($p['company']) ?>" required></div>
        <div><label>Contact Person</label><input type="text" name="name" value="<?= e($me['name']) ?>"></div>
      </div>
      <label>Tagline <span class="muted small">(shown in search results)</span></label>
      <input type="text" name="tagline" value="<?= e($p['tagline']) ?>" maxlength="255">
      <div class="form-row">
        <div><label>Phone</label><input type="text" name="phone" value="<?= e($p['phone']) ?>"></div>
        <div><label>Website</label><input type="text" name="website" value="<?= e($p['website']) ?>"></div>
      </div>
      <div class="form-row">
        <div><label>Street Address</label><input type="text" name="address" value="<?= e($p['address']) ?>"></div>
        <div><label>City</label>
          <select name="city_id"><option value="">Select city</option><?php foreach ($cities as $c): ?><option value="<?= $c['id'] ?>" <?= $p['city_id'] == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?><?= $c['state_code'] ? ', ' . e($c['state_code']) : '' ?></option><?php endforeach; ?></select></div>
      </div>
      <div class="form-row">
        <div><label>State</label>
          <select name="state_code"><option value="">Select state</option><?php foreach ($states as $st): ?><option value="<?= $st['code'] ?>" <?= ($p['state_code'] ?? '') === $st['code'] ? 'selected' : '' ?>><?= e($st['name']) ?></option><?php endforeach; ?></select></div>
        <div><label>ZIP code</label><input type="text" name="zip" value="<?= e($p['zip'] ?? '') ?>" maxlength="20" inputmode="numeric"></div>
      </div>
      <label>Public email <span class="muted small">(optional — shown on your profile; enquiries always reach your login email)</span></label>
      <input type="email" name="public_email" value="<?= e($p['public_email'] ?? '') ?>">
    </div></div>
    <div class="panel"><div class="panel-head"><h2><i class="fa-solid fa-layer-group"></i> Categories &amp; services</h2></div><div class="panel-body">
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
      <style>
        .cat-groups{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:14px}
        .cat-group{border:1px solid var(--border);border-radius:12px;padding:12px 14px}
        .cat-main{font-weight:700}
        .cat-subs{display:grid;gap:2px;margin:6px 0 0 4px;padding-left:12px;border-left:2px solid var(--border)}
      </style>
      <script>
      document.querySelectorAll('.cat-group').forEach(function(g){
        var main = g.querySelector('.cat-main input');
        g.querySelectorAll('.cat-subs input').forEach(function(i){ i.addEventListener('change', function(){ if (i.checked) main.checked = true; }); });
        main.addEventListener('change', function(){ if (!main.checked) g.querySelectorAll('.cat-subs input').forEach(function(i){ i.checked = false; }); });
      });
      </script>
    </div></div>

  <?php elseif ($section === 'photo'): ?>
    <div class="grid grid-2">
      <div class="panel" style="margin:0"><div class="panel-head"><h2><i class="fa-solid fa-circle-user"></i> Logo / Profile Photo</h2></div><div class="panel-body center">
        <img src="<?= img_url($p['logo']) ?>" alt="" style="width:160px !important;height:160px !important;max-width:160px !important;border-radius:50%;object-fit:cover;margin:0 auto 16px;border:4px solid var(--primary-soft)">
        <input type="file" name="logo" accept="image/*">
        <p class="help">Square image, at least 300×300px (JPG/PNG/WEBP, max <?= MAX_UPLOAD_MB ?>MB)</p>
        <?php if ($p['logo']): ?><label class="check" style="justify-content:center"><input type="checkbox" name="remove_logo" value="1"> Remove photo</label><?php endif; ?>
      </div></div>
      <div class="panel" style="margin:0"><div class="panel-head"><h2><i class="fa-solid fa-panorama"></i> Cover Photo</h2></div><div class="panel-body">
        <?php if ($p['cover']): ?><img class="thumb-wide" src="<?= img_url($p['cover']) ?>" alt="" style="height:160px !important"><?php else: ?><div class="empty" style="padding:40px;border:2px dashed var(--border);border-radius:12px;margin-bottom:12px"><i class="fa-regular fa-image"></i>No cover photo</div><?php endif; ?>
        <input type="file" name="cover" accept="image/*">
        <p class="help">Wide image, 1400×500px recommended</p>
        <?php if ($p['cover']): ?><label class="check"><input type="checkbox" name="remove_cover" value="1"> Remove cover</label><?php endif; ?>
      </div></div>
    </div>

  <?php elseif ($section === 'care'): ?>
    <div class="panel"><div class="panel-head"><h2><i class="fa-solid fa-notes-medical"></i> Conditions &amp; treatments</h2></div><div class="panel-body">
      <p class="muted small">Select the conditions you treat. Patients can filter search results by these.</p>
      <div class="checks">
        <?php foreach ($treatments as $t): ?><label class="check"><input type="checkbox" name="treatments[]" value="<?= $t['id'] ?>" <?= in_array($t['id'], $myTreat) ? 'checked' : '' ?>> <?= e($t['name']) ?></label><?php endforeach; ?>
      </div>
    </div></div>
    <div class="grid grid-2">
      <div class="panel" style="margin:0"><div class="panel-head"><h2><i class="fa-solid fa-list-ul"></i> Services offered</h2></div><div class="panel-body">
        <label>One service per line</label>
        <textarea name="services" rows="7" placeholder="IV ketamine infusions&#10;Esketamine (Spravato)&#10;Integration therapy"><?= e($p['services'] ?? '') ?></textarea>
      </div></div>
      <div class="panel" style="margin:0"><div class="panel-head"><h2><i class="fa-solid fa-user-doctor"></i> Credentials</h2></div><div class="panel-body">
        <label>Licences, board certifications, memberships (one per line)</label>
        <textarea name="credentials" rows="7" placeholder="MD, Board-certified anesthesiologist&#10;Licensed in Texas"><?= e($p['credentials'] ?? '') ?></textarea>
        <p class="help">Only list credentials you can document. Our team may ask for proof before showing a verified badge.</p>
      </div></div>
    </div>
    <div class="panel" style="margin-top:24px"><div class="panel-head"><h2><i class="fa-solid fa-circle-info"></i> Availability</h2></div><div class="panel-body">
      <label class="check"><span class="switch"><input type="checkbox" name="accepting_new" value="1" <?= !empty($p['accepting_new']) ? 'checked' : '' ?>><span></span></span> Accepting new patients</label>
      <label class="check"><span class="switch"><input type="checkbox" name="telehealth" value="1" <?= !empty($p['telehealth']) ? 'checked' : '' ?>><span></span></span> Telehealth consultations available</label>
      <label class="check"><span class="switch"><input type="checkbox" name="accepts_insurance" value="1" <?= !empty($p['accepts_insurance']) ? 'checked' : '' ?>><span></span></span> Accepts insurance (for some services)</label>
    </div></div>

  <?php elseif ($section === 'details'): ?>
    <div class="grid grid-2">
      <div class="panel" style="margin:0"><div class="panel-head"><h2><i class="fa-regular fa-clock"></i> Hours & Booking</h2></div><div class="panel-body">
        <label>Opening Hours</label>
        <textarea name="hours" rows="5" placeholder="Mon-Fri: 9:00 AM - 6:00 PM&#10;Saturday: 10:00 AM - 2:00 PM&#10;Sunday: Closed"><?= e($p['hours']) ?></textarea>
        <label>Booking / Appointment link <span class="muted small">("Book a Consultation" button)</span></label>
        <input type="text" name="booking_url" value="<?= e($p['booking_url'] ?? '') ?>" placeholder="https://calendly.com/...">
      </div></div>
      <div class="panel" style="margin:0"><div class="panel-head"><h2><i class="fa-solid fa-share-nodes"></i> Social Links</h2></div><div class="panel-body">
        <label>Facebook</label><input type="text" name="facebook" value="<?= e($p['facebook']) ?>">
        <label>Instagram</label><input type="text" name="instagram" value="<?= e($p['instagram']) ?>">
        <label>LinkedIn</label><input type="text" name="linkedin" value="<?= e($p['linkedin']) ?>">
      </div></div>
    </div>
    <?php
      $gKey = trim((string)setting('google_maps_key', ''));
      $addrQ = trim(implode(', ', array_filter([$p['address'] ?? '', $p['zip'] ?? ''])));
      $defLat = (float)setting('map_default_lat', '31.5204'); $defLng = (float)setting('map_default_lng', '74.3587');
    ?>
    <div class="panel" style="margin-top:24px"><div class="panel-head"><h2><i class="fa-solid fa-map-location-dot"></i> Map Location</h2></div><div class="panel-body">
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
    </div></div>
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

  <?php else: ?>
    <div class="panel"><div class="panel-head"><h2><i class="fa-solid fa-align-left"></i> About your practice</h2></div><div class="panel-body">
      <label>Description <span class="muted small">(the "About" section of your profile)</span></label>
      <p class="help" style="margin-top:0">Describe your approach, team and patient experience. Please avoid promising outcomes or cures.</p>
      <textarea name="about" rows="12" placeholder="Tell patients about your practice, your team and what to expect at a first visit..."><?= e($p['about']) ?></textarea>
      <p class="help"><span id="aboutCount"><?= mb_strlen((string)$p['about']) ?></span> characters</p>
    </div></div>
    <div class="panel" style="margin-top:24px"><div class="panel-head"><h2><i class="fa-solid fa-award"></i> Experience</h2></div><div class="panel-body">
      <label>Years of experience</label>
      <input type="number" name="experience_years" min="0" max="80" value="<?= e($p['experience_years'] ?? '') ?>" placeholder="e.g. 10" style="max-width:200px">
      <label>Experience <span class="muted small">(background, training and approach — one paragraph per line)</span></label>
      <textarea name="experience" rows="6" placeholder="Describe your team's background, training and how long you have offered ketamine care..."><?= e($p['experience'] ?? '') ?></textarea>
      <p class="help">Shown in the "Experience" section of your listing. Only include experience you can document.</p>
    </div></div>
    <script>document.querySelector('textarea[name=about]').addEventListener('input',function(){document.getElementById('aboutCount').textContent=this.value.length;});</script>
  <?php endif; ?>

  <button class="btn btn-lg" type="submit"><i class="fa-solid fa-floppy-disk"></i> Save Changes</button>
</form>
<?php require '../includes/account_footer.php'; ?>
