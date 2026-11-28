<?php
// "Get Quotes" - visitor request bhejta hai, system matching members ko lead deta hai
require 'includes/init.php';

$categories = db_all("SELECT * FROM categories ORDER BY parent_id IS NOT NULL, name");
$cities = db_all("SELECT * FROM cities ORDER BY name");

if (is_post()) {
    csrf_check();
    $name = post('name');
    $email = post('email');
    $catId = (int)post('category_id');
    $cityId = (int)post('city_id');

    if ($name === '' || !valid_email($email) || !$catId || post('message') === '') {
        flash('error', 'Naam, sahi email, category aur message zaroori hain.');
    } else {
        $leadId = db_exec("INSERT INTO leads (name, email, phone, message, category_id, city_id, source) VALUES (?, ?, ?, ?, ?, ?, 'quote')",
            [$name, $email, post('phone'), post('message'), $catId, $cityId ?: null]);

        // Matching: same category (ya sub-category), same city, plan leads allow karta ho
        $sql = "SELECT u.id FROM users u
                JOIN member_profiles p ON p.user_id = u.id
                JOIN plans pl ON pl.id = u.plan_id
                WHERE u.role = 'member' AND u.status = 'active' AND pl.receive_leads = 1
                AND EXISTS (SELECT 1 FROM member_categories mc JOIN categories c ON c.id = mc.category_id
                            WHERE mc.user_id = u.id AND (c.id = ? OR c.parent_id = ?))";
        $params = [$catId, $catId];
        if ($cityId) {
            $sql .= " AND p.city_id = ?";
            $params[] = $cityId;
        }
        $sql .= " ORDER BY pl.search_priority DESC, RAND() LIMIT ?";
        $params[] = max(1, (int)setting('quote_max_matches', 5));

        $matches = db_all($sql, $params);
        foreach ($matches as $mm) {
            db_exec("INSERT INTO lead_matches (lead_id, member_id) VALUES (?, ?)", [$leadId, (int)$mm['id']]);
        }
        flash('success', count($matches)
            ? 'Shukriya! Aapki request ' . count($matches) . ' professionals ko bhej di gayi hai. Woh jald rabta karenge.'
            : 'Shukriya! Aapki request mil gayi hai. Hamari team jald rabta karegi.');
        redirect('quote.php');
    }
}

$pageTitle = 'Get Free Quotes';
require 'includes/header.php';
?>
<div class="container section narrow">
  <div class="card">
    <h1>Get Free Quotes</h1>
    <p class="muted">Apni zaroorat batayein, hum aapko behtareen local professionals se connect karenge.</p>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <label>What service do you need?</label>
      <select name="category_id" required>
        <option value="">Select category</option>
        <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>"><?= $c['parent_id'] ? '— ' : '' ?><?= e($c['name']) ?></option><?php endforeach; ?>
      </select>
      <label>Location</label>
      <select name="city_id">
        <option value="">Any location</option>
        <?php foreach ($cities as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
      </select>
      <label>Details</label>
      <textarea name="message" rows="4" required></textarea>
      <div class="form-row">
        <input type="text" name="name" placeholder="Your name" required>
        <input type="email" name="email" placeholder="Your email" required>
      </div>
      <input type="text" name="phone" placeholder="Phone (optional)">
      <button class="btn btn-block" type="submit">Request Quotes</button>
    </form>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
