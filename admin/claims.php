<?php
require '_init.php';

if (is_post()) {
    csrf_check();
    $c = db_one("SELECT c.*, p.company FROM claims c LEFT JOIN member_profiles p ON p.user_id = c.member_id WHERE c.id = ?", [(int)post('id')]);
    if ($c) {
        $action = post('action');
        if ($action === 'approved') {
            db_exec("UPDATE claims SET status = 'approved' WHERE id = ?", [(int)$c['id']]);
            db_exec("UPDATE member_profiles SET claimed = 1 WHERE user_id = ?", [(int)$c['member_id']]);
            if (post('transfer')) {
                // Listing ka login email claim karne wale ke email par
                if (!db_val("SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?", [strtolower($c['email']), (int)$c['member_id']])) {
                    db_exec("UPDATE users SET email = ?, name = ? WHERE id = ?", [strtolower($c['email']), $c['name'], (int)$c['member_id']]);
                }
            }
            send_email($c['email'], 'claim_approved', ['claimant' => $c['name'], 'company' => $c['company']]);
            flash('success', 'Claim approve ho gaya.');
        } elseif ($action === 'rejected') {
            db_exec("UPDATE claims SET status = 'rejected' WHERE id = ?", [(int)$c['id']]);
            flash('success', 'Claim reject ho gaya.');
        } elseif ($action === 'delete') {
            db_exec("DELETE FROM claims WHERE id = ?", [(int)$c['id']]);
            flash('success', 'Claim delete ho gaya.');
        }
    }
    redirect('admin/claims.php?status=' . urlencode(get('status', 'pending')));
}

$status = in_array(get('status'), ['pending', 'approved', 'rejected', 'all'], true) ? get('status') : 'pending';
$claims = db_all("SELECT c.*, p.company, p.slug, p.logo FROM claims c LEFT JOIN member_profiles p ON p.user_id = c.member_id"
    . ($status !== 'all' ? " WHERE c.status = ?" : "") . " ORDER BY c.id DESC", $status !== 'all' ? [$status] : []);

$pageTitle = 'Claim Requests';
require '../includes/dash_header.php';
?>
<div class="tabs">
  <?php foreach (['pending', 'approved', 'rejected', 'all'] as $s): ?><a class="<?= $status === $s ? 'active' : '' ?>" href="?status=<?= $s ?>"><?= ucfirst($s) ?></a><?php endforeach; ?>
</div>
<?php if (!$claims): ?><div class="card empty"><i class="fa-solid fa-hand"></i><h3>No claim requests</h3></div><?php endif; ?>
<?php foreach ($claims as $c): ?>
  <div class="card">
    <div class="lead-head">
      <div class="cell-user"><img src="<?= img_url($c['logo']) ?>" alt=""><div><a href="<?= url('profile.php?slug=' . urlencode((string)$c['slug'])) ?>" target="_blank"><b><?= e($c['company']) ?></b></a><br><span class="muted small">Claimed <?= time_ago($c['created_at']) ?></span></div></div>
      <span class="status s-<?= e($c['status']) ?>" style="margin-left:auto"><?= e($c['status']) ?></span>
    </div>
    <dl class="kv">
      <dt>Name</dt><dd><?= e($c['name']) ?> <?= $c['role'] ? '(' . e($c['role']) . ')' : '' ?></dd>
      <dt>Email</dt><dd><a href="mailto:<?= e($c['email']) ?>"><?= e($c['email']) ?></a></dd>
      <dt>Phone</dt><dd><?= e($c['phone'] ?: '—') ?></dd>
      <dt>Message</dt><dd><?= nl2br(e($c['message'])) ?></dd>
    </dl>
    <form method="post" class="actions" style="margin-top:16px">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= $c['id'] ?>">
      <?php if ($c['status'] === 'pending'): ?>
        <label class="check" style="margin-right:10px !important"><input type="checkbox" name="transfer" value="1" checked> Login email claimant ko transfer karein</label>
        <button class="btn btn-sm btn-success" name="action" value="approved"><i class="fa-solid fa-check"></i> Approve</button>
        <button class="btn btn-sm btn-light" name="action" value="rejected"><i class="fa-solid fa-xmark"></i> Reject</button>
      <?php endif; ?>
      <button class="btn btn-sm btn-danger" name="action" value="delete" onclick="return confirm('Delete this claim?')"><i class="fa-solid fa-trash"></i></button>
    </form>
  </div>
<?php endforeach; ?>
<?php require '../includes/dash_footer.php'; ?>
