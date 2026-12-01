<?php
// Checkout: paid plan (monthly / yearly) — Stripe Checkout, or a manual invoice when Stripe is not configured
require 'includes/init.php';
require_login();
$me = current_user();
if ($me['role'] !== 'member') {
    flash('info', 'Plans are for provider listings. Create a provider account to choose a plan.');
    redirect($me['role'] === 'user' ? 'join.php' : dashboard_url($me));
}

$plan = db_one("SELECT * FROM plans WHERE id = ? AND status = 'active'", [(int)(get('plan') ?: post('plan'))]);
$cycle = (get('cycle') ?: post('cycle')) === 'yearly' ? 'yearly' : 'monthly';
if (!$plan || $plan['price'] <= 0) {
    flash('error', 'Please choose a paid plan.');
    redirect('account/billing.php');
}
$current = user_plan($me['id']);
if ((int)$current['id'] === (int)$plan['id'] && $me['billing_cycle'] === $cycle && $me['subscription_status'] === 'active') {
    flash('info', 'You are already on this plan.');
    redirect('account/billing.php');
}

$price = plan_price($plan, $cycle);
$priced = ['price' => $price] + $plan; // discount is calculated on the cycle price
$code = strtoupper(post('discount_code') ?: get('code'));
[$disc, $derr, $drow] = check_discount($code, $priced);
$total = max(0, round($price - $disc, 2));

if (is_post() && post('pay') && !$derr) {
    csrf_check();
    if (!post('agree')) {
        flash('error', 'Please accept the Terms of Use to continue.');
        redirect('checkout.php?plan=' . $plan['id'] . '&cycle=' . $cycle . '&code=' . urlencode($code));
    }

    if (!stripe_enabled()) {
        // Manual payment: invoice pending, admin "Mark paid" karega
        if (!db_val("SELECT COUNT(*) FROM invoices WHERE user_id = ? AND status = 'pending'", [(int)$me['id']])) {
            $iid = db_exec("INSERT INTO invoices (user_id, plan_id, amount, discount_code, discount, status, method, note, billing_cycle) VALUES (?, ?, ?, ?, ?, 'pending', 'manual', 'Upgrade request', ?)",
                [(int)$me['id'], (int)$plan['id'], $total, $drow['code'] ?? '', $disc, $cycle]);
            send_email($me['email'], 'invoice_created', ['name' => $me['name'], 'plan' => $plan['name'], 'amount' => money($total), 'invoice_id' => $iid]);
        }
        flash('success', 'Invoice created. Our team will contact you with payment details and activate your ' . $plan['name'] . ' plan once payment is confirmed.');
        redirect('account/billing.php');
    }

    $base = site_base_url();
    $params = [
        'mode' => 'subscription',
        'client_reference_id' => (string)$me['id'],
        'line_items' => [[
            'quantity' => 1,
            'price_data' => [
                'currency' => stripe_currency(),
                'unit_amount' => (int)round($price * 100),
                'recurring' => ['interval' => $cycle === 'yearly' ? 'year' : 'month'],
                'product_data' => ['name' => setting('site_name') . ' — ' . $plan['name'] . ' plan'],
            ],
        ]],
        'metadata' => ['user_id' => $me['id'], 'plan_id' => $plan['id'], 'cycle' => $cycle],
        'subscription_data' => ['metadata' => ['user_id' => $me['id'], 'plan_id' => $plan['id'], 'cycle' => $cycle]],
        'success_url' => $base . url('payment-success.php') . '?session_id={CHECKOUT_SESSION_ID}',
        'cancel_url' => $base . url('payment-failed.php') . '?plan=' . $plan['id'] . '&cycle=' . $cycle . '&reason=cancelled',
    ];
    if ($me['stripe_customer_id']) $params['customer'] = $me['stripe_customer_id'];
    else $params['customer_email'] = $me['email'];

    if ($disc > 0) {
        // One-time coupon for the first payment
        [$coupon, $err] = stripe_api('POST', 'coupons', ['amount_off' => (int)round($disc * 100), 'currency' => stripe_currency(), 'duration' => 'once', 'name' => $drow['code']]);
        if ($err) {
            flash('error', 'Payment could not be started: ' . $err);
            redirect('checkout.php?plan=' . $plan['id'] . '&cycle=' . $cycle);
        }
        $params['discounts'] = [['coupon' => $coupon['id']]];
    }

    [$session, $err] = stripe_api('POST', 'checkout/sessions', $params);
    if ($err || empty($session['url'])) {
        log_activity('Stripe checkout error', $err ?: 'No URL');
        flash('error', 'Payment could not be started: ' . ($err ?: 'unknown error') . '. Please try again or contact us.');
        redirect('checkout.php?plan=' . $plan['id'] . '&cycle=' . $cycle);
    }
    db_exec("INSERT INTO invoices (user_id, plan_id, amount, discount_code, discount, status, method, note, stripe_ref, billing_cycle) VALUES (?, ?, ?, ?, ?, 'pending', 'stripe', 'Checkout started', ?, ?)",
        [(int)$me['id'], (int)$plan['id'], $total, $drow['code'] ?? '', $disc, $session['id'], $cycle]);
    header('Location: ' . $session['url'], true, 303);
    exit;
}

$pageTitle = 'Checkout';
require 'includes/header.php';
?>
<div class="container section">
  <div class="checkout-grid">
    <div class="card">
      <h1 style="font-size:28px">Complete your upgrade</h1>
      <p class="muted">You're subscribing to the <b><?= e($plan['name']) ?></b> plan for <b><?= e($me['name']) ?></b> (<?= e($me['email']) ?>).</p>

      <div class="cycle-toggle" style="margin:22px 0">
        <a class="<?= $cycle === 'monthly' ? 'active' : '' ?>" href="?plan=<?= $plan['id'] ?>&cycle=monthly">Monthly · <?= money(plan_price($plan, 'monthly')) ?></a>
        <a class="<?= $cycle === 'yearly' ? 'active' : '' ?>" href="?plan=<?= $plan['id'] ?>&cycle=yearly">Yearly · <?= money(plan_price($plan, 'yearly')) ?></a>
      </div>

      <form method="post" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="plan" value="<?= (int)$plan['id'] ?>"><input type="hidden" name="cycle" value="<?= $cycle ?>">
        <label for="dc">Discount code (optional)</label>
        <div style="display:flex;gap:8px"><input type="text" id="dc" name="discount_code" value="<?= e($code) ?>" style="text-transform:uppercase"><button class="btn btn-light" type="submit" name="apply" value="1">Apply</button></div>
        <?php if ($derr): ?><div class="alert alert-error" style="margin-top:10px"><?= e($derr) ?></div><?php elseif ($disc > 0): ?><div class="alert alert-success" style="margin-top:10px">Code applied: <?= money($disc) ?> off your first payment.</div><?php endif; ?>

        <label class="check" style="margin-top:18px !important"><input type="checkbox" name="agree" value="1"> I agree to the <a href="<?= url('page.php?slug=terms-of-service') ?>" target="_blank">Terms of Use</a>. My subscription renews automatically every <?= $cycle === 'yearly' ? 'year' : 'month' ?> until I cancel.</label>
        <button class="btn btn-lg btn-block" type="submit" name="pay" value="1">
          <?php if (stripe_enabled()): ?><i class="fa-solid fa-lock"></i> Pay <?= money($total) ?> securely with Stripe<?php else: ?>Request invoice for <?= money($total) ?><?php endif; ?>
        </button>
        <p class="small muted center" style="margin-top:10px">
          <?php if (stripe_enabled()): ?>You'll be redirected to Stripe's secure checkout. We never see or store your card details.<?php if (str_starts_with(setting('stripe_secret_key'), 'sk_test')): ?><br><b>Test mode:</b> use card 4242 4242 4242 4242, any future date, any CVC.<?php endif; ?>
          <?php else: ?>Online card payments aren't enabled yet. We'll send you an invoice and activate your plan once payment is received.<?php endif; ?>
        </p>
      </form>
    </div>

    <aside class="card order-summary">
      <h3>Order summary</h3>
      <div class="sum-row"><span><?= e($plan['name']) ?> plan (<?= $cycle ?>)</span><b><?= money($price) ?></b></div>
      <?php if ($disc > 0): ?><div class="sum-row" style="color:#059669"><span>Discount (<?= e($drow['code']) ?>)</span><b>−<?= money($disc) ?></b></div><?php endif; ?>
      <div class="sum-row total"><span>Due today</span><b><?= money($total) ?></b></div>
      <p class="small muted">Then <?= money($price) ?> per <?= $cycle === 'yearly' ? 'year' : 'month' ?>. Cancel anytime from Plan &amp; Billing — your plan stays active until the end of the paid period.</p>
      <?php if ((int)$current['id'] !== free_plan_id()): ?><p class="small muted">Your current <?= e($current['name']) ?> subscription will be replaced by this one after payment.</p><?php endif; ?>
      <?php $feat = array_filter(array_map('trim', preg_split('/\r?\n/', (string)($plan['features_text'] ?? '')))); if ($feat): ?>
        <ul class="features" style="margin-top:14px"><?php foreach ($feat as $f): ?><li><i class="fa-solid fa-check"></i> <?= e($f) ?></li><?php endforeach; ?></ul>
      <?php endif; ?>
    </aside>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
