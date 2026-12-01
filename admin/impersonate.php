<?php
// Admin can log in as a member (for support)
require '_init.php';

if (!hash_equals(csrf_token(), get('csrf'))) die('Invalid request');
$member = db_one("SELECT * FROM users WHERE id = ? AND role = 'member'", [(int)get('id')]);
if (!$member) redirect('admin/members.php');

$_SESSION['impersonator_id'] = (int)$me['id'];
$_SESSION['user_id'] = (int)$member['id'];
flash('info', 'You are now logged in as ' . $member['name'] . '.');
redirect('account/index.php');
