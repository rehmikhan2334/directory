<?php
// Favorites toggle (JSON) — logged-in users ke liye server-side save
require 'includes/init.php';
header('Content-Type: application/json');
$u = current_user();
if (!$u || !is_post() || !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'login' => url('login.php')]);
    exit;
}
$mid = (int)db_val("SELECT user_id FROM member_profiles WHERE slug = ?", [post('slug')]);
if (!$mid) { echo json_encode(['ok' => false]); exit; }
if (db_val("SELECT COUNT(*) FROM favorites WHERE user_id = ? AND member_id = ?", [(int)$u['id'], $mid])) {
    db_exec("DELETE FROM favorites WHERE user_id = ? AND member_id = ?", [(int)$u['id'], $mid]);
    $saved = false;
} else {
    db_exec("INSERT INTO favorites (user_id, member_id) VALUES (?, ?)", [(int)$u['id'], $mid]);
    $saved = true;
}
echo json_encode(['ok' => true, 'saved' => $saved]);
