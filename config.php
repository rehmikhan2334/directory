<?php
// =====================================================
// Brilliant Directory - Configuration
// Update these values for your server
// =====================================================

// (getenv values are only for Codespaces / Docker; on normal hosting edit the fallback values below)
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
define('DB_NAME', getenv('DB_NAME') ?: 'brilliant_directory');

// If the site is in a sub-folder: define('BASE_URL', '/brilliant-directory');
// On a root domain leave it empty: define('BASE_URL', '');
define('BASE_URL', '');

define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('UPLOAD_URL', BASE_URL . '/uploads/');
define('MAX_UPLOAD_MB', 2);

// true for development, false on a live server
define('DEBUG', true);
