<?php
// Included at the top of every patient / user area page
require __DIR__ . '/../includes/init.php';
require_user();
$me = current_user();
$favCount = (int)db_val("SELECT COUNT(*) FROM favorites WHERE user_id = ?", [(int)$me['id']]);
$revCount = (int)db_val("SELECT COUNT(*) FROM reviews WHERE user_id = ?", [(int)$me['id']]);
$notifCount = (int)db_val("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL", [(int)$me['id']]);
$enqCount = (int)db_val("SELECT COUNT(*) FROM leads WHERE user_id = ?", [(int)$me['id']]);
require_once __DIR__ . '/../includes/search_query.php';
function saved_providers($uid)
{
    return db_all(member_select_sql() . " JOIN favorites f ON f.member_id = u.id WHERE f.user_id = ? AND u.status = 'active' ORDER BY f.created_at DESC", [$uid]);
}
