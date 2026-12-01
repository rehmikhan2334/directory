<?php
// Included at the top of every member area page
require __DIR__ . '/../includes/init.php';
require_member();

$me = current_user();
$myPlan = user_plan($me['id']);
$myProfile = db_one("SELECT * FROM member_profiles WHERE user_id = ?", [(int)$me['id']]);
$unreadLeads = (int)db_val("SELECT COUNT(*) FROM lead_matches WHERE member_id = ? AND is_read = 0", [(int)$me['id']]);
$unreadChats = (int)db_val("SELECT COALESCE(SUM(member_unread), 0) FROM conversations WHERE member_id = ?", [(int)$me['id']]);
$postCounts = [];
foreach (db_all("SELECT type, COUNT(*) c FROM posts WHERE user_id = ? GROUP BY type", [(int)$me['id']]) as $r) $postCounts[$r['type']] = (int)$r['c'];
