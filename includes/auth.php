<?php
// =====================================================
// Login / roles / session helpers
// =====================================================

function current_user($refresh = false)
{
    static $user = false;
    if ($user === false || $refresh) {
        $user = !empty($_SESSION['user_id'])
            ? db_one("SELECT * FROM users WHERE id = ?", [(int)$_SESSION['user_id']])
            : null;
        if ($user && $user['status'] === 'suspended') {
            unset($_SESSION['user_id']);
            $user = null;
        }
    }
    return $user;
}

function is_logged_in()
{
    return current_user() !== null;
}

/** Admin panel access: super admin or staff */
function is_admin()
{
    $u = current_user();
    return $u && in_array($u['role'], ['admin', 'staff'], true);
}

function is_super_admin()
{
    $u = current_user();
    return $u && $u['role'] === 'admin';
}

/** Staff permissions (admin has everything) */
function staff_permissions()
{
    return [
        'members' => 'Members & Claims', 'plans' => 'Membership Plans', 'invoices' => 'Invoices & Discounts',
        'categories' => 'Categories & Locations', 'posts' => 'Posts', 'reviews' => 'Reviews', 'leads' => 'Leads',
        'messages' => 'Contact Messages', 'pages' => 'Pages, Homepage & Menus', 'ads' => 'Banner Ads',
        'emails' => 'Emails', 'reports' => 'Reports', 'settings' => 'Settings',
    ];
}

function admin_can($perm)
{
    $u = current_user();
    if (!$u) return false;
    if ($u['role'] === 'admin') return true;
    if ($u['role'] !== 'staff') return false;
    $perms = json_decode((string)$u['permissions'], true) ?: [];
    return in_array($perm, $perms, true);
}

function login_user($user)
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    db_exec("UPDATE users SET last_login = NOW() WHERE id = ?", [(int)$user['id']]);
    current_user(true);
}

function attempt_login($email, $password)
{
    $user = db_one("SELECT * FROM users WHERE email = ?", [$email]);
    if (!$user || !password_verify($password, $user['password'])) return 'Incorrect email or password.';
    if ($user['status'] === 'suspended') return 'This account is suspended. Please contact us.';
    if (setting('require_email_verification') === '1' && empty($user['email_verified_at']) && !in_array($user['role'], ['admin', 'staff'], true)) {
        $_SESSION['unverified_email'] = $user['email'];
        return 'Please verify your email first. We sent a verification link to your inbox.';
    }
    login_user($user);
    return true;
}

function require_login()
{
    if (!is_logged_in()) {
        flash('error', 'Please log in first.');
        redirect('login.php?next=' . urlencode($_SERVER['REQUEST_URI']));
    }
}

function require_member()
{
    require_login();
    if (current_user()['role'] !== 'member') redirect(dashboard_url());
}

function require_admin()
{
    require_login();
    if (!is_admin()) {
        flash('error', 'Only administrators can access this page.');
        redirect(dashboard_url());
    }
}

/** Simple login rate limit: 5 failed attempts = 10 minute wait */
function too_many_attempts()
{
    $a = $_SESSION['login_attempts'] ?? ['count' => 0, 'time' => time()];
    if (time() - $a['time'] > 600) $a = ['count' => 0, 'time' => time()];
    $_SESSION['login_attempts'] = $a;
    return $a['count'] >= 5;
}

function add_failed_attempt()
{
    $_SESSION['login_attempts']['count'] = ($_SESSION['login_attempts']['count'] ?? 0) + 1;
}


/** Dashboard for each role after login */
function dashboard_url($user = null)
{
    $user = $user ?: current_user();
    if (!$user) return 'login.php';
    if (in_array($user['role'], ['admin', 'staff'], true)) return 'admin/index.php';
    if ($user['role'] === 'user') return 'user/index.php';
    return 'account/index.php';
}

/** Patient / free user area */
function require_user()
{
    require_login();
    if (current_user()['role'] !== 'user') redirect(dashboard_url());
}

/** Random token (email verification / password reset) */
function new_token()
{
    return bin2hex(random_bytes(24));
}

/** Verification email bhejo */
function send_verification($user)
{
    $token = new_token();
    db_exec("UPDATE users SET verify_token = ? WHERE id = ?", [$token, (int)$user['id']]);
    $link = site_base_url() . url('verify.php?token=' . $token);
    send_email($user['email'], 'custom', ['name' => $user['name']], 'Verify your email - ' . setting('site_name'),
        "Hi {name},\n\nPlease confirm your email address by opening this link:\n" . $link . "\n\nIf you did not create an account, you can ignore this email.\n\n" . setting('site_name'));
    return $link;
}

function site_base_url()
{
    if (empty($_SERVER['HTTP_HOST'])) return '';
    $https = !empty($_SERVER['HTTPS']) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    return ($https ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'];
}

/** Delete an account and all its data (including uploads) */
function delete_account($userId)
{
    $userId = (int)$userId;
    delete_upload((string)db_val("SELECT avatar FROM users WHERE id = ?", [$userId]));
    $p = db_one("SELECT logo, cover FROM member_profiles WHERE user_id = ?", [$userId]);
    if ($p) { delete_upload($p['logo']); delete_upload($p['cover']); }
    foreach (db_all("SELECT file FROM member_photos WHERE user_id = ?", [$userId]) as $ph) delete_upload($ph['file']);
    foreach (db_all("SELECT image FROM posts WHERE user_id = ?", [$userId]) as $po) delete_upload($po['image']);
    db_exec("UPDATE reviews SET user_id = NULL WHERE user_id = ?", [$userId]);
    db_exec("UPDATE leads SET user_id = NULL WHERE user_id = ?", [$userId]);
    db_exec("DELETE FROM users WHERE id = ? AND role IN ('member','user')", [$userId]);
}
