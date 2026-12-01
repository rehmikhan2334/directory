<?php
// Import members from CSV: name,email,company,phone,website,address,city
require '_init.php';

if (is_post()) {
    csrf_check();
    if (empty($_FILES['csv']['tmp_name']) || !is_uploaded_file($_FILES['csv']['tmp_name'])) {
        flash('error', 'Please select a CSV file.');
        redirect('admin/import.php');
    }
    $planId = (int)post('plan_id') ?: free_plan_id();
    $fh = fopen($_FILES['csv']['tmp_name'], 'r');
    $header = array_map(fn($h) => strtolower(trim($h)), fgetcsv($fh) ?: []);
    $added = $skipped = 0;

    while (($row = fgetcsv($fh)) !== false) {
        if (count($row) !== count($header)) { $skipped++; continue; }
        $r = array_combine($header, array_map('trim', $row));
        $email = strtolower($r['email'] ?? '');
        $company = $r['company'] ?? ($r['name'] ?? '');
        if (!valid_email($email) || $company === '' || db_val("SELECT COUNT(*) FROM users WHERE email = ?", [$email])) { $skipped++; continue; }

        $cityId = null;
        if (!empty($r['city'])) {
            $cityId = db_val("SELECT id FROM cities WHERE name = ?", [$r['city']]);
            if (!$cityId) $cityId = db_exec("INSERT INTO cities (name, slug) VALUES (?, ?)", [$r['city'], unique_slug('cities', $r['city'])]);
        }
        // Random password - the member can use "forgot password" or ask an admin for a new one
        $uid = db_exec("INSERT INTO users (name, email, password, role, status, plan_id) VALUES (?, ?, ?, 'member', 'active', ?)",
            [($r['name'] ?? '') ?: $company, $email, password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT), $planId]);
        db_exec("INSERT INTO member_profiles (user_id, company, slug, phone, website, address, city_id) VALUES (?, ?, ?, ?, ?, ?, ?)",
            [$uid, $company, unique_slug('member_profiles', $company, 0, 'user_id'), $r['phone'] ?? '', $r['website'] ?? '', $r['address'] ?? '', $cityId]);
        $added++;
    }
    fclose($fh);
    flash('success', "$added members import hue, $skipped rows skip hui.");
    redirect('admin/members.php');
}

$plans = db_all("SELECT id, name FROM plans ORDER BY sort_order");
$pageTitle = 'Import Members (CSV)';
require '../includes/dash_header.php';
?>
<div class="card narrow-card">
  <p>The first line of the CSV must contain these columns:</p>
  <pre>name,email,company,phone,website,address,city</pre>
  <form method="post" enctype="multipart/form-data" class="form">
    <?= csrf_field() ?>
    <label>CSV File</label><input type="file" name="csv" accept=".csv" required>
    <label>Plan for imported members</label>
    <select name="plan_id"><?php foreach ($plans as $p): ?><option value="<?= $p['id'] ?>"><?= e($p['name']) ?></option><?php endforeach; ?></select>
    <button class="btn" type="submit">Import</button>
  </form>
</div>
<?php require '../includes/dash_footer.php'; ?>
