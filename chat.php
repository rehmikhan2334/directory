<?php
// =====================================================
// Live chat API (JSON) - visitor <-> business
// Patients (logged in, role "user") chat with providers; providers reply from their dashboard.
// =====================================================
require 'includes/init.php';
header('Content-Type: application/json; charset=utf-8');

function out($data, $code = 200)
{
    http_response_code($code);
    echo json_encode($data);
    exit;
}

if (setting('enable_chat', '1') !== '1') out(['error' => 'Chat is disabled'], 403);

$action = get('action') ?: post('action');
$me = current_user();


// Live chat is only for logged-in patients (role "user"); providers reply from their dashboard
$isClient = $me && $me['role'] === 'user';

/** Conversation the current user has access to */
function chat_access($cid)
{
    global $me, $isClient;
    $c = db_one("SELECT * FROM conversations WHERE id = ?", [(int)$cid]);
    if (!$c) return [null, null];
    if ($me && $me['role'] === 'member' && (int)$c['member_id'] === (int)$me['id']) return [$c, 'member'];
    if ($isClient && (int)$c['client_id'] === (int)$me['id']) return [$c, 'visitor'];
    return [null, null];
}

/** Reasons a chat cannot be started, as JSON */
function chat_gate()
{
    global $me, $isClient;
    if (!$me) out(['error' => 'Please log in to chat', 'login' => true], 401);
    if (!$isClient) out(['error' => 'Live chat is for patient accounts only'], 403);
}

function chat_messages($cid, $after = 0)
{
    return array_map(fn($m) => [
        'id' => (int)$m['id'], 'sender' => $m['sender'], 'body' => $m['body'],
        'time' => date('M d, h:i A', strtotime($m['created_at'])),
    ], db_all("SELECT * FROM chat_messages WHERE conversation_id = ? AND id > ? ORDER BY id LIMIT 200", [(int)$cid, (int)$after]));
}

// CSRF check on every POST (token comes from the page)
if (is_post() && !hash_equals($_SESSION['csrf'] ?? '', post('csrf'))) out(['error' => 'Session expired, please refresh the page'], 419);

// Simple flood protection: 20 messages / minute per session
if (is_post()) {
    $_SESSION['chat_rate'] = array_filter($_SESSION['chat_rate'] ?? [], fn($t) => $t > time() - 60);
    if (count($_SESSION['chat_rate']) >= 20) out(['error' => 'Too many messages, please try again shortly'], 429);
    $_SESSION['chat_rate'][] = time();
}

switch ($action) {
    // Visitor: find an existing conversation with this business
    case 'find':
        chat_gate();
        $c = db_one("SELECT * FROM conversations WHERE member_id = ? AND client_id = ? ORDER BY id DESC LIMIT 1", [(int)get('member_id'), (int)$me['id']]);
        if (!$c) out(['conversation' => null]);
        db_exec("UPDATE conversations SET visitor_unread = 0 WHERE id = ?", [(int)$c['id']]);
        out(['conversation' => ['id' => (int)$c['id'], 'name' => $c['visitor_name']], 'messages' => chat_messages($c['id'])]);

    case 'start':
        chat_gate();
        $mid = (int)post('member_id');
        $name = $me['name'];
        $email = $me['email'];
        $body = mb_substr(post('message'), 0, 2000);
        $member = db_one("SELECT u.id, u.name, u.email, p.company FROM users u JOIN member_profiles p ON p.user_id = u.id WHERE u.id = ? AND u.role = 'member' AND u.status = 'active'", [$mid]);
        if (!$member) out(['error' => 'Provider not found'], 404);
        if (!plan_allows(db_one("SELECT pl.* FROM plans pl JOIN users u ON u.plan_id = pl.id WHERE u.id = ?", [$mid]), 'chat')) out(['error' => 'Live chat is not available for this provider. Please use the contact form.'], 403);
        if (trim($body) === '') out(['error' => 'Please type a message'], 422);
        // One conversation per patient and provider
        $existing = db_val("SELECT id FROM conversations WHERE member_id = ? AND client_id = ? ORDER BY id DESC LIMIT 1", [$mid, (int)$me['id']]);
        if ($existing) {
            $cid = (int)$existing;
            db_exec("UPDATE conversations SET member_unread = member_unread + 1, last_message_at = NOW() WHERE id = ?", [$cid]);
        } else {
            $cid = db_exec("INSERT INTO conversations (member_id, client_id, visitor_name, visitor_email, visitor_token, member_unread, last_message_at) VALUES (?, ?, ?, ?, '', 1, NOW())",
                [$mid, (int)$me['id'], $name, $email]);
        }
        db_exec("INSERT INTO chat_messages (conversation_id, sender, body) VALUES (?, 'visitor', ?)", [$cid, $body]);
        if (!$existing) {
            send_email($member['email'], 'new_lead', ['name' => $member['name'], 'company' => $member['company'], 'lead_name' => $name,
                'lead_email' => $email, 'lead_phone' => '', 'lead_message' => '[Live chat] ' . $body]);
        }
        out(['conversation' => ['id' => (int)$cid, 'name' => $name], 'messages' => chat_messages($cid)]);

    // Visitor or member: send a message
    case 'send':
        [$c, $role] = chat_access(post('conversation_id'));
        if (!$c) out(['error' => 'Not allowed'], 403);
        $body = mb_substr(trim(post('message')), 0, 2000);
        if ($body === '') out(['error' => 'Message is empty'], 422);
        db_exec("INSERT INTO chat_messages (conversation_id, sender, body) VALUES (?, ?, ?)", [(int)$c['id'], $role, $body]);
        $col = $role === 'visitor' ? 'member_unread' : 'visitor_unread';
        db_exec("UPDATE conversations SET $col = $col + 1, last_message_at = NOW() WHERE id = ?", [(int)$c['id']]);
        out(['messages' => chat_messages($c['id'], (int)post('after'))]);

    // Naye messages (polling)
    case 'poll':
        [$c, $role] = chat_access(get('conversation_id'));
        if (!$c) out(['error' => 'Not allowed'], 403);
        $msgs = chat_messages($c['id'], (int)get('after'));
        if ($msgs) db_exec("UPDATE conversations SET " . ($role === 'member' ? 'member_unread' : 'visitor_unread') . " = 0 WHERE id = ?", [(int)$c['id']]);
        out(['messages' => $msgs]);

    default:
        out(['error' => 'Unknown action'], 400);
}
