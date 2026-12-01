<?php
// This file does not call require_admin, because the session currently belongs to the member
require __DIR__ . '/../includes/init.php';

if (!empty($_SESSION['impersonator_id'])) {
    $admin = db_one("SELECT * FROM users WHERE id = ? AND role IN ('admin','staff')", [(int)$_SESSION['impersonator_id']]);
    unset($_SESSION['impersonator_id']);
    if ($admin) {
        $_SESSION['user_id'] = (int)$admin['id'];
        flash('success', 'You are back in your admin account.');
        redirect('admin/members.php');
    }
}
redirect('index.php');
