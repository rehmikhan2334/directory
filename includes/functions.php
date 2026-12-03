<?php
// =====================================================
// Common helper functions
// =====================================================

/** Escape HTML output (prevents XSS) */
function e($str)
{
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

/** CSS/JS link with an automatic version (file time) so browsers can cache it safely */
function asset($path)
{
    $f = __DIR__ . '/../' . ltrim($path, '/');
    return BASE_URL . '/' . ltrim($path, '/') . '?v=' . (is_file($f) ? filemtime($f) : '1');
}

/** Smaller version of a remote demo photo for cards/thumbnails (picsum, pexels, ui-avatars) */
function img_sized($src, $w, $h = null)
{
    $u = img_url($src);
    if (str_contains($u, 'picsum.photos/')) return preg_replace('#/(\d+)/(\d+)(\?|$)#', '/' . (int)$w . '/' . (int)($h ?: $w) . '$3', $u, 1);
    if (str_contains($u, 'images.pexels.com/')) return preg_replace('#([?&](?:amp;)?w=)\d+#', '${1}' . (int)$w, $u);
    if (str_contains($u, 'ui-avatars.com/')) return preg_replace('#([?&](?:amp;)?size=)\d+#', '${1}' . (int)$w, $u);
    return $u;
}

function url($path = '')
{
    $path = ltrim($path, '/');
    if (pretty_urls_on()) $path = pretty_path($path);
    return BASE_URL . '/' . $path;
}

/** Admin > Settings > SEO: "SEO-friendly URLs" (requires a server rewrite: .htaccess / router.php) */
function pretty_urls_on()
{
    static $on = null;
    if ($on === null) {
        if (!function_exists('setting')) return false;
        try { $on = setting('pretty_urls') === '1'; } catch (Throwable $e) { return false; }
    }
    return $on;
}

/** profile.php?slug=x -> provider/x  (only when there are no other query params) */
function pretty_path($path)
{
    $hash = '';
    if (($h = strpos($path, '#')) !== false) { $hash = substr($path, $h); $path = substr($path, 0, $h); }
    static $map = ['profile.php' => 'provider/', 'post.php' => 'blog/', 'page.php' => 'page/'];
    static $plain = ['blog.php' => 'blog', 'locations.php' => 'locations', 'categories.php' => 'provider-types', 'join.php' => 'list-your-practice', 'search.php' => 'find-a-provider',
                     'about.php' => 'about', 'faq.php' => 'faq', 'how-it-works.php' => 'how-it-works', 'contact.php' => 'contact', 'treatments.php' => 'treatments', 'resources.php' => 'resources', 'glossary.php' => 'glossary'];
    if (preg_match('#^(profile\.php|post\.php|page\.php)\?slug=([^&]+)$#', $path, $m)) return $map[$m[1]] . $m[2] . $hash;
    if (isset($plain[$path])) return $plain[$path] . $hash;
    if (preg_match('#^search\.php\?treatment=([a-z0-9-]+)$#', $path, $m)) return 'treatment/' . $m[1] . $hash;
    if (preg_match('#^treatment\.php\?slug=([a-z0-9-]+)$#', $path, $m)) return 'treatments/' . $m[1] . $hash;
    return $path . $hash;
}

function redirect($path)
{
    header('Location: ' . (preg_match('#^https?://#', $path) ? $path : url($path)));
    exit;
}

function flash($type, $msg)
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function show_flash()
{
    if (empty($_SESSION['flash'])) return '';
    $html = '';
    foreach ($_SESSION['flash'] as $f) {
        $html .= '<div class="alert alert-' . e($f['type']) . '">' . e($f['msg']) . '</div>';
    }
    unset($_SESSION['flash']);
    return $html;
}

/* ---------- CSRF protection ---------- */
function csrf_token()
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_check()
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        die('Session expired. Please go back and try again.');
    }
}

function is_post()
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function post($key, $default = '')
{
    return isset($_POST[$key]) ? trim((string)$_POST[$key]) : $default;
}

function get($key, $default = '')
{
    return isset($_GET[$key]) ? trim((string)$_GET[$key]) : $default;
}

function slugify($text)
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-') ?: 'item';
}

/** Create a unique slug (table + column) */
function unique_slug($table, $text, $ignoreId = 0, $idCol = 'id')
{
    $base = slugify($text);
    $slug = $base;
    $i = 2;
    while (db_val("SELECT COUNT(*) FROM `$table` WHERE slug = ? AND `$idCol` <> ?", [$slug, (int)$ignoreId]) > 0) {
        $slug = $base . '-' . $i++;
    }
    return $slug;
}

/* ---------- Settings ---------- */
function setting($key, $default = '', $refresh = false)
{
    static $cache = null;
    if ($cache === null || $refresh) {
        $cache = [];
        foreach (db_all("SELECT skey, svalue FROM settings") as $r) $cache[$r['skey']] = $r['svalue'];
    }
    return $cache[$key] ?? $default;
}

function money($amount)
{
    return setting('currency', '$') . number_format((float)$amount, 2);
}

/* ---------- Image upload ---------- */
function upload_image($field, $subdir = 'images')
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return null;
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) throw new Exception('Upload failed.');
    if ($f['size'] > MAX_UPLOAD_MB * 1024 * 1024) throw new Exception('Image must be ' . MAX_UPLOAD_MB . 'MB or smaller.');

    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    $mime = mime_content_type($f['tmp_name']);
    if (!isset($allowed[$mime]) || !getimagesize($f['tmp_name'])) throw new Exception('Only JPG, PNG, WEBP or GIF images are allowed.');

    $dir = UPLOAD_DIR . $subdir . '/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($f['tmp_name'], $dir . $name)) throw new Exception('The file could not be saved.');
    return $subdir . '/' . $name;
}

function img_url($path, $fallback = 'assets/img/placeholder.svg')
{
    if (!$path) return url($fallback);
    if (preg_match('#^https?://#i', $path)) return e($path); // demo / external images
    return UPLOAD_URL . e($path);
}

function delete_upload($path)
{
    if ($path && !preg_match('#^https?://#i', $path) && is_file(UPLOAD_DIR . $path)) @unlink(UPLOAD_DIR . $path);
}

/* ---------- Plans & limits ---------- */
function free_plan_id()
{
    return (int)db_val("SELECT id FROM plans WHERE price = 0 ORDER BY sort_order, id LIMIT 1");
}

function user_plan($userId)
{
    return db_one("SELECT p.* FROM plans p JOIN users u ON u.plan_id = p.id WHERE u.id = ?", [(int)$userId])
        ?: db_one("SELECT * FROM plans WHERE id = ?", [free_plan_id()]);
}

function plan_cycle_label($cycle)
{
    return ['free' => 'Free', 'monthly' => '/ month', 'yearly' => '/ year', 'one_time' => 'one time'][$cycle] ?? $cycle;
}

/* ---------- Pagination ---------- */
function paginate($total, $perPage, $page)
{
    $pages = max(1, (int)ceil($total / $perPage));
    if ($pages <= 1) return '';
    $q = $_GET;
    $html = '<div class="pagination">';
    for ($i = 1; $i <= $pages; $i++) {
        $q['page'] = $i;
        $cls = $i == $page ? ' class="active"' : '';
        $html .= '<a' . $cls . ' href="?' . e(http_build_query($q)) . '">' . $i . '</a>';
    }
    return $html . '</div>';
}

function stars($rating)
{
    $rating = (float)$rating;
    $html = '<span class="stars">';
    for ($i = 1; $i <= 5; $i++) {
        $html .= $i <= round($rating) ? '<i class="fa-solid fa-star"></i>' : '<i class="fa-regular fa-star"></i>';
    }
    return $html . '</span>';
}

function post_types()
{
    return ['blog' => 'Articles', 'event' => 'Events', 'discussion' => 'Discussions', 'job' => 'Jobs', 'coupon' => 'Deals'];
}

function valid_email($email)
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}


function save_setting($key, $value)
{
    db_exec("INSERT INTO settings (skey, svalue) VALUES (?, ?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)", [$key, (string)$value]);
    setting($key, '', true);
}

function setting_json($key, $default = [])
{
    $v = json_decode(setting($key, ''), true);
    return is_array($v) ? $v : $default;
}

/* ---------- Homepage builder config (admin > Homepage) ---------- */
function homepage_defaults()
{
    return [
        'hero' => [
            'enabled' => 1, 'layout' => 'clinic', 'side_image' => stock_img(7579831, 1400),
            'badge' => '{count}+ providers listed',
            'title' => 'Find safe, trusted ketamine care', 'highlight' => 'ketamine care',
            'subtitle' => 'A trusted directory of providers for depression, PTSD, anxiety, chronic pain and end-of-life care.',
            'bg_image' => stock_img(7579831, 1920), 'overlay' => 65,
            'show_search' => 1, 'show_popular' => 0, 'show_stats' => 0,
            'btn1_text' => '', 'btn1_link' => 'search.php', 'btn2_text' => '', 'btn2_link' => 'join.php',
        ],
        'sections' => [
            'trust'        => ['enabled' => 1, 'order' => 0, 'eyebrow' => '', 'title' => '', 'subtitle' => '',
                               'items' => [
                                   ['icon' => 'fa-solid fa-shield-halved', 'title' => 'Verified Providers', 'text' => 'Licence details reviewed before badges'],
                                   ['icon' => 'fa-regular fa-clipboard', 'title' => 'Licensed Professionals', 'text' => 'Credentials shown on every profile'],
                                   ['icon' => 'fa-regular fa-heart', 'title' => 'Insurance Accepted', 'text' => 'Filter providers that take insurance'],
                                   ['icon' => 'fa-solid fa-users', 'title' => '{count}+ Providers', 'text' => 'Trusted by patients across the country'],
                               ]],
            'how'          => ['enabled' => 1, 'order' => 1, 'eyebrow' => '', 'title' => 'How it works', 'subtitle' => '',
                               'steps' => [
                                   ['icon' => 'fa-solid fa-magnifying-glass', 'title' => 'Search', 'text' => 'Find providers by category, location, and specialty.'],
                                   ['icon' => 'fa-regular fa-comments', 'title' => 'Compare & read reviews', 'text' => 'See credentials, services, and moderated patient reviews.'],
                                   ['icon' => 'fa-regular fa-calendar-check', 'title' => 'Book safely', 'text' => 'Contact or book with confidence through our trusted platform.'],
                               ]],
            'featured'     => ['enabled' => 1, 'order' => 2, 'eyebrow' => '', 'title' => 'Featured providers', 'subtitle' => '', 'limit' => 4],
            'categories'   => ['enabled' => 1, 'order' => 3, 'eyebrow' => '', 'title' => 'Browse by category', 'subtitle' => '', 'limit' => 4],
            'providers'    => ['enabled' => 1, 'order' => 4, 'eyebrow' => '', 'title' => "Grow your practice.\nHelp more people heal.",
                               'subtitle' => 'Join a trusted network of verified providers and connect with patients who are seeking safe, professional care.',
                               'bullets' => "Get verified & build trust\nIncrease visibility\nHighlight your specialties\nGrow your practice",
                               'btn_text' => 'List Your Practice', 'btn_link' => 'join.php', 'image' => stock_img(4266944, 900)],
            'testimonials' => ['enabled' => 1, 'order' => 5, 'eyebrow' => '', 'title' => 'Patient Experiences', 'subtitle' => '', 'limit' => 6],
            'blog'         => ['enabled' => 1, 'order' => 6, 'eyebrow' => '', 'title' => 'Latest from the blog', 'subtitle' => '', 'limit' => 4],
            'cta'          => ['enabled' => 1, 'order' => 7, 'eyebrow' => '', 'title' => 'Ready to take the next step?', 'subtitle' => 'Find a trusted provider and start your healing journey today.',
                               'btn1_text' => 'Find a Provider', 'btn1_link' => 'search.php', 'btn2_text' => '', 'btn2_link' => ''],
            // Extra sections (off by default — switch on in Admin > Homepage)
            'cities'       => ['enabled' => 0, 'order' => 8, 'eyebrow' => '', 'title' => 'Popular locations', 'subtitle' => 'Explore top cities with trusted providers', 'limit' => 6],
            'treatments'   => ['enabled' => 0, 'order' => 9, 'eyebrow' => '', 'title' => 'Explore treatment options', 'subtitle' => 'What is FDA-approved, what is off-label, and what to ask.', 'limit' => 6],
            'ad'           => ['enabled' => 0, 'order' => 10, 'eyebrow' => '', 'title' => '', 'subtitle' => '', 'limit' => 1],
            'faq'          => ['enabled' => 0, 'order' => 11, 'eyebrow' => '', 'title' => 'Questions people ask', 'subtitle' => '', 'limit' => 4],
            'newsletter'   => ['enabled' => 0, 'order' => 12, 'eyebrow' => 'Stay informed', 'title' => 'Get new guides in your inbox', 'subtitle' => 'Occasional, plain-language updates on finding safe, trusted care.', 'limit' => 1],
            'recent'       => ['enabled' => 0, 'order' => 13, 'eyebrow' => '', 'title' => 'Recently added', 'subtitle' => 'The newest providers in the directory', 'limit' => 4],
            'events'       => ['enabled' => 0, 'order' => 14, 'eyebrow' => '', 'title' => 'Upcoming events', 'subtitle' => '', 'limit' => 3],
            'deals'        => ['enabled' => 0, 'order' => 15, 'eyebrow' => '', 'title' => 'Deals & offers', 'subtitle' => '', 'limit' => 4],
        ],
    ];
}

function homepage_section_names()
{
    return ['trust' => 'Trust Bar (4 points)', 'providers' => 'For Providers (join section)', 'categories' => 'Categories', 'featured' => 'Featured Listings', 'how' => 'How It Works', 'cities' => 'Popular Cities',
            'ad' => 'Banner Ad', 'events' => 'Upcoming Events', 'deals' => 'Deals & Coupons', 'testimonials' => 'Customer Reviews',
            'cta' => 'Call To Action', 'recent' => 'Recently Added', 'blog' => 'Blog Articles', 'treatments' => 'Conditions & Treatments', 'faq' => 'FAQ', 'newsletter' => 'Newsletter'];
}

function homepage_config()
{
    $d = homepage_defaults();
    $saved = setting_json('homepage');
    $cfg = $d;
    if (!empty($saved['hero'])) $cfg['hero'] = array_merge($d['hero'], $saved['hero']);
    foreach ($d['sections'] as $k => $sec) {
        if (!empty($saved['sections'][$k])) $cfg['sections'][$k] = array_merge($sec, $saved['sections'][$k]);
    }
    uasort($cfg['sections'], fn($a, $b) => (int)$a['order'] <=> (int)$b['order']);
    return $cfg;
}

/* ---------- Menus (admin > Menus) ---------- */
function menu_defaults()
{
    return [
        'header' => [
            ['label' => 'Home', 'url' => 'index.php'],
            ['label' => 'Providers', 'url' => 'search.php'],
            ['label' => 'Services', 'url' => 'treatments.php'],
            ['label' => 'Locations', 'url' => 'locations.php'],
            ['label' => 'Blogs', 'url' => 'blog.php'],
        ],
        'footer_explore' => [
            ['label' => 'Providers', 'url' => 'search.php'],
            ['label' => 'Services', 'url' => 'treatments.php'],
            ['label' => 'Locations', 'url' => 'locations.php'],
            ['label' => 'Blogs', 'url' => 'blog.php'],
        ],
        'footer_patients' => [
            ['label' => 'How It Works', 'url' => 'how-it-works.php'],
            ['label' => 'Resources', 'url' => 'resources.php'],
            ['label' => 'FAQs', 'url' => 'faq.php'],
            ['label' => 'Contact', 'url' => 'contact.php'],
        ],
        'footer_business' => [
            ['label' => 'Resources', 'url' => 'how-it-works.php?for=providers'],
            ['label' => 'List Now', 'url' => 'join.php'],
            ['label' => 'Login', 'url' => 'login.php'],
            ['label' => 'Pricing', 'url' => 'plans.php'],
        ],
    ];
}

function menu($key)
{
    $saved = setting_json('menus');
    return $saved[$key] ?? menu_defaults()[$key] ?? [];
}

/** Menu link: relative (page.php) or full URLs both work */
function link_url($u)
{
    return preg_match('#^(https?:|mailto:|tel:|\#)#i', $u) ? $u : url($u);
}

/** Ketamine Advisor brand mark (inline SVG, colours follow the theme) */
function brand_mark_svg($size = 40)
{
    // Ring + four-point compass star (north/east accent, south/west deep)
    return '<svg class="brand-mark" viewBox="0 0 64 64" width="' . (int)$size . '" height="' . (int)$size . '" aria-hidden="true" focusable="false">'
        . '<circle cx="32" cy="32" r="28" fill="none" stroke="currentColor" stroke-width="3.2"/>'
        . '<path d="M32 6l4.6 21.4L32 32z" fill="var(--accent)"/><path d="M32 6l-4.6 21.4L32 32z" fill="var(--accent)" opacity=".78"/>'
        . '<path d="M58 32l-21.4 4.6L32 32z" fill="var(--accent)"/><path d="M58 32l-21.4-4.6L32 32z" fill="var(--accent)" opacity=".78"/>'
        . '<path d="M32 58l-4.6-21.4L32 32z" fill="var(--mark-south, #0A3F44)"/><path d="M32 58l4.6-21.4L32 32z" fill="var(--mark-south, #0A3F44)" opacity=".8"/>'
        . '<path d="M6 32l21.4-4.6L32 32z" fill="var(--mark-south, #0A3F44)"/><path d="M6 32l21.4 4.6L32 32z" fill="var(--mark-south, #0A3F44)" opacity=".8"/>'
        . '<circle cx="32" cy="32" r="2.6" fill="var(--mark-dot, #fff)"/></svg>';
}

function site_logo_html($class = 'logo')
{
    $logo = setting('site_logo');
    $inner = $logo
        ? '<img src="' . img_url($logo) . '" alt="' . e(setting('site_name')) . '" style="height:40px !important;width:auto !important;max-width:200px !important">'
        : '<span class="logo-mark">' . brand_mark_svg() . '</span><span class="logo-text">' . e(setting('site_name'))
          . (setting('logo_tagline', 'Find trusted local pros') !== '' ? '<small>' . e(setting('logo_tagline', 'Find trusted local pros')) . '</small>' : '') . '</span>';
    return '<a class="' . $class . '" href="' . url('index.php') . '">' . $inner . '</a>';
}

/* ---------- Activity log ---------- */
function log_activity($action, $details = '')
{
    $u = function_exists('current_user') ? current_user() : null;
    try {
        db_exec("INSERT INTO activity_log (user_id, user_name, action, details, ip) VALUES (?, ?, ?, ?, ?)",
            [$u['id'] ?? null, $u['name'] ?? 'Guest', mb_substr($action, 0, 100), mb_substr($details, 0, 500), $_SERVER['REMOTE_ADDR'] ?? '']);
    } catch (Exception $e) {
    }
}

/* ---------- Emails (templates + log) ---------- */
function send_email($to, $tkey, $vars = [], $subject = null, $body = null)
{
    if ($tkey !== 'custom') {
        $t = db_one("SELECT * FROM email_templates WHERE tkey = ?", [$tkey]);
        if (!$t) return false;
        $subject = $t['subject'];
        $body = $t['body'];
    }
    $vars += [
        'site_name' => setting('site_name'), 'contact_email' => setting('contact_email'),
        'dashboard_url' => (isset($_SERVER['HTTP_HOST']) ? (empty($_SERVER['HTTPS']) ? 'http://' : 'https://') . $_SERVER['HTTP_HOST'] : '') . url('account/index.php'),
    ];
    foreach ($vars as $k => $v) {
        $subject = str_replace('{' . $k . '}', (string)$v, $subject);
        $body = str_replace('{' . $k . '}', (string)$v, $body);
    }
    $status = 'logged';
    if (setting('send_emails') === '1' && valid_email($to)) {
        $from = setting('email_from', setting('contact_email'));
        $headers = 'From: ' . setting('email_from_name', setting('site_name')) . ' <' . $from . ">\r\nContent-Type: text/plain; charset=UTF-8";
        $status = @mail($to, $subject, $body, $headers) ? 'sent' : 'failed';
    }
    db_exec("INSERT INTO email_log (to_email, subject, body, template, status) VALUES (?, ?, ?, ?, ?)", [$to, $subject, $body, $tkey, $status]);
    return $status !== 'failed';
}

/* ---------- Banner ads ---------- */
function show_ad($position, $class = '')
{
    if (setting('enable_ads', '1') !== '1') return '';
    $ad = db_one("SELECT * FROM ads WHERE position = ? AND status = 'active'
                  AND (start_date IS NULL OR start_date <= CURDATE()) AND (end_date IS NULL OR end_date >= CURDATE())
                  ORDER BY RAND() LIMIT 1", [$position]);
    if (!$ad) return '';
    db_exec("UPDATE ads SET impressions = impressions + 1 WHERE id = ?", [(int)$ad['id']]);
    return '<a class="ad-banner ad-' . e($position) . ' ' . e($class) . '" href="' . url('ad.php?id=' . $ad['id']) . '" target="_blank" rel="sponsored noopener">'
        . '<span class="ad-label">Ad</span><img src="' . img_url($ad['image']) . '" alt="' . e($ad['title']) . '" loading="lazy"></a>';
}

/* ---------- Discount codes ---------- */
/** Returns: [discountAmount, errorMessage|null, codeRow] */
function check_discount($code, $plan)
{
    $code = strtoupper(trim($code));
    if ($code === '') return [0, null, null];
    $d = db_one("SELECT * FROM discount_codes WHERE code = ?", [$code]);
    if (!$d || $d['status'] !== 'active') return [0, 'This discount code is not valid.', null];
    if ($d['expires_at'] && $d['expires_at'] < date('Y-m-d')) return [0, 'This discount code has expired.', null];
    if ($d['max_uses'] > 0 && $d['used'] >= $d['max_uses']) return [0, 'This discount code has reached its usage limit.', null];
    if ($d['plan_id'] && $d['plan_id'] != $plan['id']) return [0, 'This code does not apply to the selected plan.', null];
    $amount = $d['type'] === 'percent' ? $plan['price'] * $d['value'] / 100 : $d['value'];
    return [round(min($amount, $plan['price']), 2), null, $d];
}

function time_ago($datetime)
{
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff / 60) . ' min ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    return date('M d, Y', strtotime($datetime));
}

/* ---------- Notifications (bell in header) ---------- */
function notify($userId, $title, $body = '', $link = '', $icon = 'fa-regular fa-bell')
{
    if (!$userId) return;
    try {
        db_exec("INSERT INTO notifications (user_id, icon, title, body, link) VALUES (?, ?, ?, ?, ?)",
            [(int)$userId, $icon, mb_substr($title, 0, 200), mb_substr($body, 0, 500), $link]);
    } catch (Throwable $e) {
    }
}

/** Daily provider stats (views / enquiries / clicks) */
function bump_stat($memberId, $field = 'views')
{
    if (!in_array($field, ['views', 'enquiries', 'clicks'], true) || !$memberId) return;
    try {
        db_exec("INSERT INTO profile_stats (member_id, day, $field) VALUES (?, CURDATE(), 1) ON DUPLICATE KEY UPDATE $field = $field + 1", [(int)$memberId]);
    } catch (Throwable $e) {
    }
}

/** Free stock photo (Pexels) URL by photo id */
function stock_img($id, $w = 1200)
{
    return 'https://images.pexels.com/photos/' . (int)$id . '/pexels-photo-' . (int)$id . '.jpeg?auto=compress&cs=tinysrgb&w=' . (int)$w;
}

/** City photo: uploaded image, else a curated free photo, else a generic landscape */
function city_image($c)
{
    if (!empty($c['image'])) return img_url($c['image']);
    $map = ['chicago' => 2124703, 'miami' => 9400825, 'new-york' => 462337, 'nashville' => 2839447, 'denver' => 2437289, 'boulder' => 4555893,
            'seattle' => 2295433, 'sedona' => 1752953, 'salt-lake-city' => 2437296];
    $slug = $c['slug'] ?? slugify($c['name'] ?? '');
    if (isset($map[$slug])) return stock_img($map[$slug], 700);
    $generic = [2437289, 4555893, 2437296, 1752953, 2295433, 2503500];
    return stock_img($generic[crc32($slug) % count($generic)], 700);
}


/** Plan feature check: chat, social, map (plans.allow_*). Missing plan = free features only. */
function plan_allows($plan, string $feature): bool
{
    if (!$plan) return false;
    $col = 'allow_' . $feature;
    return !array_key_exists($col, $plan) || (int)$plan[$col] === 1;
}

/** Locked-feature notice with an upgrade button (member dashboard) */
function upgrade_lock(string $title, string $text): string
{
    return '<div class="lock-card"><span class="lock-ic"><i class="fa-solid fa-lock"></i></span><div><h3>' . e($title) . '</h3><p>' . e($text) . '</p></div>'
         . '<a class="btn" href="' . url('account/billing.php') . '"><i class="fa-solid fa-crown"></i> Upgrade plan</a></div>';
}

/** What a plan includes, for pricing tables: [label, included(bool)] */
function plan_features(array $p): array
{
    $n = fn($v, $one, $many) => (int)$v . ' ' . ((int)$v === 1 ? $one : $many);
    return [
        ['Listing with practice details & address', true],
        [$n($p['max_categories'], 'main category', 'main categories') . ' + services', true],
        [$n($p['max_photos'], 'gallery photo', 'gallery photos'), (int)$p['max_photos'] > 0],
        [$n($p['max_posts'], 'article / event / deal', 'articles, events & deals'), (int)$p['max_posts'] > 0],
        ['Phone & website on listing', !empty($p['show_contact'])],
        ['Patient enquiries & quote leads', !empty($p['receive_leads'])],
        ['Live chat with patients', plan_allows($p, 'chat')],
        ['Social media links', plan_allows($p, 'social')],
        ['Exact map pin & directions', plan_allows($p, 'map')],
        ['Higher placement in search', (int)$p['search_priority'] > 0],
        ['Featured badge & homepage spotlight', !empty($p['featured'])],
    ];
}

/**
 * Sanitise rich-text HTML from the editor: keeps a safe whitelist of tags, attributes and
 * inline styles, and only YouTube / Vimeo embeds. Everything else is removed.
 */
function clean_html(?string $html): string
{
    $html = trim((string)$html);
    if ($html === '') return '';
    $allowed = ['p' => [], 'br' => [], 'b' => [], 'strong' => [], 'i' => [], 'em' => [], 'u' => [], 's' => [], 'strike' => [],
        'h2' => [], 'h3' => [], 'h4' => [], 'blockquote' => [], 'ul' => [], 'ol' => [], 'li' => [], 'hr' => [], 'span' => [], 'div' => [],
        'a' => ['href', 'target'], 'img' => ['src', 'alt', 'width'], 'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [],
        'th' => ['colspan', 'rowspan'], 'td' => ['colspan', 'rowspan'], 'iframe' => ['src'], 'sub' => [], 'sup' => [], 'pre' => [], 'code' => []];
    $styleOk = ['color', 'background-color', 'font-size', 'font-weight', 'font-style', 'text-decoration', 'text-decoration-line', 'text-align', 'line-height', 'margin-left', 'padding-left'];
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8"?><div id="__rte">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $root = $doc->getElementById('__rte');
    if (!$root) return e(strip_tags($html));
    $walk = function (DOMNode $node) use (&$walk, $allowed, $styleOk, $doc) {
        for ($i = $node->childNodes->length - 1; $i >= 0; $i--) {
            $c = $node->childNodes->item($i);
            if ($c instanceof DOMComment) { $node->removeChild($c); continue; }
            if (!$c instanceof DOMElement) continue;
            $tag = strtolower($c->tagName);
            if ($tag === 'font') { // legacy execCommand output -> span
                $span = $doc->createElement('span');
                while ($c->firstChild) $span->appendChild($c->firstChild);
                if ($c->getAttribute('color')) $span->setAttribute('style', 'color:' . $c->getAttribute('color'));
                $node->replaceChild($span, $c); $c = $span; $tag = 'span';
            }
            if (!isset($allowed[$tag])) {
                if (in_array($tag, ['script', 'style', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'svg', 'math'], true)) { $node->removeChild($c); continue; }
                $walk($c); // unwrap unknown tags, keep their text
                while ($c->firstChild) $node->insertBefore($c->firstChild, $c);
                $node->removeChild($c);
                continue;
            }
            foreach (iterator_to_array($c->attributes) as $attr) {
                $name = strtolower($attr->name); $val = trim($attr->value);
                if ($name === 'style') {
                    $keep = [];
                    foreach (explode(';', $val) as $decl) {
                        [$prop, $v] = array_map('trim', explode(':', $decl, 2) + [1 => '']);
                        $prop = strtolower($prop);
                        if (in_array($prop, $styleOk, true) && $v !== '' && preg_match('/^[#a-z0-9.,%() \-]+$/i', $v) && !preg_match('/url|expression|javascript/i', $v)) $keep[] = $prop . ':' . $v;
                    }
                    $keep ? $c->setAttribute('style', implode(';', $keep)) : $c->removeAttribute('style');
                    continue;
                }
                if (!in_array($name, $allowed[$tag], true)) { $c->removeAttribute($attr->name); continue; }
                if (in_array($name, ['href', 'src'], true)) {
                    $okUrl = $tag === 'iframe'
                        ? preg_match('#^https://(www\.youtube(-nocookie)?\.com/embed/|player\.vimeo\.com/video/)[\w\-/?=&.]+$#i', $val)
                        : preg_match('#^(https?://|mailto:|/|uploads/)#i', $val);
                    if (!$okUrl) { $tag === 'iframe' ? $node->removeChild($c) : $c->removeAttribute($attr->name); if ($tag === 'iframe') continue 2; }
                }
            }
            if ($tag === 'a') { $c->setAttribute('rel', 'nofollow noopener'); if ($c->getAttribute('target') !== '_blank') $c->removeAttribute('target'); }
            if ($tag === 'iframe') { $c->setAttribute('allowfullscreen', ''); $c->setAttribute('loading', 'lazy'); $c->setAttribute('frameborder', '0'); }
            if ($tag === 'img') { if (!$c->getAttribute('src')) { $node->removeChild($c); continue; } $c->setAttribute('loading', 'lazy'); }
            $walk($c);
        }
    };
    $walk($root);
    $out = '';
    foreach ($root->childNodes as $ch) $out .= $doc->saveHTML($ch);
    return trim($out);
}

/** Show stored rich text: sanitised HTML, or plain text with line breaks for older entries */
function rich_text(?string $text): string
{
    $text = (string)$text;
    if ($text === strip_tags($text)) {
        return implode('', array_map(fn($p) => '<p>' . nl2br(e($p)) . '</p>', array_filter(preg_split('/\r?\n\s*\r?\n/', trim($text)))));
    }
    return clean_html($text);
}

/** Visible text length of rich text (for "required" checks) */
function rich_text_length(?string $html): int
{
    return mb_strlen(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace(['<br>', '</p>'], ' ', (string)$html)), ENT_QUOTES, 'UTF-8'))));
}
