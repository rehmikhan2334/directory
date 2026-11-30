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

// Listing row na ho to bana do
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
        // City badli ho aur map location set na ho to city ka center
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

        $selected = array_slice(array_map('intval', $_POST['categories'] ?? []), 0, (int)$myPlan['max_categories']);
        db_exec("DELETE FROM member_categories WHERE user_id = ?", [$id]);
        foreach ($selected as $cid) db_exec("INSERT IGNORE INTO member_categories (user_id, category_id) VALUES (?, ?)", [$id, $cid]);
        if (count($_POST['categories'] ?? []) > (int)$myPlan['max_categories']) {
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
        db_exec("UPDATE member_profiles SET about = ? WHERE user_id = ?", [post('about'), $id]);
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
    <div class="panel"><div class="panel-head"><h2><i class="fa-solid fa-layer-group"></i> Categories <span class="muted small" style="font-weight:400">(max <?= (int)$myPlan['max_categories'] ?>)</span></h2></div><div class="panel-body">
      <div class="checks">
        <?php foreach ($categories as $c): ?><label class="check"><input type="checkbox" name="categories[]" value="<?= $c['id'] ?>" <?= in_array($c['id'], $myCats) ? 'checked' : '' ?>> <?= $c['parent_id'] ? '— ' : '' ?><?= e($c['name']) ?></label><?php endforeach; ?>
      </div>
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
    <div class="panel" style="margin-top:24px"><div class="panel-head"><h2><i class="fa-solid fa-map-pin"></i> Map Location</h2></div><div class="panel-body">
      <p class="muted small">Click the map or drag the pin to set your exact location. This pin is used on search maps and for distance search.</p>
      <div id="pickMap" style="height:320px;border-radius:12px;border:1px solid var(--border)"></div>
      <div class="form-row">
        <div><label>Latitude</label><input type="text" name="lat" id="latIn" value="<?= e($p['lat']) ?>"></div>
        <div><label>Longitude</label><input type="text" name="lng" id="lngIn" value="<?= e($p['lng']) ?>"></div>
      </div>
    </div></div>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
    (function(){
      var lat = parseFloat(document.getElementById('latIn').value) || <?= (float)setting('map_default_lat', '31.5204') ?>;
      var lng = parseFloat(document.getElementById('lngIn').value) || <?= (float)setting('map_default_lng', '74.3587') ?>;
      var map = L.map('pickMap').setView([lat, lng], 13);
      L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {attribution: '&copy; OpenStreetMap'}).addTo(map);
      var mk = L.marker([lat, lng], {draggable: true}).addTo(map);
      function setPos(ll){ mk.setLatLng(ll); document.getElementById('latIn').value = ll.lat.toFixed(7); document.getElementById('lngIn').value = ll.lng.toFixed(7); }
      map.on('click', function(e){ setPos(e.latlng); });
      mk.on('dragend', function(){ setPos(mk.getLatLng()); });
    })();
    </script>

  <?php else: ?>
    <div class="panel"><div class="panel-head"><h2><i class="fa-solid fa-align-left"></i> About your practice</h2></div><div class="panel-body">
      <label>Description <span class="muted small">(the "About" section of your profile)</span></label>
      <p class="help" style="margin-top:0">Describe your approach, team and patient experience. Please avoid promising outcomes or cures.</p>
      <textarea name="about" rows="12" placeholder="Tell patients about your practice, your team and what to expect at a first visit..."><?= e($p['about']) ?></textarea>
      <p class="help"><span id="aboutCount"><?= mb_strlen((string)$p['about']) ?></span> characters</p>
    </div></div>
    <script>document.querySelector('textarea[name=about]').addEventListener('input',function(){document.getElementById('aboutCount').textContent=this.value.length;});</script>
  <?php endif; ?>

  <button class="btn btn-lg" type="submit"><i class="fa-solid fa-floppy-disk"></i> Save Changes</button>
</form>
<?php require '../includes/account_footer.php'; ?>
