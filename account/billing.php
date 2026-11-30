<?php
require '_init.php';
$id = (int)$me['id'];

if (is_post()) {
    csrf_check();
    if (post('action') === 'cancel') {
        db_exec("UPDATE invoices SET status = 'cancelled' WHERE id = ? AND user_id = ? AND status = 'pending'", [(int)post('id'), $id]);
        flash('success', 'Invoice cancel ho gayi.');
        redirect('account/billing.php');
    }

    $plan = db_one("SELECT * FROM plans WHERE id = ? AND status = 'active'", [(int)post('plan_id')]);
    if (!$plan || $plan['id'] == $myPlan['id']) {
        flash('error', 'Sahi plan select karein.');
    } elseif ($plan['price'] == 0) {
        // Free plan par downgrade foran
        db_exec("UPDATE users SET plan_id = ? WHERE id = ?", [(int)$plan['id'], $id]);
        flash('success', 'Aapka plan ' . $plan['name'] . ' par change ho gaya.');
    } elseif (db_val("SELECT COUNT(*) FROM invoices WHERE user_id = ? AND status = 'pending'", [$id])) {
        flash('error', 'Aapki ek invoice pehle se pending hai. Pehle usay pay ya cancel karein.');
    } else {
        // NOTE: yahan Stripe / PayPal / JazzCash checkout lagaya ja sakta hai.
        // Abhi manual payment: invoice banti hai, admin "Mark Paid" karta hai to plan activate hota hai.
        [$disc, $derr, $drow] = check_discount(post('discount_code'), $plan);
        if ($derr) {
            flash('error', $derr);
            redirect('account/billing.php');
        }
        $amount = max(0, $plan['price'] - $disc);
        db_exec("INSERT INTO invoices (user_id, plan_id, amount, discount_code, discount, status, note) VALUES (?, ?, ?, ?, ?, 'pending', 'Upgrade request')",
            [$id, (int)$plan['id'], $amount, $drow['code'] ?? '', $disc]);
        send_email($me['email'], 'invoice_created', ['name' => $me['name'], 'plan' => $plan['name'], 'amount' => money($amount), 'invoice_id' => '']);
        flash('success', 'Invoice ban gayi' . ($disc ? ' (' . money($disc) . ' discount ke saath)' : '') . '. Payment confirm hote hi aapka ' . $plan['name'] . ' plan activate ho jayega.');
    }
    redirect('account/billing.php');
}

$plans = db_all("SELECT * FROM plans WHERE status = 'active' ORDER BY sort_order, price");
$invoices = db_all("SELECT i.*, p.name AS plan_name FROM invoices i LEFT JOIN plans p ON p.id = i.plan_id WHERE i.user_id = ? ORDER BY i.id DESC", [$id]);

$pageTitle = 'Plan & Billing';
$pageIcon = 'fa-solid fa-credit-card';
require '../includes/account_header.php';
?>
<div class="card">
  <h2>Current Plan: <?= e($myPlan['name']) ?></h2>
  <p class="muted"><?= $myPlan['price'] > 0 ? money($myPlan['price']) . ' ' . e(plan_cycle_label($myPlan['billing_cycle'])) : 'Free' ?></p>
</div>

<div class="grid grid-3 plans">
  <?php foreach ($plans as $p): ?>
    <div class="card plan<?= $p['id'] == $myPlan['id'] ? ' plan-pop' : '' ?>">
      <h3><?= e($p['name']) ?></h3>
      <div class="price"><?= $p['price'] > 0 ? money($p['price']) : 'Free' ?> <small><?= $p['price'] > 0 ? e(plan_cycle_label($p['billing_cycle'])) : '' ?></small></div>
      <ul class="features">
        <li><?= (int)$p['max_photos'] ?> photos</li>
        <li><?= (int)$p['max_categories'] ?> categories</li>
        <li><?= (int)$p['max_posts'] ?> posts</li>
        <li><?= $p['featured'] ? 'Featured listing' : 'Standard listing' ?></li>
      </ul>
      <?php if ($p['id'] == $myPlan['id']): ?>
        <button class="btn btn-block btn-light" disabled>Current Plan</button>
      <?php else: ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="plan_id" value="<?= $p['id'] ?>">
          <?php if ($p['price'] > 0): ?><input type="text" name="discount_code" placeholder="Discount code (optional)" style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:10px;margin-bottom:6px;font-family:inherit;text-transform:uppercase"><?php endif; ?>
          <button class="btn btn-block" type="submit"><?= $p['price'] > $myPlan['price'] ? 'Upgrade' : 'Switch' ?></button>
        </form>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>

<div class="card">
  <h2>Invoices</h2>
  <table class="table">
    <tr><th>#</th><th>Plan</th><th>Amount</th><th>Status</th><th>Date</th><th></th></tr>
    <?php foreach ($invoices as $i): ?>
      <tr>
        <td><?= $i['id'] ?></td><td><?= e($i['plan_name']) ?></td><td><?= money($i['amount']) ?></td>
        <td><span class="status s-<?= e($i['status']) ?>"><?= e($i['status']) ?></span></td>
        <td><?= date('M d, Y', strtotime($i['created_at'])) ?></td>
        <td><?php if ($i['status'] === 'pending'): ?>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= $i['id'] ?>"><button class="btn btn-sm btn-light">Cancel</button></form>
        <?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$invoices): ?><tr><td colspan="6" class="muted">Koi invoice nahi.</td></tr><?php endif; ?>
  </table>
  <p class="muted small">Payment ke liye admin se rabta karein: <?= e(setting('contact_email')) ?></p>
</div>
<?php require '../includes/account_footer.php'; ?>
