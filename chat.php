<?php
// =====================================================
// Live chat API (JSON) - visitor <-> business
// Visitors are identified by a cookie token, members by their login session.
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

// Visitor token (cookie, 1 saal)
$token = $_COOKIE['bd_chat'] ?? '';
if (!preg_match('/^[a-f0-9]{32}$/', $token)) $token = '';

/** Conversation the current user has access to */
function chat_access($cid)
{
    global $me, $token;
    $c = db_one("SELECT * FROM conversations WHERE id = ?", [(int)$cid]);
    if (!$c) return [null, null];
    if ($me && $me['role'] === 'member' && (int)$c['member_id'] === (int)$me['id']) return [$c, 'member'];
    if ($token !== '' && hash_equals($c['visitor_token'], $token)) return [$c, 'visitor'];
    return [null, null];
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
        $mid = (int)get('member_id');
        $c = $token ? db_one("SELECT * FROM conversations WHERE member_id = ? AND visitor_token = ? ORDER BY id DESC LIMIT 1", [$mid, $token]) : null;
        if (!$c) out(['conversation' => null]);
        db_exec("UPDATE conversations SET visitor_unread = 0 WHERE id = ?", [(int)$c['id']]);
        out(['conversation' => ['id' => (int)$c['id'], 'name' => $c['visitor_name'], 'has_email' => $c['visitor_email'] !== ''], 'messages' => chat_messages($c['id'])]);

    // Visitor: start a new chat
    case 'start':
        $mid = (int)post('member_id');
        // Direct chat: no form needed. Logged-in users are known; guests may add name/email later.
        $name = mb_substr(trim(post('name')), 0, 150);
        $email = trim(post('email'));
        if ($me) { $name = $name ?: $me['name']; $email = $email ?: $me['email']; }
        if ($name === '') $name = 'Guest';
        if ($email !== '' && !valid_email($email)) out(['error' => 'Please enter a valid email or leave it empty'], 422);
        $body = mb_substr(post('message'), 0, 2000);
        $member = db_one("SELECT u.id, u.name, u.email, p.company FROM users u JOIN member_profiles p ON p.user_id = u.id WHERE u.id = ? AND u.role = 'member' AND u.status = 'active'", [$mid]);
        if (!$member) out(['error' => 'Business not found'], 404);
        if (!plan_allows(db_one("SELECT pl.* FROM plans pl JOIN users u ON u.plan_id = pl.id WHERE u.id = ?", [$mid]), 'chat')) out(['error' => 'Live chat is not available for this provider. Please use the contact form.'], 403);
        if (trim($body) === '') out(['error' => 'Please type a message'], 422);
        if ($token === '') {
            $token = bin2hex(random_bytes(16));
            setcookie('bd_chat', $token, ['expires' => time() + 31536000, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
        }
        $cid = db_exec("INSERT INTO conversations (member_id, visitor_name, visitor_email, visitor_token, member_unread, last_message_at) VALUES (?, ?, ?, ?, 1, NOW())",
            [$mid, $name, $email, $token]);
        db_exec("INSERT INTO chat_messages (conversation_id, sender, body) VALUES (?, 'visitor', ?)", [$cid, $body]);
        send_email($member['email'], 'new_lead', ['name' => $member['name'], 'company' => $member['company'], 'lead_name' => $name,
            'lead_email' => $email, 'lead_phone' => '', 'lead_message' => '[Live chat] ' . $body]);
        out(['conversation' => ['id' => (int)$cid, 'name' => $name, 'has_email' => $email !== ''], 'messages' => chat_messages($cid)]);

    // Visitor: add name / email to a conversation (optional, for email replies)
    case 'contact':
        [$c, $role] = chat_access(post('conversation_id'));
        if (!$c || $role !== 'visitor') out(['error' => 'Not allowed'], 403);
        $name = mb_substr(trim(post('name')), 0, 150) ?: $c['visitor_name'];
        $email = trim(post('email'));
        if (!valid_email($email)) out(['error' => 'Please enter a valid email'], 422);
        db_exec("UPDATE conversations SET visitor_name = ?, visitor_email = ? WHERE id = ?", [$name, $email, (int)$c['id']]);
        out(['ok' => true]);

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
