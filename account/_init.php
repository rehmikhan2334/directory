<?php
// Member area ke har page ke top par
require __DIR__ . '/../includes/init.php';
require_member();

$me = current_user();
$myPlan = user_plan($me['id']);
$myProfile = db_one("SELECT * FROM member_profiles WHERE user_id = ?", [(int)$me['id']]);
$unreadLeads = (int)db_val("SELECT COUNT(*) FROM lead_matches WHERE member_id = ? AND is_read = 0", [(int)$me['id']]);

$area = 'Member Dashboard';
$menu = [
    'index.php'    => ['fa-solid fa-gauge', 'Dashboard'],
    'profile.php'  => ['fa-solid fa-id-card', 'My Listing'],
    'photos.php'   => ['fa-solid fa-images', 'Photos'],
    'posts.php'    => ['fa-solid fa-newspaper', 'My Posts'],
    'leads.php'    => ['fa-solid fa-inbox', 'Leads' . ($unreadLeads ? " ($unreadLeads)" : '')],
    'reviews.php'  => ['fa-solid fa-star', 'Reviews'],
    'billing.php'  => ['fa-solid fa-credit-card', 'Plan & Billing'],
    'password.php' => ['fa-solid fa-key', 'Change Password'],
];
