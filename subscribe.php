<?php
// Newsletter subscribe / unsubscribe (double-checked, AJAX friendly)
require 'includes/init.php';
$ajax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
if (get('unsubscribe') !== '') {
    db_exec("UPDATE subscribers SET status = 'unsubscribed' WHERE token = ?", [get('unsubscribe')]);
    flash('success', 'You have been unsubscribed.');
    redirect('index.php');
}
if (!is_post()) redirect('index.php');
csrf_check();
$email = strtolower(post('email'));
$ok = valid_email($email) && post('website_hp') === '';
if ($ok) {
    $ex = db_one("SELECT * FROM subscribers WHERE email = ?", [$email]);
    if (!$ex) {
        $tok = new_token();
        db_exec("INSERT INTO subscribers (email, token) VALUES (?, ?)", [$email, $tok]);
        send_email($email, 'custom', ['name' => ''], 'You are subscribed - ' . setting('site_name'),
            "Thanks for subscribing to " . setting('site_name') . " updates.\n\nUnsubscribe any time: " . site_base_url() . url('subscribe.php?unsubscribe=' . $tok));
    } elseif ($ex['status'] !== 'active') db_exec("UPDATE subscribers SET status = 'active' WHERE id = ?", [(int)$ex['id']]);
}
$msg = $ok ? "You're subscribed. Thank you!" : 'Please enter a valid email address.';
if ($ajax) { header('Content-Type: application/json'); echo json_encode(['ok' => $ok, 'msg' => $msg]); exit; }
flash($ok ? 'success' : 'error', $msg);
redirect('index.php');
