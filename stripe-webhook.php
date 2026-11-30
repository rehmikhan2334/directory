<?php
// Stripe webhook endpoint. Stripe Dashboard > Developers > Webhooks mein yeh URL add karein.
require 'includes/init.php';
header('Content-Type: application/json');

$payload = file_get_contents('php://input');
$sig = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';
if (!stripe_verify_signature($payload, $sig, setting('stripe_webhook_secret'))) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid signature']);
    exit;
}
$event = json_decode($payload, true);
if (!is_array($event) || empty($event['id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Bad payload']);
    exit;
}

// Idempotency: har event sirf ek dafa process
if (db_val("SELECT COUNT(*) FROM stripe_events WHERE id = ?", [$event['id']])) {
    echo json_encode(['received' => true, 'duplicate' => true]);
    exit;
}

$obj = $event['data']['object'] ?? [];
$type = $event['type'] ?? '';

/** Subscription / customer se hamara user dhoondo */
$findUser = function ($subId, $customerId = '', $meta = []) {
    if (!empty($meta['user_id'])) {
        $u = db_one("SELECT * FROM users WHERE id = ?", [(int)$meta['user_id']]);
        if ($u) return $u;
    }
    if ($subId && ($u = db_one("SELECT * FROM users WHERE stripe_subscription_id = ?", [$subId]))) return $u;
    if ($customerId && ($u = db_one("SELECT * FROM users WHERE stripe_customer_id = ?", [$customerId]))) return $u;
    return null;
};

try {
    switch ($type) {
        case 'checkout.session.completed':
            if (($obj['mode'] ?? '') !== 'subscription') break;
            $uid = (int)($obj['metadata']['user_id'] ?? $obj['client_reference_id'] ?? 0);
            $subId = is_array($obj['subscription'] ?? null) ? $obj['subscription']['id'] : ($obj['subscription'] ?? '');
            [$sub] = $subId ? stripe_api('GET', 'subscriptions/' . $subId) : [null];
            if (in_array($obj['payment_status'] ?? '', ['paid', 'no_payment_required'], true)) {
                activate_paid_plan($uid, (int)($obj['metadata']['plan_id'] ?? 0), ($obj['metadata']['cycle'] ?? 'monthly'),
                    $sub ? stripe_period_end($sub) : null, $obj['customer'] ?? '', $subId, $obj['id'], ($obj['amount_total'] ?? 0) / 100);
            }
            break;

        case 'invoice.paid':
        case 'invoice.payment_succeeded':
            $subId = stripe_invoice_sub($obj);
            // Pehli payment checkout.session.completed handle karta hai; yahan renewals
            if (!$subId || ($obj['billing_reason'] ?? '') === 'subscription_create') break;
            [$sub] = stripe_api('GET', 'subscriptions/' . $subId);
            $meta = $sub['metadata'] ?? [];
            $u = $findUser($subId, $obj['customer'] ?? '', $meta);
            if (!$u) break;
            $end = $sub ? stripe_period_end($sub) : (isset($obj['lines']['data'][0]['period']['end']) ? date('Y-m-d H:i:s', $obj['lines']['data'][0]['period']['end']) : null);
            activate_paid_plan($u['id'], (int)($meta['plan_id'] ?? $u['plan_id']), $meta['cycle'] ?? $u['billing_cycle'], $end,
                $obj['customer'] ?? '', $subId, $obj['id'], ($obj['amount_paid'] ?? 0) / 100);
            break;

        case 'invoice.payment_failed':
            $subId = stripe_invoice_sub($obj);
            $u = $findUser($subId, $obj['customer'] ?? '');
            if (!$u) break;
            db_exec("UPDATE users SET subscription_status = 'past_due' WHERE id = ?", [(int)$u['id']]);
            send_email($u['email'], 'custom', ['name' => $u['name']], 'Payment failed - ' . setting('site_name'),
                "Hi {name},\n\nWe couldn't process your latest subscription payment. Please update your card from Plan & Billing to keep your plan active: {dashboard_url}\n\n" . setting('site_name'));
            log_activity('Payment failed', $u['email']);
            break;

        case 'customer.subscription.updated':
            $u = $findUser($obj['id'], $obj['customer'] ?? '', $obj['metadata'] ?? []);
            if (!$u || ($u['stripe_subscription_id'] && $u['stripe_subscription_id'] !== $obj['id'])) break;
            db_exec("UPDATE users SET subscription_status = ?, cancel_at_period_end = ?, plan_expires_at = COALESCE(?, plan_expires_at) WHERE id = ?",
                [substr((string)($obj['status'] ?? ''), 0, 30), !empty($obj['cancel_at_period_end']) ? 1 : 0, stripe_period_end($obj), (int)$u['id']]);
            break;

        case 'customer.subscription.deleted':
            $u = $findUser($obj['id'], $obj['customer'] ?? '');
            // Sirf wahi subscription jo abhi active hai (plan change par purani delete hoti hai)
            if ($u && $u['stripe_subscription_id'] === $obj['id']) {
                downgrade_to_free($u['id'], 'canceled');
                send_email($u['email'], 'custom', ['name' => $u['name']], 'Your subscription has ended - ' . setting('site_name'),
                    "Hi {name},\n\nYour paid subscription has ended and your listing is now on the free plan. You can upgrade again any time: {dashboard_url}\n\n" . setting('site_name'));
                log_activity('Subscription ended', $u['email']);
            }
            break;
    }
    db_exec("INSERT IGNORE INTO stripe_events (id, type) VALUES (?, ?)", [$event['id'], substr($type, 0, 80)]);
    echo json_encode(['received' => true]);
} catch (Throwable $e) {
    // 500 => Stripe retry karega
    http_response_code(500);
    log_activity('Stripe webhook error', $type . ': ' . $e->getMessage());
    echo json_encode(['error' => 'Processing failed']);
}
