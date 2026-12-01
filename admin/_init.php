<?php
// Included at the top of every admin page
require __DIR__ . '/../includes/init.php';
require_admin();

$me = current_user();
$pendingMembers  = (int)db_val("SELECT COUNT(*) FROM users WHERE role='member' AND status='pending'");
$pendingReviews  = (int)db_val("SELECT COUNT(*) FROM reviews WHERE status='pending'");
$pendingInvoices = (int)db_val("SELECT COUNT(*) FROM invoices WHERE status='pending'");
$pendingClaims   = (int)db_val("SELECT COUNT(*) FROM claims WHERE status='pending'");
$unreadMessages  = (int)db_val("SELECT COUNT(*) FROM messages WHERE is_read = 0");
$badge = fn($n) => $n ? " ($n)" : '';

// file => [icon, label, permission, group]
$adminPages = [
    'index.php'          => ['fa-solid fa-gauge', 'Dashboard', null, 'Main'],
    'reports.php'        => ['fa-solid fa-chart-line', 'Reports', 'reports', 'Main'],
    'members.php'        => ['fa-solid fa-users', 'Members' . $badge($pendingMembers), 'members', 'Directory'],
    'claims.php'         => ['fa-solid fa-hand', 'Claim Requests' . $badge($pendingClaims), 'members', 'Directory'],
    'categories.php'     => ['fa-solid fa-folder-tree', 'Categories', 'categories', 'Directory'],
    'cities.php'         => ['fa-solid fa-map-location-dot', 'Locations', 'categories', 'Directory'],
    'treatments.php'     => ['fa-solid fa-notes-medical', 'Treatments', 'categories', 'Directory'],
    'users.php'          => ['fa-regular fa-user', 'Users (patients)', 'members', 'Directory'],
    'verifications.php'  => ['fa-solid fa-shield-halved', 'Verifications' . $badge((int)db_val("SELECT COUNT(*) FROM verification_requests WHERE status='pending'")), 'members', 'Directory'],
    'listing_reports.php' => ['fa-regular fa-flag', 'Listing Reports' . $badge((int)db_val("SELECT COUNT(*) FROM listing_reports WHERE status='open'")), 'reviews', 'Directory'],
    'posts.php'          => ['fa-solid fa-newspaper', 'Posts', 'posts', 'Directory'],
    'reviews.php'        => ['fa-solid fa-star', 'Reviews' . $badge($pendingReviews), 'reviews', 'Directory'],
    'leads.php'          => ['fa-solid fa-inbox', 'Leads', 'leads', 'Directory'],
    'plans.php'          => ['fa-solid fa-layer-group', 'Membership Plans', 'plans', 'Finance'],
    'invoices.php'       => ['fa-solid fa-file-invoice-dollar', 'Invoices' . $badge($pendingInvoices), 'invoices', 'Finance'],
    'discounts.php'      => ['fa-solid fa-ticket', 'Discount Codes', 'invoices', 'Finance'],
    'homepage.php'       => ['fa-solid fa-house-laptop', 'Homepage Builder', 'pages', 'Website'],
    'pages.php'          => ['fa-solid fa-file-lines', 'Pages', 'pages', 'Website'],
    'blog.php'           => ['fa-solid fa-pen-nib', 'Blog', 'posts', 'Website'],
    'media.php'          => ['fa-regular fa-images', 'Media Library', 'pages', 'Website'],
    'glossary.php'       => ['fa-solid fa-spell-check', 'Glossary', 'pages', 'Website'],
    'subscribers.php'    => ['fa-regular fa-envelope', 'Newsletter', 'emails', 'Website'],
    'menus.php'          => ['fa-solid fa-bars-staggered', 'Menus', 'pages', 'Website'],
    'ads.php'            => ['fa-solid fa-rectangle-ad', 'Banner Ads', 'ads', 'Website'],
    'messages.php'       => ['fa-solid fa-envelope-open-text', 'Contact Messages' . $badge($unreadMessages), 'messages', 'Website'],
    'emails.php'         => ['fa-solid fa-paper-plane', 'Email Center', 'emails', 'Website'],
    'settings.php'       => ['fa-solid fa-gear', 'Settings', 'settings', 'System'],
    'staff.php'          => ['fa-solid fa-user-shield', 'Staff & Admins', 'superadmin', 'System'],
    'activity.php'       => ['fa-solid fa-clock-rotate-left', 'Activity Log', 'superadmin', 'System'],
    'backup.php'         => ['fa-solid fa-database', 'Backup', 'superadmin', 'System'],
    'demo.php'           => ['fa-solid fa-flask', 'Demo Data', 'superadmin', 'System'],
    'password.php'       => ['fa-solid fa-key', 'My Password', null, 'System'],
];
// Sub-pages that are not in the menu but still need a permission
$subPagePerms = ['member_edit.php' => 'members', 'import.php' => 'members', 'impersonate.php' => 'members'];

$canPage = function ($perm) {
    if ($perm === null) return true;
    if ($perm === 'superadmin') return is_super_admin();
    return admin_can($perm);
};

$thisFile = basename($_SERVER['SCRIPT_NAME']);
$needPerm = $adminPages[$thisFile][2] ?? ($subPagePerms[$thisFile] ?? null);
if (!$canPage($needPerm)) {
    flash('error', 'You do not have permission to access this section.');
    redirect('admin/index.php');
}

$area = $me['role'] === 'admin' ? 'Admin Panel' : 'Staff Panel';
$menu = [];
$menuGroups = [];
foreach ($adminPages as $file => [$icon, $label, $perm, $group]) {
    if ($canPage($perm)) $menuGroups[$group][$file] = [$icon, $label];
}

// Activity log for every POST action
if (is_post() && !in_array($thisFile, ['password.php'], true)) {
    $act = post('action') ?: 'save';
    $what = ucfirst(str_replace(['.php', '_'], ['', ' '], $thisFile));
    log_activity($what . ': ' . $act, trim((post('id') ? 'ID ' . post('id') . ' ' : '') . (post('name') ?: post('title') ?: post('code') ?: '')));
}
