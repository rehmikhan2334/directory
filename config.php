<?php
// =====================================================
// Brilliant Directory - Configuration
// Apne server ke hisaab se yeh values change karein
// =====================================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'brilliant_directory');

// Agar site sub-folder mein hai to: define('BASE_URL', '/brilliant-directory');
// Root domain par ho to khali chhor dein: define('BASE_URL', '');
define('BASE_URL', '');

define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('UPLOAD_URL', BASE_URL . '/uploads/');
define('MAX_UPLOAD_MB', 2);

// Development mein true, live server par false rakhein
define('DEBUG', true);
