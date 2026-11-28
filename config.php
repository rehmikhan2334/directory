<?php
// =====================================================
// Brilliant Directory - Configuration
// Apne server ke hisaab se yeh values change karein
// =====================================================

// (getenv wali values sirf Codespaces / Docker ke liye hain; normal hosting par seedha neeche wali values badlein)
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
define('DB_NAME', getenv('DB_NAME') ?: 'brilliant_directory');

// Agar site sub-folder mein hai to: define('BASE_URL', '/brilliant-directory');
// Root domain par ho to khali chhor dein: define('BASE_URL', '');
define('BASE_URL', '');

define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('UPLOAD_URL', BASE_URL . '/uploads/');
define('MAX_UPLOAD_MB', 2);

// Development mein true, live server par false rakhein
define('DEBUG', true);
