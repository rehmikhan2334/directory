<?php
// Har page ke top par yeh file include hoti hai
require_once __DIR__ . '/../config.php';

if (DEBUG) {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
}

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure'   => !empty($_SERVER['HTTPS']),
    ]);
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/stripe.php';
if (PHP_SAPI !== 'cli') { try { expire_plans(); } catch (Throwable $e) { } }
require_once __DIR__ . '/illustrations.php';
