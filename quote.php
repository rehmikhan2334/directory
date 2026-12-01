<?php
// "Get Quotes" - a visitor sends a request; matching members receive it as a lead
require 'includes/init.php';

$categories = db_all("SELECT * FROM categories ORDER BY COALESCE(parent_id, id), parent_id IS NOT NULL, name");
$cities = db_all("SELECT * FROM cities ORDER BY name");

if (is_post()) {
    csrf_check();
    $name = post('name');
    $email = post('email');
    $catId = (int)post('category_id');
    $cityId = (int)post('city_id');

    if ($name === '' || !valid_email($email) || !$catId || post('message') === '') {
        flash('error', 'Please enter your name, a valid email, a category and a message.');
    } else {
        $leadId = db_exec("INSERT INTO leads (name, email, phone, message, category_id, city_id, source, user_id) VALUES (?, ?, ?, ?, ?, ?, 'quote', ?)",
            [$name, $email, post('phone'), post('message'), $catId, $cityId ?: null, current_user()['id'] ?? null]);

        // Matching: same category (or sub-category), same city, plan allows leads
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
            $mu = db_one("SELECT u.name, u.email, p.company FROM users u JOIN member_profiles p ON p.user_id = u.id WHERE u.id = ?", [(int)$mm['id']]);
            if ($mu) send_email($mu['email'], 'new_lead', ['name' => $mu['name'], 'company' => $mu['company'], 'lead_name' => $name, 'lead_email' => $email,
                'lead_phone' => post('phone'), 'lead_message' => post('message')]);
        }
        flash('success', count($matches)
            ? 'Thank you! Your request has been sent to ' . count($matches) . ' providers. They will contact you soon.'
            : 'Thank you! We have received your request and our team will be in touch soon.');
        redirect('quote.php');
    }
}

$pageTitle = 'Get Free Quotes';
require 'includes/header.php';
?>
<div class="auth-wrap">
  <div class="auth-side">
    <h2>Get free quotes from top local pros</h2>
    <p>Tell us what you need. We'll send your request to the best-matched businesses and they'll contact you directly.</p>
    <ul>
      <li><i class="fa-solid fa-circle-check"></i> 100% free, no obligation</li>
      <li><i class="fa-solid fa-circle-check"></i> Compare multiple quotes</li>
      <li><i class="fa-solid fa-circle-check"></i> Verified, reviewed businesses</li>
    </ul>
  </div>
  <div class="auth-main">
    <div class="auth-box">
      <h1>Request quotes</h1>
      <p class="muted">Takes less than a minute.</p>
      <form method="post" class="form">
        <?= csrf_field() ?>
        <label>What service do you need?</label>
        <select name="category_id" required>
          <option value="">Select a service</option>
          <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>"><?= $c['parent_id'] ? '&nbsp;&nbsp;— ' : '' ?><?= e($c['name']) ?></option><?php endforeach; ?>
        </select>
        <label>Location</label>
        <select name="city_id">
          <option value="">Any location</option>
          <?php foreach ($cities as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
        </select>
        <label>Describe your project</label>
        <textarea name="message" rows="4" required placeholder="E.g. I need a plumber to fix a leaking pipe in my kitchen this week."></textarea>
        <div class="form-row">
          <div><label>Name</label><input type="text" name="name" required></div>
          <div><label>Email</label><input type="email" name="email" required></div>
        </div>
        <label>Phone <span class="muted">(optional)</span></label>
        <input type="text" name="phone">
        <button class="btn btn-lg btn-block" type="submit"><i class="fa-solid fa-paper-plane"></i> Get My Free Quotes</button>
      </form>
    </div>
  </div>
</div>
</main>
</body>
</html>
