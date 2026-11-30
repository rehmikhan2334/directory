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

/** Admin panel access: super admin ya staff */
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

/** Staff permissions (admin ke paas sab kuch) */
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
    if (!$user || !password_verify($password, $user['password'])) return 'Email ya password ghalat hai.';
    if ($user['status'] === 'suspended') return 'Aapka account suspend hai. Admin se rabta karein.';
    login_user($user);
    return true;
}

function require_login()
{
    if (!is_logged_in()) {
        flash('error', 'Pehle login karein.');
        redirect('login.php?next=' . urlencode($_SERVER['REQUEST_URI']));
    }
}

function require_member()
{
    require_login();
    if (current_user()['role'] !== 'member') redirect('admin/index.php');
}

function require_admin()
{
    require_login();
    if (!is_admin()) {
        flash('error', 'Is page ki access sirf admin ko hai.');
        redirect('account/index.php');
    }
}

/** Simple login rate limit: 5 ghalat koshishein = 10 minute ka wait */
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
