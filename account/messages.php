<?php
// Live chat inbox: messages from visitors and your replies
require '_init.php';
$id = (int)$me['id'];

if (!plan_allows($myPlan, 'chat')) {
    $pageTitle = 'Messages';
    $pageIcon = 'fa-regular fa-comments';
    require '../includes/account_header.php';
    echo upgrade_lock('Live chat is a paid feature', 'Upgrade your plan so patients can chat with you in real time from your listing. Your current plan includes the contact form only.');
    echo '<div class="lock-preview" aria-hidden="true"><div class="lp-row"></div><div class="lp-row"></div><div class="lp-row short"></div></div>';
    require '../includes/account_footer.php';
    exit;
}

$convs = db_all("SELECT c.*, (SELECT body FROM chat_messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) last_body
                 FROM conversations c WHERE c.member_id = ? ORDER BY c.last_message_at DESC, c.id DESC", [$id]);
$open = null;
if (get('c')) $open = db_one("SELECT * FROM conversations WHERE id = ? AND member_id = ?", [(int)get('c'), $id]);
if (!$open && $convs) $open = $convs[0];
$msgs = [];
if ($open) {
    db_exec("UPDATE conversations SET member_unread = 0 WHERE id = ?", [(int)$open['id']]);
    $msgs = db_all("SELECT * FROM chat_messages WHERE conversation_id = ? ORDER BY id", [(int)$open['id']]);
}

$pageTitle = 'Messages';
$pageIcon = 'fa-regular fa-comments';
require '../includes/account_header.php';
?>
<?php if (!$convs): ?>
  <div class="panel"><div class="empty"><i class="fa-regular fa-comments"></i><h3>No chats yet</h3><p>When a visitor starts a chat from your listing, their messages will appear here.</p></div></div>
<?php else: ?>
<div class="panel inbox">
  <div class="inbox-list">
    <?php foreach ($convs as $c): ?>
      <a class="inbox-item <?= $open && $open['id'] == $c['id'] ? 'active' : '' ?>" href="?c=<?= $c['id'] ?>">
        <div class="avatar"><?= e(mb_strtoupper(mb_substr($c['visitor_name'], 0, 1))) ?></div>
        <div style="flex:1;min-width:0">
          <div style="display:flex;justify-content:space-between;gap:6px"><b><?= e($c['visitor_name']) ?></b><span class="muted small"><?= $c['last_message_at'] ? time_ago($c['last_message_at']) : '' ?></span></div>
          <p><?= e($c['last_body']) ?></p>
        </div>
        <?php if ($c['member_unread'] && (!$open || $open['id'] != $c['id'])): ?><span style="background:var(--danger);color:#fff;border-radius:999px;padding:0 8px;font-size:12px;height:20px;font-weight:700"><?= (int)$c['member_unread'] ?></span><?php endif; ?>
      </a>
    <?php endforeach; ?>
  </div>
  <div class="chat-pane">
    <div class="chat-head">
      <div class="avatar"><?= e(mb_strtoupper(mb_substr($open['visitor_name'], 0, 1))) ?></div>
      <div><b style="color:var(--ink)"><?= e($open['visitor_name']) ?></b><br><a class="small" href="mailto:<?= e($open['visitor_email']) ?>"><?= e($open['visitor_email']) ?></a></div>
      <a class="btn btn-sm btn-light" style="margin-left:auto" href="mailto:<?= e($open['visitor_email']) ?>"><i class="fa-regular fa-envelope"></i> Email</a>
    </div>
    <div class="chat-body" id="chatBody">
      <?php foreach ($msgs as $m): ?>
        <div class="bubble <?= $m['sender'] === 'member' ? 'me' : 'them' ?>" data-id="<?= $m['id'] ?>"><?= e($m['body']) ?><small><?= date('M d, h:i A', strtotime($m['created_at'])) ?></small></div>
      <?php endforeach; ?>
    </div>
    <form class="chat-form" id="chatForm">
      <textarea id="chatInput" placeholder="Type your reply... (Enter = send)" required></textarea>
      <button class="btn" type="submit"><i class="fa-solid fa-paper-plane"></i></button>
    </form>
  </div>
</div>
<script>
(function(){
  var cid = <?= (int)$open['id'] ?>, csrf = <?= json_encode(csrf_token()) ?>, api = <?= json_encode(url('chat.php')) ?>;
  var body = document.getElementById('chatBody'), input = document.getElementById('chatInput');
  function lastId(){ var b = body.querySelectorAll('.bubble'); return b.length ? +b[b.length-1].dataset.id : 0; }
  function esc(s){ var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
  function add(list){ list.forEach(function(m){ if (body.querySelector('[data-id="'+m.id+'"]')) return;
    body.insertAdjacentHTML('beforeend','<div class="bubble '+(m.sender==='member'?'me':'them')+'" data-id="'+m.id+'">'+esc(m.body)+'<small>'+m.time+'</small></div>'); });
    if (list.length) body.scrollTop = body.scrollHeight; }
  body.scrollTop = body.scrollHeight;
  document.getElementById('chatForm').addEventListener('submit', function(e){
    e.preventDefault(); var t = input.value.trim(); if (!t) return; input.value = '';
    var fd = new FormData(); fd.append('action','send'); fd.append('csrf',csrf); fd.append('conversation_id',cid); fd.append('message',t); fd.append('after',lastId());
    fetch(api,{method:'POST',body:fd,credentials:'same-origin'}).then(r=>r.json()).then(d=>{ if(d.messages) add(d.messages); else alert(d.error||'Error'); });
  });
  input.addEventListener('keydown', function(e){ if (e.key === 'Enter' && !e.shiftKey){ e.preventDefault(); document.getElementById('chatForm').requestSubmit(); } });
  setInterval(function(){ fetch(api+'?action=poll&conversation_id='+cid+'&after='+lastId(),{credentials:'same-origin'}).then(r=>r.json()).then(d=>{ if(d.messages) add(d.messages); }); }, 4000);
})();
</script>
<?php endif; ?>
<?php require '../includes/account_footer.php'; ?>
