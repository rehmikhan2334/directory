<?php
// Plan & Billing: current plan, renew/cancel/resume, upgrade/downgrade, payment history
require '_init.php';
$id = (int)$me['id'];
$subId = $me['stripe_subscription_id'];

if (is_post()) {
    csrf_check();
    $a = post('action');
    if ($a === 'cancel_invoice') {
        db_exec("UPDATE invoices SET status = 'cancelled' WHERE id = ? AND user_id = ? AND status = 'pending'", [(int)post('id'), $id]);
        flash('success', 'Invoice cancelled.');
    } elseif (($a === 'cancel_sub' || $a === 'resume_sub') && $subId && stripe_enabled()) {
        $cancel = $a === 'cancel_sub';
        [$sub, $err] = stripe_api('POST', 'subscriptions/' . $subId, ['cancel_at_period_end' => $cancel ? 'true' : 'false']);
        if ($err) flash('error', 'Could not update your subscription: ' . $err);
        else {
            db_exec("UPDATE users SET cancel_at_period_end = ?, plan_expires_at = COALESCE(?, plan_expires_at) WHERE id = ?", [$cancel ? 1 : 0, stripe_period_end($sub), $id]);
            log_activity($cancel ? 'Subscription cancel requested' : 'Subscription resumed', $me['email']);
            flash('success', $cancel ? 'Your subscription will end on ' . date('F j, Y', strtotime(stripe_period_end($sub) ?: 'now')) . '. You keep all features until then.' : 'Your subscription has been resumed and will renew as normal.');
        }
    } elseif ($a === 'portal' && $me['stripe_customer_id'] && stripe_enabled()) {
        [$ps, $err] = stripe_api('POST', 'billing_portal/sessions', ['customer' => $me['stripe_customer_id'], 'return_url' => site_base_url() . url('account/billing.php')]);
        if ($err) flash('error', 'Card management is not available right now: ' . $err);
        else { header('Location: ' . $ps['url'], true, 303); exit; }
    } elseif ($a === 'free') {
        if ($subId && stripe_enabled()) {
            // Downgrade = cancel at the end of the period
            [$sub, $err] = stripe_api('POST', 'subscriptions/' . $subId, ['cancel_at_period_end' => 'true']);
            if ($err) flash('error', 'Could not schedule the downgrade: ' . $err);
            else {
                db_exec("UPDATE users SET cancel_at_period_end = 1 WHERE id = ?", [$id]);
                flash('success', 'You will move to the free plan when your current period ends.');
            }
        } else {
            downgrade_to_free($id, '');
            flash('success', 'Your plan has been changed to the free plan.');
        }
    }
    redirect('account/billing.php');
}

$me = current_user(true);
$myPlan = user_plan($id);
$plans = db_all("SELECT * FROM plans WHERE status = 'active' ORDER BY sort_order, price");
$invoices = db_all("SELECT i.*, p.name AS plan_name FROM invoices i LEFT JOIN plans p ON p.id = i.plan_id WHERE i.user_id = ? ORDER BY i.id DESC", [$id]);
$isPaid = (float)$myPlan['price'] > 0;
$statusLabel = ['active' => ['Active', ''], 'past_due' => ['Payment overdue', 'pill-accent'], 'canceled' => ['Cancelled', 'pill-accent'], 'expired' => ['Expired', 'pill-accent'], 'trialing' => ['Trial', '']][$me['subscription_status']] ?? null;

$pageTitle = 'Plan & Billing';
$pageIcon = 'fa-solid fa-credit-card';
require '../includes/account_header.php';
?>
<?php if ($me['subscription_status'] === 'past_due'): ?>
  <div class="alert alert-error">Your last payment failed. Please update your card to keep your <?= e($myPlan['name']) ?> plan.</div>
<?php endif; ?>

<div class="panel">
  <div class="panel-head"><h2><i class="fa-solid fa-crown"></i> Current plan</h2><?php if ($statusLabel && $isPaid): ?><span class="pill <?= $statusLabel[1] ?>"><?= $statusLabel[0] ?></span><?php endif; ?></div>
  <div class="panel-body">
    <div class="current-plan">
      <div>
        <div style="font-size:24px;font-weight:800;color:var(--ink)"><?= e($myPlan['name']) ?></div>
        <div class="muted"><?= $isPaid ? money(plan_price($myPlan, $me['billing_cycle'])) . ' / ' . ($me['billing_cycle'] === 'yearly' ? 'year' : 'month') : 'Free forever' ?></div>
        <?php if ($isPaid && $me['plan_expires_at']): ?>
          <div class="small" style="margin-top:6px"><?= $me['cancel_at_period_end'] ? '<b style="color:#e11d48">Ends on</b> ' : 'Renews on ' ?><?= date('F j, Y', strtotime($me['plan_expires_at'])) ?></div>
        <?php elseif ($isPaid): ?>
          <div class="small muted" style="margin-top:6px">Assigned by the site team</div>
        <?php endif; ?>
      </div>
      <div class="current-plan-actions">
        <?php if ($subId && stripe_enabled()): ?>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="portal"><button class="btn btn-light btn-sm" type="submit"><i class="fa-regular fa-credit-card"></i> Update card</button></form>
          <?php if ($me['cancel_at_period_end']): ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="resume_sub"><button class="btn btn-sm" type="submit">Resume subscription</button></form>
          <?php else: ?>
            <form method="post" onsubmit="return confirm('Cancel your subscription? You keep your plan until the end of the paid period.')"><?= csrf_field() ?><input type="hidden" name="action" value="cancel_sub"><button class="btn btn-light btn-sm" type="submit">Cancel subscription</button></form>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<div class="panel">
  <div class="panel-head"><h2><i class="fa-solid fa-arrows-up-down"></i> Change plan</h2></div>
  <div class="panel-body">
    <div class="bp-grid">
      <?php foreach ($plans as $p): $isCur = (int)$p['id'] === (int)$myPlan['id']; $yr = (float)($p['price_yearly'] ?? 0); $save = ($p['price'] > 0 && $yr > 0) ? (int)round((1 - $yr / ($p['price'] * 12)) * 100) : 0; ?>
        <div class="bp-card<?= $isCur ? ' is-current' : '' ?><?= !empty($p['featured']) ? ' is-best' : '' ?>">
          <?php if ($isCur): ?><span class="bp-ribbon">Current plan</span><?php elseif (!empty($p['featured'])): ?><span class="bp-ribbon best">Most popular</span><?php endif; ?>
          <h3><?= e($p['name']) ?></h3>
          <div class="bp-price"><?php if ($p['price'] > 0): ?><b><?= money($p['price']) ?></b><span>/ month</span><?php else: ?><b>Free</b><span>forever</span><?php endif; ?></div>
          <div class="bp-year"><?= $yr > 0 ? 'or ' . money($yr) . ' / year' . ($save > 0 ? ' <em>save ' . $save . '%</em>' : '') : '&nbsp;' ?></div>
          <ul class="bp-feats">
            <?php foreach (plan_features($p) as [$label, $ok]): ?>
              <li class="<?= $ok ? 'yes' : 'no' ?>"><i class="fa-solid fa-<?= $ok ? 'check' : 'lock' ?>"></i> <?= e($label) ?></li>
            <?php endforeach; ?>
          </ul>
          <div class="bp-actions">
          <?php if ($p['price'] <= 0): ?>
            <?php if ($isCur): ?><button class="btn btn-light btn-block" disabled>Your current plan</button>
            <?php else: ?><form method="post" onsubmit="return confirm('Downgrade to the free plan? Paid features will be locked.')"><?= csrf_field() ?><input type="hidden" name="action" value="free"><button class="btn btn-light btn-block" type="submit" <?= $me['cancel_at_period_end'] ? 'disabled' : '' ?>><?= $me['cancel_at_period_end'] ? 'Downgrade scheduled' : 'Downgrade to free' ?></button></form><?php endif; ?>
          <?php else: ?>
            <?php foreach (['monthly', 'yearly'] as $c): if ($c === 'yearly' && $yr <= 0) continue; $same = $isCur && $me['billing_cycle'] === $c && $me['subscription_status'] === 'active'; $up = $p['price'] > $myPlan['price']; ?>
              <?php if ($same): ?><button class="btn btn-light btn-block" disabled>Current · <?= $c === 'yearly' ? 'yearly' : 'monthly' ?></button>
              <?php else: ?><a class="btn btn-block<?= $c === 'yearly' ? ' btn-light' : '' ?>" href="<?= url('checkout.php?plan=' . $p['id'] . '&cycle=' . $c) ?>"><?= $up ? 'Upgrade' : ($isCur ? 'Switch' : 'Choose') ?> — <?= $c === 'yearly' ? 'yearly' : 'monthly' ?></a><?php endif; ?>
            <?php endforeach; ?>
          <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div class="panel">
  <div class="panel-head"><h2><i class="fa-solid fa-receipt"></i> Payment history</h2></div>
  <div class="panel-body">
    <div class="table-wrap"><table class="table">
      <thead><tr><th>#</th><th>Date</th><th>Plan</th><th>Amount</th><th>Method</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($invoices as $i): ?>
        <tr>
          <td><?= $i['id'] ?></td>
          <td><?= date('M j, Y', strtotime($i['paid_at'] ?: $i['created_at'])) ?></td>
          <td><?= e($i['plan_name']) ?><?= !empty($i['billing_cycle']) ? ' <span class="muted small">(' . e($i['billing_cycle']) . ')</span>' : '' ?></td>
          <td><?= money($i['amount']) ?><?= $i['discount'] > 0 ? ' <span class="muted small">(−' . money($i['discount']) . ')</span>' : '' ?></td>
          <td><?= e(ucfirst($i['method'])) ?></td>
          <td><span class="status s-<?= e($i['status']) ?>"><?= e($i['status']) ?></span></td>
          <td><?php if ($i['status'] === 'pending' && $i['method'] !== 'stripe'): ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="cancel_invoice"><input type="hidden" name="id" value="<?= $i['id'] ?>"><button class="btn btn-sm btn-light">Cancel</button></form>
          <?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$invoices): ?><tr><td colspan="7" class="muted">No payments yet.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
    <?php if (!stripe_enabled()): ?><p class="muted small">Questions about an invoice? Contact <?= e(setting('contact_email')) ?>.</p><?php endif; ?>
  </div>
</div>
<?php require '../includes/account_footer.php'; ?>
