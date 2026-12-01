<?php
// Return from Stripe Checkout (success). The webhook does the same work; whichever arrives first wins.
require 'includes/init.php';
require_login();
$me = current_user();
$sid = get('session_id');
$ok = false;
$plan = null;
$msg = '';

if (stripe_enabled() && preg_match('/^cs_[A-Za-z0-9_]+$/', $sid)) {
    [$s, $err] = stripe_api('GET', 'checkout/sessions/' . $sid, ['expand' => ['subscription']]);
    if ($err) {
        $msg = 'We could not confirm the payment with Stripe yet (' . $err . '). If you were charged, your plan will activate automatically within a few minutes.';
    } elseif ((string)($s['client_reference_id'] ?? '') !== (string)$me['id']) {
        $msg = 'This payment session belongs to a different account.';
    } elseif (in_array($s['payment_status'] ?? '', ['paid', 'no_payment_required'], true)) {
        $sub = is_array($s['subscription'] ?? null) ? $s['subscription'] : null;
        $pid = (int)($s['metadata']['plan_id'] ?? 0);
        $cycle = ($s['metadata']['cycle'] ?? 'monthly') === 'yearly' ? 'yearly' : 'monthly';
        activate_paid_plan($me['id'], $pid, $cycle, $sub ? stripe_period_end($sub) : null, $s['customer'] ?? '', $sub['id'] ?? ($s['subscription'] ?? ''), $sid, ($s['amount_total'] ?? 0) / 100);
        $plan = db_one("SELECT * FROM plans WHERE id = ?", [$pid]);
        $ok = true;
    } else {
        $msg = 'Your payment is still processing. Your plan will activate as soon as Stripe confirms it.';
    }
} else {
    $msg = 'Missing payment session.';
}
$me = current_user(true);

$pageTitle = $ok ? 'Payment successful' : 'Payment status';
$noindex = true;
require 'includes/header.php';
?>
<div class="container section narrow">
  <div class="card center" style="padding:44px 32px">
    <?php if ($ok): ?>
      <div class="result-icon ok"><i class="fa-solid fa-check"></i></div>
      <h1>Payment successful</h1>
      <p class="muted">Thank you! Your <b><?= e($plan['name'] ?? '') ?></b> plan is now active<?= $me['plan_expires_at'] ? ' until ' . date('F j, Y', strtotime($me['plan_expires_at'])) . ' and renews automatically' : '' ?>. A receipt has been sent to <?= e($me['email']) ?>.</p>
      <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-top:20px">
        <a class="btn" href="<?= url('account/index.php') ?>">Go to dashboard</a>
        <a class="btn btn-light" href="<?= url('account/billing.php') ?>">View billing</a>
      </div>
    <?php else: ?>
      <div class="result-icon" style="background:#fffbeb;color:#d97706"><i class="fa-regular fa-clock"></i></div>
      <h1>Almost there</h1>
      <p class="muted"><?= e($msg) ?></p>
      <a class="btn" href="<?= url('account/billing.php') ?>">Go to Plan &amp; Billing</a>
    <?php endif; ?>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
