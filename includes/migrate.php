<?php
// =====================================================
// Database migrations: automatically upgrades an older database to the current version.
// Each request runs only one small query (the db_version check).
// =====================================================

define('DB_VERSION', 18);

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
    // Run each statement separately so one failure (e.g. a missing demo user) does not stop the rest
    $parts = preg_split('/;\s*\n(?=\s*(?:INSERT|UPDATE|DELETE|CREATE|ALTER|SET|DROP|REPLACE|--|$))/i', $sql . "\n");
    foreach ($parts as $stmt) {
        $stmt = trim(preg_replace('/^\s*--.*$/m', '', $stmt));
        if ($stmt === '') continue;
        try {
            mysqli_query($conn, $stmt);
        } catch (mysqli_sql_exception $e) {
            // skip demo data; the real tables/settings already exist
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
    if ($version < 5) migrate_v5();
    if ($version < 6) migrate_v6();
    if ($version < 7) migrate_v7();
    if ($version < 8) migrate_v8();
    if ($version < 9) migrate_v9();
    if ($version < 10) migrate_v10();
    if ($version < 11) migrate_v11();
    if ($version < 12) migrate_v12();
    if ($version < 13) migrate_v13();
    if ($version < 14) migrate_v14();
    if ($version < 15) migrate_v15();
    if ($version < 16) migrate_v16();
    if ($version < 17) migrate_v17();
    if ($version < 18) migrate_v18();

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

    // --- Demo data (only when the pages table is empty) ---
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
    // New theme (teal + orange). Only change colours still set to the old defaults.
    $q("UPDATE settings SET svalue = '#0e5c63' WHERE skey = 'primary_color' AND LOWER(svalue) IN ('#4f46e5', '')");
    $q("INSERT IGNORE INTO settings (skey, svalue) VALUES ('accent_color', '#f97316'), ('dark_color', '#1f2d41')");
    // Category photos (homepage "Browse by category")
    if (!column_exists('categories', 'image')) $q("ALTER TABLE categories ADD image VARCHAR(255) DEFAULT ''");
    $q("UPDATE categories SET image = CONCAT('https://picsum.photos/seed/cat-', slug, '/600/700') WHERE image = '' OR image IS NULL");
}

function migrate_v5()
{
    global $conn;
    $q = fn($sql) => mysqli_query($conn, $sql);
    $add = function ($table, $col, $def) use ($q) { if (!column_exists($table, $col)) $q("ALTER TABLE `$table` ADD `$col` $def"); };

    // Users: patient accounts, email verification, password reset, Stripe subscription
    $q("ALTER TABLE users MODIFY role ENUM('admin','staff','member','user') NOT NULL DEFAULT 'member'");
    $add('users', 'email_verified_at', 'DATETIME NULL');
    $add('users', 'verify_token', "VARCHAR(64) DEFAULT ''");
    $add('users', 'reset_token', "VARCHAR(64) DEFAULT ''");
    $add('users', 'reset_expires', 'DATETIME NULL');
    $add('users', 'is_demo', 'TINYINT(1) NOT NULL DEFAULT 0');
    $add('users', 'billing_cycle', "ENUM('monthly','yearly') NOT NULL DEFAULT 'monthly'");
    $add('users', 'plan_expires_at', 'DATETIME NULL');
    $add('users', 'subscription_status', "VARCHAR(30) DEFAULT ''");
    $add('users', 'stripe_customer_id', "VARCHAR(80) DEFAULT ''");
    $add('users', 'stripe_subscription_id', "VARCHAR(80) DEFAULT ''");
    $add('users', 'cancel_at_period_end', 'TINYINT(1) NOT NULL DEFAULT 0');
    $q("UPDATE users SET email_verified_at = created_at WHERE email_verified_at IS NULL");

    // Plans: annual price
    $add('plans', 'price_yearly', 'DECIMAL(10,2) NOT NULL DEFAULT 0');
    $add('plans', 'features_text', 'TEXT');

    // Provider listing fields
    $add('member_profiles', 'zip', "VARCHAR(20) DEFAULT ''");
    $add('member_profiles', 'public_email', "VARCHAR(190) DEFAULT ''");
    $add('member_profiles', 'services', 'TEXT');
    $add('member_profiles', 'credentials', 'TEXT');

    // Invoices: Stripe references
    $add('invoices', 'stripe_ref', "VARCHAR(120) DEFAULT ''");
    $add('invoices', 'billing_cycle', "VARCHAR(10) DEFAULT 'monthly'");

    // Reviews / leads linked to user accounts
    $add('reviews', 'user_id', 'INT NULL');
    $add('leads', 'user_id', 'INT NULL');

    // Blog posts: slug + comments
    $add('posts', 'slug', "VARCHAR(220) DEFAULT ''");
    $add('posts', 'views', 'INT NOT NULL DEFAULT 0');
    $res = mysqli_query($conn, "SELECT id, title FROM posts WHERE slug = '' OR slug IS NULL");
    while ($r = mysqli_fetch_assoc($res)) {
        $sl = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($r['title'])), '-') . '-' . $r['id'];
        mysqli_query($conn, "UPDATE posts SET slug = '" . mysqli_real_escape_string($conn, $sl) . "' WHERE id = " . (int)$r['id']);
    }

    $q("CREATE TABLE IF NOT EXISTS treatments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(120) NOT NULL,
        slug VARCHAR(140) NOT NULL UNIQUE,
        sort_order INT NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $q("CREATE TABLE IF NOT EXISTS member_treatments (
        user_id INT NOT NULL,
        treatment_id INT NOT NULL,
        PRIMARY KEY (user_id, treatment_id),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (treatment_id) REFERENCES treatments(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $q("CREATE TABLE IF NOT EXISTS favorites (
        user_id INT NOT NULL,
        member_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (user_id, member_id),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (member_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $q("CREATE TABLE IF NOT EXISTS post_comments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        post_id INT NOT NULL,
        user_id INT NULL,
        name VARCHAR(150) NOT NULL,
        email VARCHAR(190) NOT NULL,
        comment TEXT NOT NULL,
        status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $q("CREATE TABLE IF NOT EXISTS stripe_events (
        id VARCHAR(80) PRIMARY KEY,
        type VARCHAR(80) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Default treatments (editable in admin)
    $hasT = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM treatments"))[0];
    if (!$hasT) {
        $q("INSERT INTO treatments (name, slug, sort_order) VALUES
            ('Depression','depression',1),('Treatment-Resistant Depression','treatment-resistant-depression',2),('Anxiety','anxiety',3),
            ('PTSD','ptsd',4),('Chronic Pain','chronic-pain',5),('OCD','ocd',6),('Bipolar Depression','bipolar-depression',7),
            ('Postpartum Depression','postpartum-depression',8),('Substance Use Support','substance-use-support',9),('End-of-Life Distress','end-of-life-distress',10)");
    }
    $q("INSERT IGNORE INTO settings (skey, svalue) VALUES
        ('require_email_verification','0'), ('allow_user_accounts','1'), ('stripe_publishable_key',''), ('stripe_secret_key',''),
        ('stripe_webhook_secret',''), ('stripe_currency','usd'), ('pretty_urls','0'),
        ('medical_disclaimer','The information on this website is for educational purposes only and is not medical advice. Always consult a qualified healthcare provider about your situation. If you are in crisis, call or text 988 (US) or your local emergency number.')");

    // Location + availability fields, US states
    $add('member_profiles', 'state_code', "VARCHAR(2) DEFAULT ''");
    $add('member_profiles', 'accepts_insurance', 'TINYINT(1) NOT NULL DEFAULT 0');
    $add('member_profiles', 'telehealth', 'TINYINT(1) NOT NULL DEFAULT 0');
    $add('member_profiles', 'accepting_new', 'TINYINT(1) NOT NULL DEFAULT 1');
    $add('cities', 'state_code', "VARCHAR(2) DEFAULT ''");
    $add('reviews', 'is_demo', 'TINYINT(1) NOT NULL DEFAULT 0');
    $q("CREATE TABLE IF NOT EXISTS states (
        code VARCHAR(2) PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        slug VARCHAR(120) NOT NULL UNIQUE,
        lat DECIMAL(10,7) NULL, lng DECIMAL(10,7) NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    run_sql_file(__DIR__ . '/../database/states.sql');

    // Healthcare demo: only replace the old general demo database (never real data)
    $oldDemo = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM users WHERE email = 'member@example.com'"))[0]
        && !mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM settings WHERE skey = 'niche'"))[0];
    if ($oldDemo) run_sql_file(__DIR__ . '/../database/demo_healthcare.sql');
    $q("INSERT IGNORE INTO settings (skey, svalue) VALUES ('niche', 'healthcare')");
}


/** v6: healthcare pages (About, How It Works, FAQ, Resources, Privacy, Terms, Medical Disclaimer) + starter blog guides */
function migrate_v6()
{
    global $conn;
    require_once __DIR__ . '/functions.php'; // setting(), unique_slug()
    $pages = require __DIR__ . '/default_pages.php';
    $site = setting('site_name', 'Our directory');
    $email = setting('contact_email', 'hello@example.com');
    foreach ($pages as $slug => [$title, $footer, $order, $html]) {
        $html = str_replace(['{site}', '{email}'], [$site, $email], $html);
        // relative links -> site base
        $html = preg_replace('/href="(?!https?:|mailto:|#|\/)([^"]+)"/', 'href="' . BASE_URL . '/$1"', $html);
        $ex = db_one("SELECT * FROM pages WHERE slug = ?", [$slug]);
        if (!$ex) {
            db_exec("INSERT INTO pages (title, slug, content, show_in_footer, sort_order, status) VALUES (?, ?, ?, ?, ?, 'published')", [$title, $slug, $html, $footer, $order]);
        } elseif (strtotime($ex['updated_at']) - strtotime($ex['created_at']) < 5) {
            // Never edited by admin: replace with the healthcare version
            db_exec("UPDATE pages SET title = ?, content = ?, sort_order = ? WHERE id = ?", [$title, $html, $order, (int)$ex['id']]);
        }
    }
    db_exec("UPDATE pages SET show_in_footer = 0 WHERE slug IN ('privacy-policy', 'terms-of-service', 'medical-disclaimer')");

    // Starter guides (general information, editable in Admin > Blog)
    $admin = (int)db_val("SELECT id FROM users WHERE role = 'admin' ORDER BY id LIMIT 1");
    if ($admin && !db_val("SELECT COUNT(*) FROM posts WHERE type = 'blog'")) {
        $guides = [
            ['How to choose a ketamine care provider', 'https://picsum.photos/seed/guide-choose/1200/700',
             "<p>Choosing a provider is a personal decision. These questions can help you compare options and prepare for a first conversation.</p>\n<h2>1. Check who supervises treatment</h2>\n<p>Ask which licensed clinician oversees care, what their training is, and who is present during sessions. You can look up a clinician's licence with your state medical or nursing board.</p>\n<h2>2. Understand the screening process</h2>\n<p>A careful provider will review your medical and mental-health history before recommending any treatment, and will explain why a treatment may or may not be appropriate for you.</p>\n<h2>3. Ask about monitoring and safety</h2>\n<p>Ask how you will be monitored during and after a session and what the plan is if something unexpected happens.</p>\n<h2>4. Talk about costs early</h2>\n<p>Ask for a written estimate, what is included, and whether any part may be covered by insurance.</p>\n<h2>5. Coordination with your care team</h2>\n<p>Many people find it helpful when a provider communicates with their existing doctor or therapist.</p>\n<p>Use our <a href=\"" . BASE_URL . "/search.php\">provider search</a> to compare services, credentials and availability side by side.</p>"],
            ['Questions to ask before your first consultation', 'https://picsum.photos/seed/guide-questions/1200/700',
             "<p>A first consultation is a chance for you to ask questions, not only to answer them. Bring a list so you don't forget anything.</p>\n<ul>\n<li>What experience do you have treating people with my condition?</li>\n<li>What alternatives should I consider?</li>\n<li>What does a typical treatment plan look like, and how will we know if it is helping?</li>\n<li>What side effects should I watch for?</li>\n<li>Do I need someone to drive me home after a session?</li>\n<li>How do I reach the team between appointments?</li>\n<li>What will it cost in total?</li>\n</ul>\n<p>Write down the answers and take time to decide. A good provider will not pressure you.</p>"],
            ['Telehealth or in-person: what to know', 'https://picsum.photos/seed/guide-telehealth/1200/700',
             "<p>Some providers offer consultations by video, while some treatments must be given in a clinic. Here is how to think about the difference.</p>\n<h2>Telehealth</h2>\n<p>Video visits can make follow-ups and therapy sessions easier to fit into your week. Rules about what can be prescribed or provided remotely vary by state and change over time, so ask the provider what applies to you.</p>\n<h2>In-person care</h2>\n<p>In-person visits allow for physical examination and on-site monitoring. Ask how long you will need to stay after a session.</p>\n<p>In our directory you can filter for providers that offer telehealth consultations.</p>"],
        ];
        foreach ($guides as [$t, $img, $html]) {
            $pid = db_exec("INSERT INTO posts (user_id, type, title, content, image, status) VALUES (?, 'blog', ?, ?, ?, 'published')", [$admin, $t, $html, $img]);
            db_exec("UPDATE posts SET slug = ? WHERE id = ?", [unique_slug('posts', $t, $pid), $pid]);
        }
    }
}

/** v7: notifications, saved searches, reports, verification requests, daily stats, newsletter, glossary, treatment info */
function migrate_v7()
{
    global $conn;
    require_once __DIR__ . '/functions.php';
    $q = function ($sql) use ($conn) { try { mysqli_query($conn, $sql); } catch (mysqli_sql_exception $e) { } };
    $add = function ($t, $c, $def) use ($q) { if (!column_exists($t, $c)) $q("ALTER TABLE `$t` ADD `$c` $def"); };

    $q("CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, icon VARCHAR(60) DEFAULT 'fa-regular fa-bell',
        title VARCHAR(200) NOT NULL, body VARCHAR(500) DEFAULT '', link VARCHAR(255) DEFAULT '', read_at DATETIME NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX (user_id, read_at),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $q("CREATE TABLE IF NOT EXISTS saved_searches (
        id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, label VARCHAR(200) NOT NULL, query VARCHAR(1000) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $q("CREATE TABLE IF NOT EXISTS recently_viewed (
        user_id INT NOT NULL, member_id INT NOT NULL, viewed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (user_id, member_id), FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (member_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $q("CREATE TABLE IF NOT EXISTS listing_reports (
        id INT AUTO_INCREMENT PRIMARY KEY, member_id INT NOT NULL, user_id INT NULL, reason VARCHAR(60) NOT NULL, details TEXT,
        email VARCHAR(190) DEFAULT '', status ENUM('open','resolved','dismissed') NOT NULL DEFAULT 'open', admin_note VARCHAR(500) DEFAULT '',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (member_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $q("CREATE TABLE IF NOT EXISTS verification_requests (
        id INT AUTO_INCREMENT PRIMARY KEY, member_id INT NOT NULL, licence_type VARCHAR(120) NOT NULL, licence_number VARCHAR(120) NOT NULL,
        licence_state VARCHAR(2) DEFAULT '', clinician_name VARCHAR(190) NOT NULL, lookup_url VARCHAR(255) DEFAULT '', notes TEXT,
        status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending', admin_note VARCHAR(500) DEFAULT '', reviewed_at DATETIME NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (member_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $q("CREATE TABLE IF NOT EXISTS profile_stats (
        member_id INT NOT NULL, day DATE NOT NULL, views INT NOT NULL DEFAULT 0, enquiries INT NOT NULL DEFAULT 0, clicks INT NOT NULL DEFAULT 0,
        PRIMARY KEY (member_id, day), FOREIGN KEY (member_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $q("CREATE TABLE IF NOT EXISTS subscribers (
        id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(190) NOT NULL UNIQUE, token VARCHAR(64) NOT NULL, status ENUM('active','unsubscribed') NOT NULL DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $q("CREATE TABLE IF NOT EXISTS glossary (
        id INT AUTO_INCREMENT PRIMARY KEY, term VARCHAR(150) NOT NULL, slug VARCHAR(170) NOT NULL UNIQUE, definition TEXT NOT NULL, source_url VARCHAR(255) DEFAULT '') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $add('users', 'notify_email', 'TINYINT(1) NOT NULL DEFAULT 1');
    $add('users', 'bio', "VARCHAR(500) DEFAULT ''");
    $add('treatments', 'icon', "VARCHAR(60) DEFAULT 'fa-solid fa-notes-medical'");
    $add('treatments', 'summary', "VARCHAR(400) DEFAULT ''");
    $add('treatments', 'content', 'TEXT');
    $add('posts', 'category', "VARCHAR(60) DEFAULT ''");

    // Backfill stats from existing totals so charts are not empty
    $q("INSERT IGNORE INTO profile_stats (member_id, day, views) SELECT user_id, CURDATE(), views FROM member_profiles WHERE views > 0");

    $info = require __DIR__ . '/default_treatments.php';
    foreach ($info as $slug => [$icon, $summary, $content]) {
        db_exec("UPDATE treatments SET icon = ?, summary = ?, content = ? WHERE slug = ? AND (content IS NULL OR content = '')", [$icon, $summary, $content, $slug]);
    }
    if (!db_val("SELECT COUNT(*) FROM glossary")) {
        foreach (require __DIR__ . '/default_glossary.php' as [$t, $d, $src]) db_exec("INSERT INTO glossary (term, slug, definition, source_url) VALUES (?, ?, ?, ?)", [$t, slugify($t), $d, $src]);
    }
    db_exec("UPDATE posts SET category = 'Guides' WHERE type = 'blog' AND category = ''");
    db_exec("UPDATE users SET bio = 'Articles are written by our editorial team for general information and reviewed for clarity. They are not medical advice.' WHERE role = 'admin' AND bio = ''");
}

/** v8: more starter guides (general information, original text) */
function migrate_v8()
{
    require_once __DIR__ . '/functions.php';
    $admin = (int)db_val("SELECT id FROM users WHERE role = 'admin' ORDER BY id LIMIT 1");
    if (!$admin) return;
    $B = BASE_URL;
    $guides = [
        ['Therapy and ketamine care: why integration matters', 'Therapy', 'https://picsum.photos/seed/guide-integration/1200/700',
         "<p>Many providers who offer ketamine-based care also recommend talk therapy before, during or after treatment. Here is what that support usually looks like and why people find it helpful.</p>\n<h2>What \"integration\" means</h2>\n<p>Integration sessions are conversations with a therapist or counsellor that help you reflect on your experiences, notice changes in thinking or mood, and turn insights into everyday habits. They are a form of talk therapy, not a separate medical treatment.</p>\n<h2>Before treatment</h2>\n<ul><li>Talk through your goals and what you hope will change.</li><li>Agree on how you'll check in on mood and safety.</li><li>Plan practical support, such as a ride home and a calm space afterwards.</li></ul>\n<h2>After treatment</h2>\n<ul><li>Use sessions to make sense of the experience at your own pace.</li><li>Keep a short journal of mood, sleep and energy between visits.</li><li>Tell your care team promptly about anything that worries you.</li></ul>\n<h2>Questions to ask</h2>\n<ul><li>Do you offer integration sessions, or work with therapists who do?</li><li>How do you coordinate with my existing therapist or doctor?</li><li>What happens if I feel worse after a session?</li></ul>\n<p>You can filter our <a href=\"$B/search.php\">directory</a> for therapists as well as clinics.</p>"],
        ['What to know about ketamine retreats', 'Retreats', 'https://picsum.photos/seed/guide-retreats/1200/700',
         "<p>Some organisations offer multi-day retreats that combine wellness activities with ketamine-based sessions. Because retreats vary widely, it pays to ask careful questions before booking.</p>\n<h2>Medical oversight</h2>\n<p>Ask who prescribes and supervises any medicine, what their licence is, whether a clinician is on site during sessions, and how emergencies are handled. Ketamine should only be given with appropriate screening and monitoring.</p>\n<h2>Screening</h2>\n<p>A responsible retreat will review your medical and mental-health history first and will explain if it is not a good fit for you.</p>\n<h2>Location and legality</h2>\n<p>Rules for prescribing and administering medicines differ between states and countries. Ask how the retreat complies with local law.</p>\n<h2>Aftercare</h2>\n<p>Find out what support continues once you return home, and whether the retreat coordinates with your own clinicians.</p>\n<h2>Costs</h2>\n<p>Request a written breakdown of what is included, cancellation terms and any extra fees. Retreats are rarely covered by insurance.</p>"],
        ['Preparing for your first ketamine appointment: a practical checklist', 'Guides', 'https://picsum.photos/seed/guide-checklist/1200/700',
         "<p>Feeling prepared can make a first appointment less stressful. Use this checklist alongside the specific instructions your provider gives you — theirs always come first.</p>\n<h2>A week before</h2>\n<ul><li>Confirm the time, address and how long you should expect to stay.</li><li>Ask whether you need to stop eating or drinking for a period beforehand.</li><li>Share a full list of your medicines and supplements with the clinic.</li><li>Check costs and what your insurance may cover.</li></ul>\n<h2>The day of</h2>\n<ul><li>Arrange a trusted person to drive you home; many clinics require this.</li><li>Wear comfortable clothes and bring anything that helps you relax, such as headphones.</li><li>Leave time afterwards to rest rather than going back to work.</li></ul>\n<h2>Afterwards</h2>\n<ul><li>Follow the clinic's guidance about driving and alcohol.</li><li>Note how you feel over the next few days and share it at your follow-up.</li><li>Contact the clinic, or emergency services if needed, if anything feels wrong.</li></ul>\n<p>Have more questions? Read our <a href=\"$B/faq.php\">FAQ</a> or browse <a href=\"$B/treatments.php\">condition information</a>.</p>"],
    ];
    foreach ($guides as [$t, $cat, $img, $html]) {
        if (db_val("SELECT COUNT(*) FROM posts WHERE title = ?", [$t])) continue;
        $pid = db_exec("INSERT INTO posts (user_id, type, title, content, image, status, category) VALUES (?, 'blog', ?, ?, ?, 'published', ?)", [$admin, $t, $html, $img, $cat]);
        db_exec("UPDATE posts SET slug = ? WHERE id = ?", [unique_slug('posts', $t, $pid), $pid]);
    }
}

/** v9: city photos, rich ad cards (description + button text) */
function migrate_v9()
{
    global $conn;
    $q = function ($sql) use ($conn) { try { mysqli_query($conn, $sql); } catch (mysqli_sql_exception $e) { } };
    if (!column_exists('cities', 'image')) $q("ALTER TABLE cities ADD image VARCHAR(255) DEFAULT ''");
    if (!column_exists('ads', 'description')) $q("ALTER TABLE ads ADD description VARCHAR(400) DEFAULT ''");
    if (!column_exists('ads', 'btn_text')) $q("ALTER TABLE ads ADD btn_text VARCHAR(60) DEFAULT ''");
    $q("UPDATE ads SET description = 'Reach people actively searching for ketamine and mental-health care in your area. Start free, upgrade any time.', btn_text = 'List your practice',
        image = 'https://picsum.photos/seed/ad-clinic-room/1000/700' WHERE position = 'home_middle' AND description = '' AND advertiser LIKE '%demo%'");
    $q("UPDATE ads SET description = 'Find a therapist who offers integration sessions before and after treatment.', btn_text = 'Learn more' WHERE position = 'sidebar' AND description = '' AND advertiser LIKE '%demo%'");
}

/** v10: real (free, Pexels) photos for categories, guides and the ad instead of random placeholders */
function migrate_v10()
{
    require_once __DIR__ . '/functions.php';
    $cat = ['clinic' => 4266947, 'therap' => 5336963, 'coach' => 4101137, 'retreat' => 4558326, 'doula' => 6129447];
    foreach (db_all("SELECT id, name, image FROM categories") as $c) {
        if ($c['image'] !== '' && strpos($c['image'], 'picsum') === false) continue;
        foreach ($cat as $k => $id) if (stripos($c['name'], $k) !== false) { db_exec("UPDATE categories SET image = ? WHERE id = ?", [stock_img($id, 800), (int)$c['id']]); break; }
    }
    $posts = ['choose' => 7579831, 'questions' => 5215023, 'telehealth' => 4266934, 'integration' => 7176175, 'retreat' => 4558326, 'checklist' => 3845126];
    foreach (db_all("SELECT id, title, image FROM posts WHERE type = 'blog'") as $p) {
        if ($p['image'] !== '' && strpos($p['image'], 'picsum') === false) continue;
        foreach ($posts as $k => $id) if (stripos($p['title'], $k) !== false) { db_exec("UPDATE posts SET image = ? WHERE id = ?", [stock_img($id, 900), (int)$p['id']]); break; }
    }
    db_exec("UPDATE ads SET image = ? WHERE image LIKE '%picsum%' AND position = 'home_middle'", [stock_img(4266944, 1000)]);
    db_exec("UPDATE ads SET image = ? WHERE image LIKE '%picsum%' AND position = 'sidebar'", [stock_img(7176175, 600)]);
    if (!setting('page_hero_image')) save_setting('page_hero_image', stock_img(4266947, 1920));
    db_exec("DELETE FROM settings WHERE skey IN ('homepage', 'menus')"); // new default homepage layout + navigation
}

/** v11: rename the demo brand to Ketamine Advisor (only if the old demo name is still set) */
function migrate_v11()
{
    global $conn;
    $set = function ($k, $old, $new) use ($conn) {
        $st = mysqli_prepare($conn, "UPDATE settings SET svalue = ? WHERE skey = ? AND svalue = ?");
        mysqli_stmt_bind_param($st, 'sss', $new, $k, $old); mysqli_stmt_execute($st);
    };
    $set('site_name', 'CareCompass', 'Ketamine Advisor');
    $set('meta_title', 'CareCompass - Find Trusted Ketamine Care Providers', 'Ketamine Advisor - Find Trusted Ketamine Care Providers');
    $set('logo_tagline', 'Guidance to trusted care', 'Guidance to safe care');
    mysqli_query($conn, "UPDATE ads SET title = REPLACE(title, 'CareCompass', 'Ketamine Advisor'), description = REPLACE(description, 'CareCompass', 'Ketamine Advisor')");
}

/** v12: provider sub-categories, experience fields on profiles */
function migrate_v12()
{
    global $conn;
    require_once __DIR__ . '/functions.php';
    $cols = array_column(db_all("SHOW COLUMNS FROM member_profiles"), 'Field');
    if (!in_array('experience_years', $cols, true)) mysqli_query($conn, "ALTER TABLE member_profiles ADD experience_years SMALLINT NULL, ADD experience TEXT NULL");

    $subs = [
        'clinic'  => ['IV Ketamine Infusions' => 'iv|infusion', 'Esketamine (Spravato)' => 'spravato|esketamine', 'IM Ketamine Injections' => 'intramuscular|\bim\b|injection', 'At-Home Ketamine (Telehealth)' => 'at-home|home|telehealth|lozenge', 'Ketamine for Chronic Pain' => 'pain'],
        'therap'  => ['Ketamine-Assisted Psychotherapy (KAP)' => 'kap|psychotherapy|assisted', 'Integration Therapy' => 'integration', 'Trauma & PTSD Therapy' => 'trauma|ptsd', 'Couples & Group Sessions' => 'couple|group'],
        'coach'   => ['Integration Coaching' => 'integration', 'Preparation Coaching' => 'prepar', 'Wellness & Lifestyle Coaching' => 'wellness|lifestyle|habit'],
        'retreat' => ['Ketamine-Assisted Retreats' => 'ketamine|assisted', 'Integration Retreats' => 'integration', 'Wellness Retreats' => 'wellness|nature|yoga'],
        'doula'   => ['End-of-Life Anxiety Support' => 'anxiety|distress', 'Family & Caregiver Support' => 'family|caregiver', 'Legacy & Vigil Planning' => 'legacy|vigil|planning'],
    ];
    foreach (db_all("SELECT id, name, icon FROM categories WHERE parent_id IS NULL") as $parent) {
        $key = null;
        foreach ($subs as $k => $_) if (stripos($parent['name'], $k) !== false) { $key = $k; break; }
        if (!$key || db_val("SELECT COUNT(*) FROM categories WHERE parent_id = ?", [$parent['id']])) continue;
        $ids = [];
        foreach ($subs[$key] as $name => $kw) {
            $ids[$name] = db_exec("INSERT INTO categories (parent_id, name, slug, icon) VALUES (?, ?, ?, ?)",
                [$parent['id'], $name, unique_slug('categories', $name), $parent['icon']]);
        }
        // Demo listings only: pick sub-categories from the listing's own services text
        $members = db_all("SELECT p.user_id, CONCAT_WS(' ', p.services, p.about, p.tagline) AS txt FROM member_categories mc
                           JOIN member_profiles p ON p.user_id = mc.user_id JOIN users u ON u.id = p.user_id
                           WHERE mc.category_id = ? AND u.is_demo = 1", [$parent['id']]);
        foreach ($members as $mm) {
            $picked = [];
            foreach ($subs[$key] as $name => $kw) if (preg_match('/' . $kw . '/i', (string)$mm['txt'])) $picked[] = $ids[$name];
            if (!$picked) $picked = array_slice(array_values($ids), 0, 2);
            foreach (array_slice($picked, 0, 4) as $cid) db_exec("INSERT IGNORE INTO member_categories (user_id, category_id) VALUES (?, ?)", [$mm['user_id'], $cid]);
        }
    }
    // Demo experience text (demo listings only, clearly labelled)
    foreach (db_all("SELECT p.user_id, p.company FROM member_profiles p JOIN users u ON u.id = p.user_id WHERE u.is_demo = 1 AND p.experience IS NULL") as $mm) {
        $yrs = 4 + abs(crc32($mm['company'])) % 15;
        db_exec("UPDATE member_profiles SET experience_years = ?, experience = ? WHERE user_id = ?", [$yrs,
            "Our team has supported patients for over $yrs years, with care plans built around a thorough first assessment, close monitoring during every session and planned follow-up afterwards.\nWe work alongside patients' existing doctors and therapists so that treatment fits into their wider care.\n(Demo listing — sample text.)", $mm['user_id']]);
    }
}

/** v13: more social links on listings */
function migrate_v13()
{
    global $conn;
    $cols = array_column(db_all("SHOW COLUMNS FROM member_profiles"), 'Field');
    if (!in_array('twitter', $cols, true)) mysqli_query($conn, "ALTER TABLE member_profiles ADD twitter VARCHAR(255) NULL, ADD youtube VARCHAR(255) NULL, ADD tiktok VARCHAR(255) NULL");
}

/** v14: professional clinic photo for inner page heroes (only if the old default is still set) */
function migrate_v14()
{
    require_once __DIR__ . '/functions.php';
    if (setting('page_hero_image') === stock_img(2437296, 1920)) save_setting('page_hero_image', stock_img(4266947, 1920));
}

/** v15: plan feature switches (live chat, social links, map pin). Free plans start without them. */
function migrate_v15()
{
    global $conn;
    $cols = array_column(db_all("SHOW COLUMNS FROM plans"), 'Field');
    if (!in_array('allow_chat', $cols, true)) {
        mysqli_query($conn, "ALTER TABLE plans ADD allow_chat TINYINT(1) NOT NULL DEFAULT 1, ADD allow_social TINYINT(1) NOT NULL DEFAULT 1, ADD allow_map TINYINT(1) NOT NULL DEFAULT 1");
        mysqli_query($conn, "UPDATE plans SET allow_chat = 0, allow_social = 0, allow_map = 0 WHERE price <= 0");
    }
}

/** v16: hide the site-wide demo banner (each demo listing keeps its own "Demo listing" label) */
function migrate_v16()
{
    require_once __DIR__ . '/functions.php';
    save_setting('demo_mode', '0');
}

/** v17: the Homepage Builder had no "clinic" option, so saving it switched the hero back to "studio". Restore clinic. */
function migrate_v17()
{
    require_once __DIR__ . '/functions.php';
    $saved = setting_json('homepage');
    if (!empty($saved['hero']) && ($saved['hero']['layout'] ?? '') === 'studio') {
        $saved['hero']['layout'] = 'clinic';
        save_setting('homepage', json_encode($saved));
    }
}

/** v18: live chat is for logged-in patients; link each conversation to the patient's account */
function migrate_v18()
{
    global $conn;
    $cols = array_column(db_all("SHOW COLUMNS FROM conversations"), 'Field');
    if (!in_array('client_id', $cols, true)) mysqli_query($conn, "ALTER TABLE conversations ADD client_id INT NULL AFTER member_id, ADD INDEX (client_id)");
}
