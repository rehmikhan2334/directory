<?php
// Admin kisi member ke account mein login kar sakta hai (support ke liye)
require '_init.php';

if (!hash_equals(csrf_token(), get('csrf'))) die('Invalid request');
$member = db_one("SELECT * FROM users WHERE id = ? AND role = 'member'", [(int)get('id')]);
if (!$member) redirect('admin/members.php');

$_SESSION['impersonator_id'] = (int)$me['id'];
$_SESSION['user_id'] = (int)$member['id'];
flash('info', 'Ab aap ' . $member['name'] . ' ke taur par logged in hain.');
redirect('account/index.php');
