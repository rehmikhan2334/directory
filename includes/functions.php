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
function setting($key, $default = '')
{
    static $cache = null;
    if ($cache === null) {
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
    return ['blog' => 'Articles', 'event' => 'Events', 'job' => 'Jobs', 'coupon' => 'Coupons'];
}

function valid_email($email)
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}
