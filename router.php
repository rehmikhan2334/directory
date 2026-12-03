<?php
// PHP built-in server router (php -S 0.0.0.0:8080 router.php) — same rules as .htaccess
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
if (preg_match('#\.(sql|md|sh|log)$#i', $uri) || str_starts_with($uri, '/includes/') || str_starts_with($uri, '/database/')) { http_response_code(403); exit('Forbidden'); }
if ($uri !== '/' && is_file(__DIR__ . $uri)) {
    // Static files: send with browser caching + gzip (php -S sends none by default, so every page re-downloaded them)
    $types = ['css' => 'text/css', 'js' => 'application/javascript', 'svg' => 'image/svg+xml', 'json' => 'application/json', 'png' => 'image/png',
              'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp', 'gif' => 'image/gif', 'ico' => 'image/x-icon', 'woff2' => 'font/woff2', 'woff' => 'font/woff'];
    $ext = strtolower(pathinfo($uri, PATHINFO_EXTENSION));
    if (!isset($types[$ext])) return false; // .php and anything else: let the server handle it
    $file = __DIR__ . $uri;
    $etag = '"' . dechex(filemtime($file)) . '-' . dechex(filesize($file)) . '"';
    header('Content-Type: ' . $types[$ext] . (in_array($ext, ['css', 'js', 'svg', 'json'], true) ? '; charset=utf-8' : ''));
    header('ETag: ' . $etag);
    // Versioned assets (?v=...) can be cached for a year; others for a day
    header('Cache-Control: public, max-age=' . (isset($_GET['v']) ? 31536000 . ', immutable' : 86400));
    if (trim($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) { http_response_code(304); return true; }
    if (in_array($ext, ['css', 'js', 'svg', 'json'], true) && str_contains($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') && function_exists('gzencode')) {
        header('Content-Encoding: gzip'); header('Vary: Accept-Encoding');
        echo gzencode(file_get_contents($file), 6);
    } else {
        header('Content-Length: ' . filesize($file));
        readfile($file);
    }
    return true;
}
$routes = [
    '#^/robots\.txt$#' => ['robots.php', null],
    '#^/provider/([A-Za-z0-9-]+)/?$#' => ['profile.php', 'slug'],
    '#^/blog/?$#' => ['blog.php', null],
    '#^/blog/([A-Za-z0-9-]+)/?$#' => ['post.php', 'slug'],
    '#^/page/([A-Za-z0-9-]+)/?$#' => ['page.php', 'slug'],
    '#^/treatment/([a-z0-9-]+)/?$#' => ['search.php', 'treatment'],
    '#^/find-a-provider/([a-z0-9-]+)/?$#' => ['search.php', 'treatment'],
    '#^/treatments/?$#' => ['treatments.php', null],
    '#^/treatments/([a-z0-9-]+)/?$#' => ['treatment.php', 'slug'],
    '#^/about/?$#' => ['about.php', null],
    '#^/faq/?$#' => ['faq.php', null],
    '#^/how-it-works/?$#' => ['how-it-works.php', null],
    '#^/contact/?$#' => ['contact.php', null],
    '#^/resources/?$#' => ['resources.php', null],
    '#^/glossary/?$#' => ['glossary.php', null],
    '#^/providers/([a-z0-9-]+)/?$#' => ['search.php', 'state_slug'],
    '#^/find-a-provider/?$#' => ['search.php', null],
    '#^/locations/?$#' => ['locations.php', null],
    '#^/provider-types/?$#' => ['categories.php', null],
    '#^/list-your-practice/?$#' => ['join.php', null],
];
foreach ($routes as $re => [$file, $param]) {
    if (preg_match($re, $uri, $m)) {
        if ($param) $_GET[$param] = $m[1];
        $_SERVER['SCRIPT_NAME'] = '/' . $file;
        chdir(__DIR__);
        require __DIR__ . '/' . $file;
        return true;
    }
}
if ($uri === '/' || is_dir(__DIR__ . $uri)) { $idx = rtrim(__DIR__ . $uri, '/') . '/index.php'; if (is_file($idx)) { chdir(dirname($idx)); require $idx; return true; } }
http_response_code(404);
chdir(__DIR__);
$_GET['slug'] = '__404__';
require __DIR__ . '/page.php';
