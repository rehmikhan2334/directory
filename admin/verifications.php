<?php
// Provider verification requests
require '_init.php';
if (is_post()) {
    csrf_check();
    $r = db_one("SELECT v.*, p.company FROM verification_requests v LEFT JOIN member_profiles p ON p.user_id = v.member_id WHERE v.id = ?", [(int)post('id')]);
    if ($r && in_array(post('action'), ['approved', 'rejected'], true)) {
        $ok = post('action') === 'approved';
        db_exec("UPDATE verification_requests SET status = ?, admin_note = ?, reviewed_at = NOW() WHERE id = ?", [post('action'), mb_substr(post('note'), 0, 500), (int)$r['id']]);
        db_exec("UPDATE member_profiles SET verified = ? WHERE user_id = ?", [$ok ? 1 : 0, (int)$r['member_id']]);
        notify($r['member_id'], $ok ? 'Your listing is now verified' : 'Verification request not approved', $ok ? 'The verified badge is now visible on your profile.' : (post('note') ?: 'Please check your details and try again.'), 'account/verify.php', $ok ? 'fa-solid fa-circle-check' : 'fa-solid fa-circle-xmark');
        log_activity($ok ? 'Verification approved' : 'Verification rejected', ($r['company'] ?? '') . ' #' . $r['member_id']);
        flash('success', 'Request ' . post('action') . '.');
    }
    redirect('admin/verifications.php?status=' . urlencode(get('status')));
}
$status = in_array(get('status'), ['pending', 'approved', 'rejected'], true) ? get('status') : 'pending';
$rows = db_all("SELECT v.*, p.company, p.slug, u.email FROM verification_requests v JOIN users u ON u.id = v.member_id LEFT JOIN member_profiles p ON p.user_id = v.member_id WHERE v.status = ? ORDER BY v.id DESC", [$status]);
$pageTitle = 'Verification Requests';
require '../includes/dash_header.php';
?>
<div class="tabs"><?php foreach (['pending', 'approved', 'rejected'] as $s): ?><a class="<?= $status === $s ? 'active' : '' ?>" href="?status=<?= $s ?>"><?= ucfirst($s) ?> (<?= (int)db_val("SELECT COUNT(*) FROM verification_requests WHERE status = ?", [$s]) ?>)</a><?php endforeach; ?></div>
<div class="alert alert-info">Check each licence on the issuing state board's public look-up before approving. Approving turns on the public "Verified" badge.</div>
<?php foreach ($rows as $r): ?>
  <div class="card">
    <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
      <div><h3 style="margin:0"><a target="_blank" href="<?= url('profile.php?slug=' . urlencode((string)$r['slug'])) ?>"><?= e($r['company']) ?></a></h3><span class="muted small"><?= e($r['email']) ?> · <?= time_ago($r['created_at']) ?></span></div>
      <span class="status s-<?= e($r['status']) ?>"><?= e($r['status']) ?></span>
    </div>
    <ul class="acct-list" style="margin:14px 0">
      <li>Clinician: <b><?= e($r['clinician_name']) ?></b></li>
      <li>Licence: <b><?= e($r['licence_type']) ?> #<?= e($r['licence_number']) ?></b> <?= $r['licence_state'] ? '· ' . e($r['licence_state']) : '' ?></li>
      <?php if ($r['lookup_url']): ?><li>Look-up: <a href="<?= e($r['lookup_url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($r['lookup_url']) ?></a></li><?php endif; ?>
      <?php if ($r['notes']): ?><li>Notes: <?= nl2br(e($r['notes'])) ?></li><?php endif; ?>
      <?php if ($r['admin_note']): ?><li>Admin note: <?= e($r['admin_note']) ?></li><?php endif; ?>
    </ul>
    <?php if ($r['status'] === 'pending'): ?>
    <form method="post" class="form" style="display:flex;gap:8px;flex-wrap:wrap;align-items:end">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
      <div style="flex:1;min-width:220px"><label>Note to provider (optional)</label><input type="text" name="note"></div>
      <button class="btn" name="action" value="approved"><i class="fa-solid fa-check"></i> Approve &amp; verify</button>
      <button class="btn btn-danger" name="action" value="rejected">Reject</button>
    </form>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
<?php if (!$rows): ?><div class="card muted">No <?= $status ?> requests.</div><?php endif; ?>
<?php require '../includes/dash_footer.php'; ?>
