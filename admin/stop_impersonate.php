<?php
// Yeh file require_admin nahi karti, kyunki is waqt session member ka hai
require __DIR__ . '/../includes/init.php';

if (!empty($_SESSION['impersonator_id'])) {
    $admin = db_one("SELECT * FROM users WHERE id = ? AND role IN ('admin','staff')", [(int)$_SESSION['impersonator_id']]);
    unset($_SESSION['impersonator_id']);
    if ($admin) {
        $_SESSION['user_id'] = (int)$admin['id'];
        flash('success', 'Wapas admin account mein aa gaye.');
        redirect('admin/members.php');
    }
}
redirect('index.php');
