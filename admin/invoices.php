<?php
require '_init.php';

if (is_post()) {
    csrf_check();
    $inv = db_one("SELECT * FROM invoices WHERE id = ?", [(int)post('id')]);
    if ($inv && post('action') === 'paid' && $inv['status'] !== 'paid') {
        db_exec("UPDATE invoices SET status = 'paid', paid_at = NOW(), method = ? WHERE id = ?", [post('method') ?: 'manual', (int)$inv['id']]);
        // Manual payment: plan ek period (month / year) ke liye active
        $cyc = ($inv['billing_cycle'] ?? 'monthly') === 'yearly' ? 'yearly' : 'monthly';
        if ($inv['plan_id']) db_exec("UPDATE users SET plan_id = ?, billing_cycle = ?, subscription_status = 'active', cancel_at_period_end = 0,
            plan_expires_at = DATE_ADD(GREATEST(NOW(), COALESCE(plan_expires_at, NOW())), INTERVAL " . ($cyc === 'yearly' ? '1 YEAR' : '1 MONTH') . ") WHERE id = ?",
            [(int)$inv['plan_id'], $cyc, (int)$inv['user_id']]);
        if ($inv['discount_code']) db_exec("UPDATE discount_codes SET used = used + 1 WHERE code = ?", [$inv['discount_code']]);
        $iu = db_one("SELECT u.name, u.email, pl.name AS plan FROM users u LEFT JOIN plans pl ON pl.id = ? WHERE u.id = ?", [(int)$inv['plan_id'], (int)$inv['user_id']]);
        if ($iu) send_email($iu['email'], 'invoice_paid', ['name' => $iu['name'], 'plan' => $iu['plan'], 'amount' => money($inv['amount'])]);
        flash('success', 'Invoice paid mark ho gayi aur member ka plan activate ho gaya.');
    } elseif ($inv && post('action') === 'cancelled') {
        db_exec("UPDATE invoices SET status = 'cancelled' WHERE id = ?", [(int)$inv['id']]);
        flash('success', 'Invoice cancel ho gayi.');
    }
    redirect('admin/invoices.php?status=' . urlencode(get('status')));
}

$status = get('status');
$where = in_array($status, ['pending', 'paid', 'cancelled'], true) ? "WHERE i.status = ?" : "";
$invoices = db_all("SELECT i.*, u.name, u.email, pl.name AS plan_name FROM invoices i
                    JOIN users u ON u.id = i.user_id LEFT JOIN plans pl ON pl.id = i.plan_id
                    $where ORDER BY i.id DESC LIMIT 300", $where ? [$status] : []);

$pageTitle = 'Invoices';
require '../includes/dash_header.php';
?>
<div class="tabs">
  <a class="<?= !$where ? 'active' : '' ?>" href="?">All</a>
  <?php foreach (['pending', 'paid', 'cancelled'] as $s): ?><a class="<?= $status === $s ? 'active' : '' ?>" href="?status=<?= $s ?>"><?= ucfirst($s) ?></a><?php endforeach; ?>
</div>
<div class="card table-wrap">
  <table class="table">
    <tr><th>#</th><th>Member</th><th>Plan</th><th>Amount</th><th>Status</th><th>Created</th><th>Paid</th><th></th></tr>
    <?php foreach ($invoices as $i): ?>
      <tr>
        <td><?= $i['id'] ?></td>
        <td><a href="member_edit.php?id=<?= $i['user_id'] ?>"><?= e($i['name']) ?></a><br><span class="muted small"><?= e($i['email']) ?></span></td>
        <td><?= e($i['plan_name']) ?></td><td><?= money($i['amount']) ?></td>
        <td><span class="status s-<?= e($i['status']) ?>"><?= e($i['status']) ?></span></td>
        <td class="small"><?= date('M d, Y', strtotime($i['created_at'])) ?></td>
        <td class="small"><?= $i['paid_at'] ? date('M d, Y', strtotime($i['paid_at'])) . ' (' . e($i['method']) . ')' : '—' ?></td>
        <td><?php if ($i['status'] === 'pending'): ?>
          <form method="post" class="actions"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $i['id'] ?>">
            <select name="method"><option>bank</option><option>jazzcash</option><option>easypaisa</option><option>stripe</option><option>paypal</option><option>cash</option></select>
            <button class="btn btn-sm" name="action" value="paid">Mark Paid</button>
            <button class="btn btn-sm btn-light" name="action" value="cancelled">Cancel</button>
          </form>
        <?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$invoices): ?><tr><td colspan="8" class="muted">Koi invoice nahi.</td></tr><?php endif; ?>
  </table>
</div>
<?php require '../includes/dash_footer.php'; ?>
