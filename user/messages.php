<?php
// Patient chats with providers
require '_init.php';
$id = (int)$me['id'];
$convs = db_all("SELECT c.*, p.company, p.slug, p.logo,
                   (SELECT body FROM chat_messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_body
                 FROM conversations c JOIN member_profiles p ON p.user_id = c.member_id
                 WHERE c.client_id = ? ORDER BY c.last_message_at DESC", [$id]);
$active = null;
if ($convs) {
    $want = (int)get('c');
    foreach ($convs as $cv) if ((int)$cv['id'] === $want) $active = $cv;
    $active = $active ?: $convs[0];
    db_exec("UPDATE conversations SET visitor_unread = 0 WHERE id = ? AND client_id = ?", [(int)$active['id'], $id]);
}
$msgs = $active ? db_all("SELECT * FROM chat_messages WHERE conversation_id = ? ORDER BY id", [(int)$active['id']]) : [];
$pageTitle = 'My Chats';
$pageIcon = 'fa-regular fa-comments';
require '../includes/user_header.php';
?>
<?php if (!$convs): ?>
  <div class="card empty-state" style="text-align:center;padding:40px 20px">
    <i class="fa-regular fa-comments" style="font-size:36px;color:var(--teal)"></i>
    <h3>No chats yet</h3>
    <p class="muted">Open any provider's listing and press <b>Chat with us</b> to start a conversation. Your chats will appear here.</p>
    <a class="btn" href="<?= url('search.php') ?>">Find a provider</a>
  </div>
<?php else: ?>
<div class="pc-wrap">
  <aside class="pc-list">
    <?php foreach ($convs as $cv): ?>
      <a href="?c=<?= (int)$cv['id'] ?>" class="pc-item<?= (int)$cv['id'] === (int)$active['id'] ? ' on' : '' ?>">
        <img src="<?= img_url($cv['logo']) ?>" alt="">
        <span><b><?= e($cv['company']) ?></b><small><?= e(mb_strimwidth((string)$cv['last_body'], 0, 48, '…')) ?></small></span>
        <?php if ($cv['visitor_unread'] && (int)$cv['id'] !== (int)$active['id']): ?><em><?= (int)$cv['visitor_unread'] ?></em><?php endif; ?>
      </a>
    <?php endforeach; ?>
  </aside>
  <section class="pc-thread">
    <div class="pc-head">
      <img src="<?= img_url($active['logo']) ?>" alt="">
      <div><b><?= e($active['company']) ?></b><a href="<?= url('profile.php?slug=' . urlencode($active['slug'])) ?>">View listing</a></div>
    </div>
    <div class="chat-body" id="pcBody">
      <?php foreach ($msgs as $mm): ?>
        <div class="bubble <?= $mm['sender'] === 'visitor' ? 'me' : 'them' ?>" data-id="<?= (int)$mm['id'] ?>"><?= e($mm['body']) ?><small><?= date('M d, h:i A', strtotime($mm['created_at'])) ?></small></div>
      <?php endforeach; ?>
    </div>
    <div class="cw-err" id="pcErr"></div>
    <form class="chat-form" id="pcForm"><textarea id="pcInput" rows="1" placeholder="Type your message…" aria-label="Message"></textarea><button class="btn" type="submit" aria-label="Send"><i class="fa-solid fa-paper-plane"></i></button></form>
  </section>
</div>
<script>
(function(){
  var API = <?= json_encode(url('chat.php')) ?>, CID = <?= (int)$active['id'] ?>, CSRF = <?= json_encode(csrf_token()) ?>;
  var body = document.getElementById('pcBody'), input = document.getElementById('pcInput'), err = document.getElementById('pcErr');
  body.scrollTop = body.scrollHeight;
  function esc(s){ var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
  function lastId(){ var b = body.querySelectorAll('.bubble[data-id]'); return b.length ? +b[b.length - 1].dataset.id : 0; }
  function add(list){ list.forEach(function(m){ if (body.querySelector('[data-id="' + m.id + '"]')) return;
    body.insertAdjacentHTML('beforeend', '<div class="bubble ' + (m.sender === 'visitor' ? 'me' : 'them') + '" data-id="' + m.id + '">' + esc(m.body) + '<small>' + m.time + '</small></div>'); });
    if (list.length) body.scrollTop = body.scrollHeight; }
  setInterval(function(){ fetch(API + '?action=poll&conversation_id=' + CID + '&after=' + lastId(), {credentials: 'same-origin'}).then(function(r){ return r.json(); }).then(function(d){ if (d.messages) add(d.messages); }).catch(function(){}); }, 4000);
  function send(){
    var t = input.value.trim(); if (!t) return; input.value = ''; err.textContent = '';
    var fd = new FormData(); fd.append('action', 'send'); fd.append('conversation_id', CID); fd.append('message', t); fd.append('after', lastId()); fd.append('csrf', CSRF);
    fetch(API, {method: 'POST', body: fd, credentials: 'same-origin'}).then(function(r){ return r.json(); }).then(function(d){ if (d.error) { err.textContent = d.error; input.value = t; } else add(d.messages || []); });
  }
  document.getElementById('pcForm').addEventListener('submit', function(e){ e.preventDefault(); send(); });
  input.addEventListener('keydown', function(e){ if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); send(); } });
})();
</script>
<?php endif; ?>
<?php require '../includes/account_footer.php'; ?>
