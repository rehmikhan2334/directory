<?php
// Stripe (Checkout + Subscriptions + Webhooks) — bina SDK, sirf cURL.
// Keys admin > Settings > Payments se aati hain. Key na ho to manual invoices chalti hain.

function stripe_enabled()
{
    return str_starts_with(setting('stripe_secret_key'), 'sk_') && function_exists('curl_init');
}

function stripe_currency()
{
    return strtolower(setting('stripe_currency', 'usd') ?: 'usd');
}

/** Stripe API call. Wapas: [array|null $data, string|null $error] */
function stripe_api($method, $path, $params = [])
{
    $url = (getenv('STRIPE_API_BASE') ?: 'https://api.stripe.com/v1/') . ltrim($path, '/'); // env override sirf local testing ke liye
    $ch = curl_init();
    $body = http_build_query($params);
    if ($method === 'GET' && $params) $url .= '?' . $body;
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD => setting('stripe_secret_key') . ':',
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => ['Stripe-Version: 2024-06-20'],
    ]);
    if ($method !== 'GET') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    $res = curl_exec($ch);
    if ($res === false) {
        $err = curl_error($ch);
        curl_close($ch);
        return [null, 'Could not reach Stripe: ' . $err];
    }
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $data = json_decode($res, true);
    if ($code >= 400 || !is_array($data)) return [null, $data['error']['message'] ?? 'Stripe error (' . $code . ')'];
    return [$data, null];
}

/** Webhook signature verify (Stripe-Signature header, 5 min tolerance) */
function stripe_verify_signature($payload, $header, $secret, $tolerance = 300)
{
    if ($secret === '' || $header === '') return false;
    $t = null;
    $sigs = [];
    foreach (explode(',', $header) as $part) {
        [$k, $v] = array_pad(explode('=', trim($part), 2), 2, '');
        if ($k === 't') $t = (int)$v;
        if ($k === 'v1') $sigs[] = $v;
    }
    if (!$t || !$sigs || abs(time() - $t) > $tolerance) return false;
    $expected = hash_hmac('sha256', $t . '.' . $payload, $secret);
    foreach ($sigs as $s) if (hash_equals($expected, $s)) return true;
    return false;
}

/** Plan price for a cycle (yearly agar set ho, warna monthly × 12) */
function plan_price($plan, $cycle)
{
    if ($cycle === 'yearly') return (float)($plan['price_yearly'] ?? 0) > 0 ? (float)$plan['price_yearly'] : (float)$plan['price'] * 12;
    return (float)$plan['price'];
}

/** Subscription ki current period end (purane aur naye API versions dono) */
function stripe_period_end($sub)
{
    $ts = $sub['current_period_end'] ?? ($sub['items']['data'][0]['current_period_end'] ?? null);
    return $ts ? date('Y-m-d H:i:s', (int)$ts) : null;
}

/** Invoice object se subscription id */
function stripe_invoice_sub($inv)
{
    $s = $inv['subscription'] ?? ($inv['parent']['subscription_details']['subscription'] ?? null);
    return is_array($s) ? ($s['id'] ?? null) : $s;
}

/**
 * Paid subscription activate / renew karo (idempotent — same stripe_ref dobara nahi likhta).
 * $ref = Stripe invoice ya checkout session id
 */
function activate_paid_plan($userId, $planId, $cycle, $periodEnd, $customerId, $subId, $ref, $amount)
{
    $u = db_one("SELECT * FROM users WHERE id = ?", [(int)$userId]);
    $plan = db_one("SELECT * FROM plans WHERE id = ?", [(int)$planId]);
    if (!$u || !$plan) return false;

    // Pehle se koi aur subscription chal rahi ho (plan change) to usay foran cancel karo
    if ($u['stripe_subscription_id'] && $subId && $u['stripe_subscription_id'] !== $subId) {
        stripe_api('DELETE', 'subscriptions/' . $u['stripe_subscription_id']);
    }
    db_exec("UPDATE users SET plan_id = ?, billing_cycle = ?, plan_expires_at = ?, subscription_status = 'active', cancel_at_period_end = 0,
             stripe_customer_id = IF(? <> '', ?, stripe_customer_id), stripe_subscription_id = IF(? <> '', ?, stripe_subscription_id) WHERE id = ?",
        [(int)$planId, $cycle === 'yearly' ? 'yearly' : 'monthly', $periodEnd, (string)$customerId, (string)$customerId, (string)$subId, (string)$subId, (int)$userId]);

    if ($ref !== '') {
        $existing = db_one("SELECT * FROM invoices WHERE stripe_ref = ?", [$ref]);
        if ($existing) {
            if ($existing['status'] === 'paid') return true; // already recorded
            db_exec("UPDATE invoices SET status = 'paid', paid_at = NOW(), amount = ? WHERE id = ?", [$amount, (int)$existing['id']]);
            if ($existing['discount_code'] !== '') db_exec("UPDATE discount_codes SET used = used + 1 WHERE code = ?", [$existing['discount_code']]);
        } else {
            db_exec("INSERT INTO invoices (user_id, plan_id, amount, status, method, note, stripe_ref, billing_cycle, paid_at) VALUES (?, ?, ?, 'paid', 'stripe', ?, ?, ?, NOW())",
                [(int)$userId, (int)$planId, $amount, $plan['name'] . ' (' . $cycle . ')', $ref, $cycle]);
        }
        send_email($u['email'], 'custom', ['name' => $u['name']], 'Payment received - ' . setting('site_name'),
            "Hi {name},\n\nThank you! We received your payment of " . money($amount) . " for the " . $plan['name'] . " plan (" . $cycle . ").\n" .
            ($periodEnd ? "Your plan is active until " . date('F j, Y', strtotime($periodEnd)) . " and renews automatically unless you cancel.\n" : '') .
            "\nManage your plan: {dashboard_url}\n\n" . setting('site_name'));
        log_activity('Payment received', $u['email'] . ' — ' . $plan['name'] . ' ' . money($amount));
        notify($userId, 'Payment received — ' . $plan['name'] . ' plan active', money($amount) . ($periodEnd ? ' · renews ' . date('M j, Y', strtotime($periodEnd)) : ''), 'account/billing.php', 'fa-regular fa-credit-card');
    }
    return true;
}

/** Plan free par wapas (subscription khatam) */
function downgrade_to_free($userId, $reason = 'canceled')
{
    db_exec("UPDATE users SET plan_id = ?, subscription_status = ?, stripe_subscription_id = '', cancel_at_period_end = 0, plan_expires_at = NULL WHERE id = ?",
        [free_plan_id(), $reason, (int)$userId]);
}

/** Expired plans auto-downgrade (har request par sasta check, 1 dafa per 10 min) */
function expire_plans()
{
    $last = (int)setting('plans_checked_at', '0');
    if (time() - $last < 600) return;
    save_setting('plans_checked_at', (string)time());
    // 3 din grace: webhook der se aaye to renewal ko time mile
    foreach (db_all("SELECT id, email, name FROM users WHERE plan_expires_at IS NOT NULL AND plan_expires_at < DATE_SUB(NOW(), INTERVAL 3 DAY) AND plan_id <> ?", [free_plan_id()]) as $u) {
        downgrade_to_free($u['id'], 'expired');
        send_email($u['email'], 'custom', ['name' => $u['name']], 'Your plan has expired - ' . setting('site_name'),
            "Hi {name},\n\nYour paid plan has ended and your listing is now on the free plan. You can renew any time from your dashboard: {dashboard_url}\n\n" . setting('site_name'));
        log_activity('Plan expired', $u['email']);
    }
}
