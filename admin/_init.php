<?php
// Admin area ke har page ke top par
require __DIR__ . '/../includes/init.php';
require_admin();

$me = current_user();
$pendingMembers = (int)db_val("SELECT COUNT(*) FROM users WHERE role='member' AND status='pending'");
$pendingReviews = (int)db_val("SELECT COUNT(*) FROM reviews WHERE status='pending'");
$pendingInvoices = (int)db_val("SELECT COUNT(*) FROM invoices WHERE status='pending'");

$area = 'Admin Panel';
$menu = [
    'index.php'      => ['fa-solid fa-gauge', 'Dashboard'],
    'members.php'    => ['fa-solid fa-users', 'Members' . ($pendingMembers ? " ($pendingMembers)" : '')],
    'plans.php'      => ['fa-solid fa-layer-group', 'Membership Plans'],
    'invoices.php'   => ['fa-solid fa-file-invoice-dollar', 'Invoices' . ($pendingInvoices ? " ($pendingInvoices)" : '')],
    'categories.php' => ['fa-solid fa-folder-tree', 'Categories'],
    'cities.php'     => ['fa-solid fa-map-location-dot', 'Locations'],
    'posts.php'      => ['fa-solid fa-newspaper', 'Posts'],
    'reviews.php'    => ['fa-solid fa-star', 'Reviews' . ($pendingReviews ? " ($pendingReviews)" : '')],
    'leads.php'      => ['fa-solid fa-inbox', 'Leads'],
    'settings.php'   => ['fa-solid fa-gear', 'Settings'],
    'password.php'   => ['fa-solid fa-key', 'Change Password'],
];
