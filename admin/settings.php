<?php
require '_init.php';

// group => [key => [label, type, help]]
$groups = [
    'general' => ['General', 'fa-solid fa-sliders', [
        'site_name'     => ['Site name', 'text', ''],
        'site_tagline'  => ['Tagline', 'text', 'Chhota sa slogan, title aur footer mein use hota hai'],
        'currency'      => ['Currency symbol', 'text', 'Jaise $, Rs, AED'],
        'per_page'      => ['Results per page', 'number', ''],
        'footer_text'   => ['Footer text', 'textarea', ''],
    ]],
    'branding' => ['Branding', 'fa-solid fa-palette', [
        'site_logo'     => ['Logo', 'image', 'PNG/SVG-like transparent logo, height ~40px par dikhta hai'],
        'favicon'       => ['Favicon', 'image', 'Square image 64×64'],
        'logo_tagline'  => ['Logo tagline', 'text', 'Logo ke neeche chhota text (jab logo image na ho)'],
        'primary_color' => ['Primary color (teal)', 'color', 'Headings, links, footer aur icons ka rang'],
        'accent_color'  => ['Accent color (orange)', 'color', 'Buttons aur highlights ka rang'],
        'dark_color'    => ['Dark color (navy)', 'color', 'Top bar, CTA box aur admin sidebar'],
    ]],
    'seo' => ['SEO', 'fa-solid fa-magnifying-glass-chart', [
        'meta_title'       => ['Homepage meta title', 'text', ''],
        'meta_description' => ['Homepage meta description', 'textarea', ''],
        'google_analytics' => ['Google Analytics ID', 'text', 'Jaise G-XXXXXXX'],
        'pretty_urls'      => ['SEO-friendly URLs (/provider/name, /blog/title)', 'bool', 'Apache par .htaccess, Codespaces/php -S par router.php chahiye (dono repo mein hain). Nginx ke liye README dekhein.'],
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
        'allow_registration'   => ['Naye members signup kar sakte hain', 'bool', ''],
        'auto_approve_members' => ['Naye members auto-approve', 'bool', ''],
        'auto_approve_reviews' => ['Reviews auto-approve', 'bool', ''],
        'enable_claims'        => ['"Claim this listing" on', 'bool', ''],
        'enable_ads'           => ['Banner ads dikhayein', 'bool', ''],
        'enable_chat'          => ['Listing par live chat on', 'bool', ''],
        'quote_max_matches'    => ['Quote request kitne members ko jaye', 'number', ''],
        'maintenance_mode'     => ['Maintenance mode (site visitors ke liye band)', 'bool', ''],
        'allow_user_accounts'  => ['Patients / users free account bana sakte hain', 'bool', ''],
        'require_email_verification' => ['Login se pehle email verification zaroori', 'bool', 'On karne se pehle Email tab mein real emails on karein'],
        'demo_mode'            => ['"Demo data" notice dikhayein', 'bool', 'Demo listings delete karne ke liye Tools > Demo Data'],
        'medical_disclaimer'   => ['Medical disclaimer (profile, search aur footer par)', 'textarea', ''],
    ]],
    'payments' => ['Payments (Stripe)', 'fa-brands fa-stripe-s', [
        'stripe_publishable_key' => ['Publishable key', 'text', 'pk_test_... (test mode) ya pk_live_...'],
        'stripe_secret_key'      => ['Secret key', 'password', 'sk_test_... — khali ho to paid plans par manual invoice banti hai'],
        'stripe_webhook_secret'  => ['Webhook signing secret', 'password', 'whsec_... — Stripe Dashboard > Developers > Webhooks se'],
        'stripe_currency'        => ['Currency code', 'text', 'usd, eur, gbp, pkr ...'],
    ]],
    'maps' => ['Maps', 'fa-solid fa-map-location-dot', [
        'google_maps_key' => ['Google Maps API key (optional)', 'text', 'Key ho to member dashboard mein Google map par pin drag/click + address search chalega. Khali ho to Google map preview + "Use my location" chalega. Google Cloud mein Maps JavaScript API + Places API enable karein aur key ko apni website tak restrict karein.'],
        'map_default_lat' => ['Default map latitude', 'text', 'Jaise 31.5204 (Lahore)'],
        'map_default_lng' => ['Default map longitude', 'text', 'Jaise 74.3587'],
    ]],
    'email' => ['Email', 'fa-solid fa-envelope', [
        'send_emails'     => ['Send real emails (server mail())', 'bool', 'Off ho to emails sirf Email Log mein save hoti hain'],
        'email_from_name' => ['From name', 'text', ''],
        'email_from'      => ['From email', 'email', 'Apni domain ki email (jaise no-reply@yourdomain.com)'],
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
    flash('success', $groups[$tab][0] . ' settings save ho gayi.');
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
