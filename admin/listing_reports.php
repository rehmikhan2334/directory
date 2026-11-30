<?php
// Listing reports from visitors
require '_init.php';
$reasons = ['inaccurate' => 'Inaccurate information', 'closed' => 'Closed or moved', 'credentials' => 'Credential concern', 'claims' => 'Misleading claims', 'spam' => 'Spam / fake', 'other' => 'Other'];
if (is_post()) {
    csrf_check();
    if (in_array(post('action'), ['resolved', 'dismissed', 'open'], true)) db_exec("UPDATE listing_reports SET status = ?, admin_note = ? WHERE id = ?", [post('action'), mb_substr(post('note'), 0, 500), (int)post('id')]);
    flash('success', 'Report updated.');
    redirect('admin/listing_reports.php?status=' . urlencode(get('status')));
}
$status = in_array(get('status'), ['open', 'resolved', 'dismissed'], true) ? get('status') : 'open';
$rows = db_all("SELECT r.*, p.company, p.slug FROM listing_reports r LEFT JOIN member_profiles p ON p.user_id = r.member_id WHERE r.status = ? ORDER BY r.id DESC LIMIT 300", [$status]);
$pageTitle = 'Listing Reports';
require '../includes/dash_header.php';
?>
<div class="tabs"><?php foreach (['open', 'resolved', 'dismissed'] as $s): ?><a class="<?= $status === $s ? 'active' : '' ?>" href="?status=<?= $s ?>"><?= ucfirst($s) ?> (<?= (int)db_val("SELECT COUNT(*) FROM listing_reports WHERE status = ?", [$s]) ?>)</a><?php endforeach; ?></div>
<div class="card table-wrap"><table class="table">
  <tr><th>Listing</th><th>Reason</th><th>Details</th><th>Reporter</th><th>Date</th><th></th></tr>
  <?php foreach ($rows as $r): ?>
    <tr><td><a target="_blank" href="<?= url('profile.php?slug=' . urlencode((string)$r['slug'])) ?>"><?= e($r['company']) ?></a><br><a class="small" href="member_edit.php?id=<?= (int)$r['member_id'] ?>">Edit listing</a></td>
      <td><?= e($reasons[$r['reason']] ?? $r['reason']) ?></td><td style="max-width:340px"><?= nl2br(e($r['details'])) ?></td><td class="small"><?= e($r['email']) ?></td><td class="small"><?= date('M j, Y', strtotime($r['created_at'])) ?></td>
      <td><form method="post" class="actions"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="text" name="note" placeholder="Note" value="<?= e($r['admin_note']) ?>" style="width:120px">
        <?php if ($r['status'] !== 'resolved'): ?><button class="btn btn-sm" name="action" value="resolved">Resolve</button><?php endif; ?>
        <?php if ($r['status'] === 'open'): ?><button class="btn btn-sm btn-light" name="action" value="dismissed">Dismiss</button><?php else: ?><button class="btn btn-sm btn-light" name="action" value="open">Reopen</button><?php endif; ?></form></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="6" class="muted">No <?= $status ?> reports.</td></tr><?php endif; ?>
</table></div>
<?php require '../includes/dash_footer.php'; ?>
