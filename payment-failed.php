<?php
// Stripe checkout cancel / fail
require 'includes/init.php';
require_login();
$planId = (int)get('plan');
$cycle = get('cycle') === 'yearly' ? 'yearly' : 'monthly';
// Is user ki abandoned checkout invoices cancel kar do
db_exec("UPDATE invoices SET status = 'cancelled', note = 'Checkout not completed' WHERE user_id = ? AND status = 'pending' AND method = 'stripe'", [(int)current_user()['id']]);
$pageTitle = 'Payment not completed';
$noindex = true;
require 'includes/header.php';
?>
<div class="container section narrow">
  <div class="card center" style="padding:44px 32px">
    <div class="result-icon bad"><i class="fa-solid fa-xmark"></i></div>
    <h1>Payment not completed</h1>
    <p class="muted"><?= get('reason') === 'cancelled' ? 'You cancelled the checkout, so you have not been charged.' : 'Your payment didn\'t go through and you have not been charged.' ?> Your current plan hasn't changed.</p>
    <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-top:20px">
      <?php if ($planId): ?><a class="btn" href="<?= url('checkout.php?plan=' . $planId . '&cycle=' . $cycle) ?>">Try again</a><?php endif; ?>
      <a class="btn btn-light" href="<?= url('account/billing.php') ?>">Back to billing</a>
      <a class="btn btn-light" href="<?= url('contact.php') ?>">Contact support</a>
    </div>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
