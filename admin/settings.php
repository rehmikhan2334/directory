<?php
require '_init.php';

// group => [key => [label, type, help]]
$groups = [
    'general' => ['General', 'fa-solid fa-sliders', [
        'site_name'     => ['Site name', 'text', ''],
        'site_tagline'  => ['Tagline', 'text', 'A short slogan used in the page title and footer'],
        'currency'      => ['Currency symbol', 'text', 'Jaise $, Rs, AED'],
        'per_page'      => ['Results per page', 'number', ''],
        'footer_text'   => ['Footer text', 'textarea', ''],
    ]],
    'branding' => ['Branding', 'fa-solid fa-palette', [
        'site_logo'     => ['Logo', 'image', 'Transparent PNG or SVG logo, displayed at about 40px high'],
        'favicon'       => ['Favicon', 'image', 'Square image 64×64'],
        'logo_tagline'  => ['Logo tagline', 'text', 'Small text under the site name (shown when no logo image is uploaded)'],
        'primary_color' => ['Primary color (teal)', 'color', 'Colour for headings, links, footer and icons'],
        'accent_color'  => ['Accent color (orange)', 'color', 'Colour for buttons and highlights'],
        'dark_color'    => ['Dark color (navy)', 'color', 'Top bar, CTA box and admin sidebar'],
    ]],
    'seo' => ['SEO', 'fa-solid fa-magnifying-glass-chart', [
        'meta_title'       => ['Homepage meta title', 'text', ''],
        'meta_description' => ['Homepage meta description', 'textarea', ''],
        'google_analytics' => ['Google Analytics ID', 'text', 'Jaise G-XXXXXXX'],
        'pretty_urls'      => ['SEO-friendly URLs (/provider/name, /blog/title)', 'bool', 'Requires .htaccess on Apache or router.php with php -S (both are included). See the README for Nginx.'],
    ]],
    'contact' => ['Contact & Social', 'fa-solid fa-address-book', [
        'contact_email'   => ['Contact email', 'email', ''],
        'contact_phone'   => ['Contact phone', 'text', ''],
        'contact_address' => ['Address', 'text', ''],
        'facebook_url'    => ['Facebook URL', 'text', ''],
        'instagram_url'   => ['Instagram URL', 'text', ''],
        'linkedin_url'    => ['LinkedIn URL', 'text', ''],
        'twitter_url'     => ['X / Twitter URL', 'text', ''],
        'youtube_url'     => ['YouTube URL', 'text', ''],
    ]],
    'features' => ['Members & Features', 'fa-solid fa-toggle-on', [
        'allow_registration'   => ['Allow new provider sign-ups', 'bool', ''],
        'auto_approve_members' => ['Naye members auto-approve', 'bool', ''],
        'auto_approve_reviews' => ['Reviews auto-approve', 'bool', ''],
        'enable_claims'        => ['"Claim this listing" on', 'bool', ''],
        'enable_ads'           => ['Show banner ads', 'bool', ''],
        'enable_chat'          => ['Enable live chat on listings', 'bool', ''],
        'profile_reviews'      => ['Show reviews on provider profiles', 'bool', 'Shows the rating, reviews and the "Write a review" form on each listing'],
        'quote_max_matches'    => ['Maximum providers per quote request', 'number', ''],
        'maintenance_mode'     => ['Maintenance mode (site closed to visitors)', 'bool', ''],
        'allow_user_accounts'  => ['Allow patients / users to create free accounts', 'bool', ''],
        'require_email_verification' => ['Require email verification before login', 'bool', 'Turn on real emails in the Email tab first'],
        'demo_mode'            => ['Show the "Demo site" banner at the top of every page', 'bool', 'Demo listings always keep their own "Demo listing" label. To delete demo listings, use Tools > Demo Data'],
        'medical_disclaimer'   => ['Medical disclaimer (shown on profiles, search and footer)', 'textarea', ''],
    ]],
    'payments' => ['Payments (Stripe)', 'fa-brands fa-stripe-s', [
        'stripe_publishable_key' => ['Publishable key', 'text', 'pk_test_... (test mode) or pk_live_...'],
        'stripe_secret_key'      => ['Secret key', 'password', 'sk_test_... — when empty, paid plans create a manual invoice'],
        'stripe_webhook_secret'  => ['Webhook signing secret', 'password', 'whsec_... — from Stripe Dashboard > Developers > Webhooks'],
        'stripe_currency'        => ['Currency code', 'text', 'usd, eur, gbp, pkr ...'],
    ]],
    'maps' => ['Maps', 'fa-solid fa-map-location-dot', [
        'google_maps_key' => ['Google Maps API key (optional)', 'text', 'With a key, members can drag or click the pin on a Google map and search their address in the dashboard. Without a key, a Google map preview and "Use my location" are shown. Enable the Maps JavaScript API and Places API in Google Cloud, and restrict the key to your website.'],
        'map_default_lat' => ['Default map latitude', 'text', 'Jaise 31.5204 (Lahore)'],
        'map_default_lng' => ['Default map longitude', 'text', 'Jaise 74.3587'],
    ]],
    'email' => ['Email', 'fa-solid fa-envelope', [
        'send_emails'     => ['Send real emails (server mail())', 'bool', 'When off, emails are only saved to the Email Log'],
        'email_from_name' => ['From name', 'text', ''],
        'email_from'      => ['From email', 'email', 'An address on your own domain (e.g. no-reply@yourdomain.com)'],
    ]],
];
$tab = isset($groups[get('tab')]) ? get('tab') : 'general';

if (is_post()) {
    csrf_check();
    foreach ($groups[$tab][2] as $key => [$label, $type]) {
        if ($type === 'image') {
            try {
                $img = upload_image($key . '_file', 'site');
            } catch (Exception $ex) {
                flash('error', $ex->getMessage());
                redirect('admin/settings.php?tab=' . $tab);
            }
            if ($img) save_setting($key, $img);
            elseif (post($key . '_remove')) save_setting($key, '');
            continue;
        }
        save_setting($key, $type === 'bool' ? (post($key) ? '1' : '0') : post($key));
    }
    flash('success', $groups[$tab][0] . ' settings saved.');
    redirect('admin/settings.php?tab=' . $tab);
}

$pageTitle = 'Settings';
require '../includes/dash_header.php';
?>
<div class="tabs-nav">
  <?php foreach ($groups as $k => [$name, $icon]): ?><a class="<?= $tab === $k ? 'active' : '' ?>" href="?tab=<?= $k ?>"><i class="<?= $icon ?>"></i> <?= e($name) ?></a><?php endforeach; ?>
</div>
<div class="card narrow-card" style="max-width:760px">
  <form method="post" enctype="multipart/form-data" class="form">
    <?= csrf_field() ?>
    <?php foreach ($groups[$tab][2] as $key => [$label, $type, $help]): ?>
      <?php if ($type === 'bool'): ?>
        <label class="check" style="margin:12px 0 !important"><span class="switch"><input type="checkbox" name="<?= $key ?>" value="1" <?= setting($key) === '1' ? 'checked' : '' ?>><span></span></span> <?= e($label) ?></label>
      <?php elseif ($type === 'image'): ?>
        <label><?= e($label) ?></label>
        <?php if (setting($key)): ?><img src="<?= img_url(setting($key)) ?>" alt="" style="height:48px !important;width:auto !important;max-width:240px !important;margin-bottom:8px;border:1px solid var(--border);border-radius:8px;padding:4px;background:#fff"><label class="check"><input type="checkbox" name="<?= $key ?>_remove" value="1"> Remove</label><?php endif; ?>
        <input type="file" name="<?= $key ?>_file" accept="image/*">
      <?php elseif ($type === 'textarea'): ?>
        <label><?= e($label) ?></label><textarea name="<?= $key ?>" rows="3"><?= e(setting($key)) ?></textarea>
      <?php else: ?>
        <label><?= e($label) ?></label><input type="<?= $type ?>" name="<?= $key ?>" value="<?= e(setting($key)) ?>">
      <?php endif; ?>
      <?php if ($help): ?><div class="help"><?= e($help) ?></div><?php endif; ?>
      <?php if ($key === 'stripe_currency'): ?>
        <div class="alert alert-info" style="margin-top:16px">Webhook endpoint URL: <code><?= e(site_base_url() . url('stripe-webhook.php')) ?></code><br>
        Events: <code>checkout.session.completed</code>, <code>invoice.paid</code>, <code>invoice.payment_failed</code>, <code>customer.subscription.updated</code>, <code>customer.subscription.deleted</code><br>
        Status: <?= stripe_enabled() ? '<b style="color:#059669">Stripe connected' . (str_starts_with(setting('stripe_secret_key'), 'sk_test') ? ' (test mode)' : ' (LIVE)') . '</b>' : '<b>Not configured — paid plans create manual invoices</b>' ?></div>
      <?php endif; ?>
    <?php endforeach; ?>
    <button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> Save <?= e($groups[$tab][0]) ?></button>
  </form>
</div>
<?php require '../includes/dash_footer.php'; ?>
