<?php
// Newsletter subscribers (+ CSV export)
require '_init.php';
if (get('export') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="subscribers-' . date('Y-m-d') . '.csv"');
    $o = fopen('php://output', 'w'); fputcsv($o, ['email', 'status', 'subscribed_at']);
    foreach (db_all("SELECT email, status, created_at FROM subscribers ORDER BY id") as $r) fputcsv($o, $r);
    exit;
}
if (is_post()) { csrf_check(); db_exec("DELETE FROM subscribers WHERE id = ?", [(int)post('id')]); flash('success', 'Subscriber removed.'); redirect('admin/subscribers.php'); }
$rows = db_all("SELECT * FROM subscribers ORDER BY id DESC LIMIT 1000");
$pageTitle = 'Newsletter Subscribers';
require '../includes/dash_header.php';
?>
<p><a class="btn btn-sm" href="?export=csv"><i class="fa-solid fa-file-csv"></i> Export CSV</a> <span class="muted small"><?= (int)db_val("SELECT COUNT(*) FROM subscribers WHERE status='active'") ?> active</span></p>
<div class="card table-wrap"><table class="table"><tr><th>Email</th><th>Status</th><th>Since</th><th></th></tr>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['email']) ?></td><td><span class="status s-<?= $r['status'] === 'active' ? 'active' : 'cancelled' ?>"><?= e($r['status']) ?></span></td><td class="small"><?= date('M j, Y', strtotime($r['created_at'])) ?></td>
  <td><form method="post" onsubmit="return confirm('Remove subscriber?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-danger"><i class="fa-solid fa-trash"></i></button></form></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="4" class="muted">No subscribers yet.</td></tr><?php endif; ?></table></div>
<?php require '../includes/dash_footer.php'; ?>
