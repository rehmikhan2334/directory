<?php
// =====================================================
// Database migrations: purani database ko khud naye version par le aata hai.
// Har request par sirf ek chhoti query (db_version check) chalti hai.
// =====================================================

define('DB_VERSION', 4);

function column_exists($table, $column)
{
    global $conn;
    $t = mysqli_real_escape_string($conn, $table);
    $c = mysqli_real_escape_string($conn, $column);
    return mysqli_num_rows(mysqli_query($conn, "SHOW COLUMNS FROM `$t` LIKE '$c'")) > 0;
}

function run_sql_file($file)
{
    global $conn;
    $sql = @file_get_contents($file);
    if (!$sql) return;
    // Har statement alag chalao: koi ek fail ho (jaise demo data ka user maujood na ho) to baqi phir bhi chalein
    $parts = preg_split('/;\s*\n(?=\s*(?:INSERT|UPDATE|DELETE|CREATE|ALTER|SET|DROP|REPLACE|--|$))/i', $sql . "\n");
    foreach ($parts as $stmt) {
        $stmt = trim(preg_replace('/^\s*--.*$/m', '', $stmt));
        if ($stmt === '') continue;
        try {
            mysqli_query($conn, $stmt);
        } catch (mysqli_sql_exception $e) {
            // demo data skip; asal tables/settings pehle hi ban chuke hain
        }
    }
}

function run_migrations()
{
    global $conn;
    $row = mysqli_fetch_row(mysqli_query($conn, "SELECT svalue FROM settings WHERE skey = 'db_version'"));
    $version = $row ? (int)$row[0] : 1;
    if ($version >= DB_VERSION) return;

    if ($version < 2) migrate_v2();
    if ($version < 3) migrate_v3();
    if ($version < 4) migrate_v4();

    mysqli_query($conn, "INSERT INTO settings (skey, svalue) VALUES ('db_version', '" . DB_VERSION . "')
                         ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)");
}

function migrate_v2()
{
    global $conn;
    $q = fn($sql) => mysqli_query($conn, $sql);

    // --- Users: staff role, permissions, admin notes ---
    $q("ALTER TABLE users MODIFY role ENUM('admin','staff','member') NOT NULL DEFAULT 'member'");
    if (!column_exists('users', 'permissions')) $q("ALTER TABLE users ADD permissions TEXT NULL AFTER plan_id");
    if (!column_exists('users', 'notes')) $q("ALTER TABLE users ADD notes TEXT NULL AFTER permissions");
    if (!column_exists('member_profiles', 'cover')) $q("ALTER TABLE member_profiles ADD cover VARCHAR(255) DEFAULT '' AFTER logo");
    if (!column_exists('member_profiles', 'hours')) $q("ALTER TABLE member_profiles ADD hours TEXT AFTER cover");
    if (!column_exists('member_profiles', 'claimed')) $q("ALTER TABLE member_profiles ADD claimed TINYINT(1) NOT NULL DEFAULT 1");
    $q("ALTER TABLE posts MODIFY type ENUM('blog','event','job','coupon','discussion') NOT NULL DEFAULT 'blog'");
    if (!column_exists('users', 'avatar')) $q("ALTER TABLE users ADD avatar VARCHAR(255) DEFAULT '' AFTER notes");
    if (!column_exists('invoices', 'discount_code')) $q("ALTER TABLE invoices ADD discount_code VARCHAR(50) DEFAULT '' AFTER amount");
    if (!column_exists('invoices', 'discount')) $q("ALTER TABLE invoices ADD discount DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER discount_code");

    // --- New tables ---
    $q("CREATE TABLE IF NOT EXISTS pages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(200) NOT NULL,
        slug VARCHAR(220) NOT NULL UNIQUE,
        content MEDIUMTEXT,
        meta_title VARCHAR(255) DEFAULT '',
        meta_desc VARCHAR(300) DEFAULT '',
        show_in_footer TINYINT(1) NOT NULL DEFAULT 1,
        sort_order INT NOT NULL DEFAULT 0,
        status ENUM('published','draft') NOT NULL DEFAULT 'published',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $q("CREATE TABLE IF NOT EXISTS discount_codes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        code VARCHAR(50) NOT NULL UNIQUE,
        type ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
        value DECIMAL(10,2) NOT NULL DEFAULT 0,
        plan_id INT NULL,
        max_uses INT NOT NULL DEFAULT 0,
        used INT NOT NULL DEFAULT 0,
        expires_at DATE NULL,
        status ENUM('active','inactive') NOT NULL DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (plan_id) REFERENCES plans(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $q("CREATE TABLE IF NOT EXISTS ads (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(200) NOT NULL,
        image VARCHAR(255) DEFAULT '',
        link VARCHAR(255) DEFAULT '',
        position ENUM('home_top','home_middle','sidebar','profile_sidebar') NOT NULL DEFAULT 'sidebar',
        advertiser VARCHAR(150) DEFAULT '',
        start_date DATE NULL,
        end_date DATE NULL,
        impressions INT NOT NULL DEFAULT 0,
        clicks INT NOT NULL DEFAULT 0,
        status ENUM('active','paused') NOT NULL DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $q("CREATE TABLE IF NOT EXISTS claims (
        id INT AUTO_INCREMENT PRIMARY KEY,
        member_id INT NOT NULL,
        name VARCHAR(150) NOT NULL,
        email VARCHAR(190) NOT NULL,
        phone VARCHAR(50) DEFAULT '',
        role VARCHAR(100) DEFAULT '',
        message TEXT,
        status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (member_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $q("CREATE TABLE IF NOT EXISTS messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(150) NOT NULL,
        email VARCHAR(190) NOT NULL,
        subject VARCHAR(255) DEFAULT '',
        message TEXT,
        is_read TINYINT(1) NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $q("CREATE TABLE IF NOT EXISTS email_templates (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tkey VARCHAR(60) NOT NULL UNIQUE,
        name VARCHAR(150) NOT NULL,
        subject VARCHAR(255) NOT NULL,
        body TEXT,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $q("CREATE TABLE IF NOT EXISTS email_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        to_email VARCHAR(190) NOT NULL,
        subject VARCHAR(255) NOT NULL,
        body TEXT,
        template VARCHAR(60) DEFAULT '',
        status ENUM('sent','failed','logged') NOT NULL DEFAULT 'logged',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $q("CREATE TABLE IF NOT EXISTS activity_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NULL,
        user_name VARCHAR(150) DEFAULT '',
        action VARCHAR(100) NOT NULL,
        details VARCHAR(500) DEFAULT '',
        ip VARCHAR(45) DEFAULT '',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // --- Demo data (sirf tab jab pages table khali ho) ---
    $hasPages = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM pages"))[0];
    if (!$hasPages) run_sql_file(__DIR__ . '/../database/demo_v2.sql');
}

function migrate_v3()
{
    global $conn;
    $q = fn($sql) => mysqli_query($conn, $sql);

    // Map coordinates + verified badge
    if (!column_exists('member_profiles', 'lat')) $q("ALTER TABLE member_profiles ADD lat DECIMAL(10,7) NULL, ADD lng DECIMAL(10,7) NULL");
    if (!column_exists('member_profiles', 'verified')) $q("ALTER TABLE member_profiles ADD verified TINYINT(1) NOT NULL DEFAULT 0");
    if (!column_exists('member_profiles', 'booking_url')) $q("ALTER TABLE member_profiles ADD booking_url VARCHAR(255) DEFAULT ''");
    if (!column_exists('cities', 'lat')) $q("ALTER TABLE cities ADD lat DECIMAL(10,7) NULL, ADD lng DECIMAL(10,7) NULL");

    // Live chat (visitor <-> business)
    $q("CREATE TABLE IF NOT EXISTS conversations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        member_id INT NOT NULL,
        visitor_name VARCHAR(150) NOT NULL,
        visitor_email VARCHAR(190) NOT NULL,
        visitor_token VARCHAR(64) NOT NULL,
        member_unread INT NOT NULL DEFAULT 0,
        visitor_unread INT NOT NULL DEFAULT 0,
        last_message_at DATETIME NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (visitor_token),
        FOREIGN KEY (member_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $q("CREATE TABLE IF NOT EXISTS chat_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        conversation_id INT NOT NULL,
        sender ENUM('visitor','member') NOT NULL,
        body TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $hasChats = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM conversations"))[0];
    if (!$hasChats) run_sql_file(__DIR__ . '/../database/demo_v3.sql');
}

function migrate_v4()
{
    global $conn;
    $q = fn($sql) => mysqli_query($conn, $sql);
    // Naya theme (teal + orange). Sirf tab badlo jab purana default color laga ho.
    $q("UPDATE settings SET svalue = '#0e5c63' WHERE skey = 'primary_color' AND LOWER(svalue) IN ('#4f46e5', '')");
    $q("INSERT IGNORE INTO settings (skey, svalue) VALUES ('accent_color', '#f97316'), ('dark_color', '#1f2d41')");
    // Category photos (homepage "Browse by category")
    if (!column_exists('categories', 'image')) $q("ALTER TABLE categories ADD image VARCHAR(255) DEFAULT ''");
    $q("UPDATE categories SET image = CONCAT('https://picsum.photos/seed/cat-', slug, '/600/700') WHERE image = '' OR image IS NULL");
}
