<?php
// =====================================================
// Common helper functions
// =====================================================

/** HTML output safe karo (XSS se bachao) */
function e($str)
{
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function url($path = '')
{
    return BASE_URL . '/' . ltrim($path, '/');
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

/** Unique slug banao (table + column) */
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
    if ($f['size'] > MAX_UPLOAD_MB * 1024 * 1024) throw new Exception('Image ' . MAX_UPLOAD_MB . 'MB se bari nahi honi chahiye.');

    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    $mime = mime_content_type($f['tmp_name']);
    if (!isset($allowed[$mime]) || !getimagesize($f['tmp_name'])) throw new Exception('Sirf JPG, PNG, WEBP ya GIF image allowed hai.');

    $dir = UPLOAD_DIR . $subdir . '/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($f['tmp_name'], $dir . $name)) throw new Exception('File save nahi ho saki.');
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
            'enabled' => 1, 'layout' => 'split', 'side_image' => 'https://picsum.photos/seed/hero-people/900/1000',
            'badge' => '{count}+ verified businesses listed',
            'title' => 'Find the best local businesses you can trust', 'highlight' => 'best local businesses',
            'subtitle' => 'Compare reviews, explore services and connect with top-rated professionals in seconds.',
            'bg_image' => 'https://picsum.photos/seed/city-skyline/1920/1080', 'overlay' => 70,
            'show_search' => 1, 'show_popular' => 1, 'show_stats' => 1,
            'btn1_text' => '', 'btn1_link' => '', 'btn2_text' => '', 'btn2_link' => '',
        ],
        'sections' => [
            'trust'        => ['enabled' => 1, 'order' => 0, 'eyebrow' => '', 'title' => '', 'subtitle' => '',
                               'items' => [
                                   ['icon' => 'fa-solid fa-shield-halved', 'title' => 'Verified Businesses', 'text' => 'Every listing is carefully reviewed'],
                                   ['icon' => 'fa-solid fa-id-badge', 'title' => 'Licensed Professionals', 'text' => 'Qualified & credentialed experts'],
                                   ['icon' => 'fa-solid fa-star', 'title' => 'Genuine Reviews', 'text' => 'Real feedback from real customers'],
                                   ['icon' => 'fa-solid fa-users', 'title' => '{count}+ Businesses', 'text' => 'Trusted by customers across the country'],
                               ]],
            'categories'   => ['enabled' => 1, 'order' => 4, 'eyebrow' => 'Categories', 'title' => 'Explore by category', 'subtitle' => 'Browse the most popular business categories', 'limit' => 10],
            'featured'     => ['enabled' => 1, 'order' => 3, 'eyebrow' => 'Featured', 'title' => 'Top-rated businesses', 'subtitle' => 'Hand-picked premium members near you', 'limit' => 6],
            'how'          => ['enabled' => 1, 'order' => 2, 'eyebrow' => 'How it works', 'title' => 'Find the right pro in 3 easy steps', 'subtitle' => '',
                               'steps' => [
                                   ['icon' => 'fa-solid fa-magnifying-glass', 'title' => 'Search', 'text' => 'Search by service, category or city to find businesses near you.'],
                                   ['icon' => 'fa-solid fa-star-half-stroke', 'title' => 'Compare', 'text' => 'Check photos, services and genuine customer reviews side by side.'],
                                   ['icon' => 'fa-solid fa-handshake', 'title' => 'Connect', 'text' => 'Call, message or request free quotes directly from the business.'],
                               ]],
            'cities'       => ['enabled' => 1, 'order' => 5, 'eyebrow' => 'Locations', 'title' => 'Popular cities', 'subtitle' => 'Discover businesses in top cities', 'limit' => 5],
            'ad'           => ['enabled' => 1, 'order' => 6, 'eyebrow' => '', 'title' => '', 'subtitle' => ''],
            'events'       => ['enabled' => 1, 'order' => 8, 'eyebrow' => 'Events', 'title' => 'Upcoming events', 'subtitle' => 'Workshops, classes and meetups from local businesses', 'limit' => 3],
            'deals'        => ['enabled' => 1, 'order' => 9, 'eyebrow' => 'Deals', 'title' => 'Hot deals & coupons', 'subtitle' => 'Save money at your favourite local spots', 'limit' => 4],
            'testimonials' => ['enabled' => 1, 'order' => 10, 'eyebrow' => 'Reviews', 'title' => 'What customers are saying', 'subtitle' => 'Real experiences from real customers', 'limit' => 8],
            'providers'    => ['enabled' => 1, 'order' => 7, 'eyebrow' => 'For businesses', 'title' => 'Grow your business. Reach more customers.',
                               'subtitle' => 'Join a trusted network of verified businesses and connect with customers who are actively looking for your services.',
                               'bullets' => "Get verified & build trust\nIncrease your visibility\nHighlight your services\nReceive leads & live chats",
                               'btn_text' => 'List Your Business', 'btn_link' => 'plans.php', 'image' => 'https://picsum.photos/seed/business-owner/900/700'],
            'cta'          => ['enabled' => 1, 'order' => 13, 'eyebrow' => '', 'title' => 'Ready to take the next step?', 'subtitle' => 'Find a trusted business near you and get started today.',
                               'btn1_text' => 'Find a Business', 'btn1_link' => 'search.php', 'btn2_text' => 'List Your Business', 'btn2_link' => 'plans.php'],
            'recent'       => ['enabled' => 0, 'order' => 12, 'eyebrow' => 'New', 'title' => 'Recently added', 'subtitle' => 'The newest businesses to join our directory', 'limit' => 4],
            'blog'         => ['enabled' => 1, 'order' => 11, 'eyebrow' => 'Blog', 'title' => 'Latest articles & tips', 'subtitle' => 'Expert advice from our member businesses', 'limit' => 3],
        ],
    ];
}

function homepage_section_names()
{
    return ['trust' => 'Trust Bar (4 points)', 'providers' => 'For Businesses (join section)', 'categories' => 'Categories', 'featured' => 'Featured Listings', 'how' => 'How It Works', 'cities' => 'Popular Cities',
            'ad' => 'Banner Ad', 'events' => 'Upcoming Events', 'deals' => 'Deals & Coupons', 'testimonials' => 'Customer Reviews',
            'cta' => 'Call To Action', 'recent' => 'Recently Added', 'blog' => 'Blog Articles'];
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
            ['label' => 'Explore', 'url' => 'search.php'],
            ['label' => 'Events', 'url' => 'posts.php?type=event'],
            ['label' => 'Deals', 'url' => 'posts.php?type=coupon'],
            ['label' => 'Jobs', 'url' => 'posts.php?type=job'],
            ['label' => 'Blog', 'url' => 'posts.php?type=blog'],
            ['label' => 'Get Quotes', 'url' => 'quote.php'],
        ],
        'footer_explore' => [
            ['label' => 'All Listings', 'url' => 'search.php'],
            ['label' => 'Events', 'url' => 'posts.php?type=event'],
            ['label' => 'Deals & Coupons', 'url' => 'posts.php?type=coupon'],
            ['label' => 'Jobs', 'url' => 'posts.php?type=job'],
            ['label' => 'Discussions', 'url' => 'posts.php?type=discussion'],
        ],
        'footer_business' => [
            ['label' => 'Pricing', 'url' => 'plans.php'],
            ['label' => 'List Your Business', 'url' => 'plans.php'],
            ['label' => 'Member Login', 'url' => 'login.php'],
            ['label' => 'Get Quotes', 'url' => 'quote.php'],
            ['label' => 'Contact Us', 'url' => 'contact.php'],
        ],
    ];
}

function menu($key)
{
    $saved = setting_json('menus');
    return $saved[$key] ?? menu_defaults()[$key] ?? [];
}

/** Menu link: relative (page.php) ya full URL dono chalte hain */
function link_url($u)
{
    return preg_match('#^(https?:|mailto:|tel:|\#)#i', $u) ? $u : url($u);
}

function site_logo_html($class = 'logo')
{
    $logo = setting('site_logo');
    $inner = $logo
        ? '<img src="' . img_url($logo) . '" alt="' . e(setting('site_name')) . '" style="height:40px !important;width:auto !important;max-width:200px !important">'
        : '<span class="logo-mark"><i class="fa-solid fa-location-dot"></i></span> ' . e(setting('site_name'));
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
/** Wapas: [discountAmount, errorMessage|null, codeRow] */
function check_discount($code, $plan)
{
    $code = strtoupper(trim($code));
    if ($code === '') return [0, null, null];
    $d = db_one("SELECT * FROM discount_codes WHERE code = ?", [$code]);
    if (!$d || $d['status'] !== 'active') return [0, 'Discount code sahi nahi hai.', null];
    if ($d['expires_at'] && $d['expires_at'] < date('Y-m-d')) return [0, 'Yeh discount code expire ho chuka hai.', null];
    if ($d['max_uses'] > 0 && $d['used'] >= $d['max_uses']) return [0, 'Is code ki limit poori ho chuki hai.', null];
    if ($d['plan_id'] && $d['plan_id'] != $plan['id']) return [0, 'Yeh code is plan par apply nahi hota.', null];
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
