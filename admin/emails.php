<?php
// Email Center: templates, bulk email (newsletter) aur email log
require '_init.php';

$tab = in_array(get('tab'), ['templates', 'send', 'log'], true) ? get('tab') : 'templates';

if (is_post()) {
    csrf_check();
    if (post('action') === 'template') {
        db_exec("UPDATE email_templates SET subject = ?, body = ? WHERE id = ?", [post('subject'), $_POST['body'] ?? '', (int)post('id')]);
        flash('success', 'Template save ho gaya.');
        redirect('admin/emails.php?tab=templates&edit=' . (int)post('id'));
    }
    if (post('action') === 'send') {
        $where = ["role = 'member'"];
        $params = [];
        if (post('status') !== '') { $where[] = "status = ?"; $params[] = post('status'); }
        if (post('plan_id') !== '') { $where[] = "plan_id = ?"; $params[] = (int)post('plan_id'); }
        $to = db_all("SELECT name, email FROM users WHERE " . implode(' AND ', $where), $params);
        if (post('subject') === '' || post('body') === '' || !$to) {
            flash('error', 'Subject, message aur kam az kam ek member zaroori hai.');
        } else {
            foreach ($to as $r) send_email($r['email'], 'custom', ['name' => $r['name']], post('subject'), post('body'));
            flash('success', count($to) . ' members ko email bhej di gayi.');
        }
        redirect('admin/emails.php?tab=log');
    }
    if (post('action') === 'clear_log') {
        db_exec("DELETE FROM email_log");
        flash('success', 'Email log clear ho gaya.');
        redirect('admin/emails.php?tab=log');
    }
}

$templates = db_all("SELECT * FROM email_templates ORDER BY id");
$editT = get('edit') ? db_one("SELECT * FROM email_templates WHERE id = ?", [(int)get('edit')]) : ($templates[0] ?? null);
$log = db_all("SELECT * FROM email_log ORDER BY id DESC LIMIT 200");
$plans = db_all("SELECT id, name FROM plans ORDER BY sort_order");

$pageTitle = 'Email Center';
require '../includes/dash_header.php';
?>
<?php if (setting('send_emails') !== '1'): ?>
  <div class="alert alert-info">Emails abhi sirf <b>log</b> ho rahi hain, bheji nahi ja rahin. Asli emails bhejne ke liye Settings &gt; Email mein "Send real emails" on karein (server par mail() kaam karna chahiye).</div>
<?php endif; ?>
<div class="tabs-nav">
  <a class="<?= $tab === 'templates' ? 'active' : '' ?>" href="?tab=templates"><i class="fa-solid fa-file-lines"></i> Templates</a>
  <a class="<?= $tab === 'send' ? 'active' : '' ?>" href="?tab=send"><i class="fa-solid fa-paper-plane"></i> Send to Members</a>
  <a class="<?= $tab === 'log' ? 'active' : '' ?>" href="?tab=log"><i class="fa-solid fa-list"></i> Email Log (<?= count($log) ?>)</a>
</div>

<?php if ($tab === 'templates'): ?>
  <div class="grid grid-2-1" style="grid-template-columns:1fr 2fr">
    <div class="card" style="padding:10px">
      <?php foreach ($templates as $t): ?>
        <a href="?tab=templates&edit=<?= $t['id'] ?>" class="row-item" style="padding:12px;border-radius:10px;color:inherit;<?= $editT && $editT['id'] == $t['id'] ? 'background:var(--primary-soft)' : '' ?>">
          <i class="fa-regular fa-envelope" style="color:var(--primary)"></i><div><b style="color:var(--ink)"><?= e($t['name']) ?></b><br><code class="small"><?= e($t['tkey']) ?></code></div>
        </a>
      <?php endforeach; ?>
    </div>
    <?php if ($editT): ?>
    <div class="card">
      <h2 class="card-title"><i class="fa-solid fa-pen"></i> <?= e($editT['name']) ?></h2>
      <form method="post" class="form">
        <?= csrf_field() ?><input type="hidden" name="action" value="template"><input type="hidden" name="id" value="<?= $editT['id'] ?>">
        <label>Subject</label><input type="text" name="subject" value="<?= e($editT['subject']) ?>">
        <label>Body</label><textarea name="body" rows="12"><?= e($editT['body']) ?></textarea>
        <p class="help">Variables: {name} {company} {site_name} {contact_email} {dashboard_url} {listing_url} {lead_name} {lead_email} {lead_phone} {lead_message} {plan} {amount} {rating} {reviewer} {comment} {claimant}</p>
        <button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> Save Template</button>
      </form>
    </div>
    <?php endif; ?>
  </div>

<?php elseif ($tab === 'send'): ?>
  <div class="card narrow-card" style="max-width:760px">
    <h2 class="card-title"><i class="fa-solid fa-bullhorn"></i> Email / newsletter to members</h2>
    <form method="post" class="form" onsubmit="return confirm('Selected members ko email bhejein?')">
      <?= csrf_field() ?><input type="hidden" name="action" value="send">
      <div class="form-row">
        <div><label>Member status</label><select name="status"><option value="">All</option><option value="active">Active</option><option value="pending">Pending</option></select></div>
        <div><label>Plan</label><select name="plan_id"><option value="">All plans</option><?php foreach ($plans as $p): ?><option value="<?= $p['id'] ?>"><?= e($p['name']) ?></option><?php endforeach; ?></select></div>
      </div>
      <label>Subject</label><input type="text" name="subject" required>
      <label>Message</label><textarea name="body" rows="10" required placeholder="Hi {name},&#10;&#10;..."></textarea>
      <p class="help">{name} har member ke naam se badal jayega.</p>
      <button class="btn" type="submit"><i class="fa-solid fa-paper-plane"></i> Send Email</button>
    </form>
  </div>

<?php else: ?>
  <div class="card table-wrap">
    <div class="results-head"><h2>Sent emails</h2>
      <form method="post" onsubmit="return confirm('Saara email log delete karein?')"><?= csrf_field() ?><input type="hidden" name="action" value="clear_log"><button class="btn btn-sm btn-light"><i class="fa-solid fa-broom"></i> Clear log</button></form>
    </div>
    <table class="table">
      <tr><th>To</th><th>Subject</th><th>Template</th><th>Status</th><th>Date</th></tr>
      <?php foreach ($log as $l): ?>
        <tr><td><?= e($l['to_email']) ?></td><td><?= e($l['subject']) ?></td><td><code class="small"><?= e($l['template']) ?></code></td>
          <td><span class="status s-<?= $l['status'] === 'failed' ? 'cancelled' : ($l['status'] === 'sent' ? 'paid' : 'pending') ?>"><?= e($l['status']) ?></span></td>
          <td class="small"><?= time_ago($l['created_at']) ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$log): ?><tr><td colspan="5" class="muted">Log khali hai.</td></tr><?php endif; ?>
    </table>
  </div>
<?php endif; ?>
<?php require '../includes/dash_footer.php'; ?>
