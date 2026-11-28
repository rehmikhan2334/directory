<?php
require '_init.php';

if (is_post()) {
    csrf_check();
    db_exec("DELETE FROM leads WHERE id = ?", [(int)post('id')]);
    flash('success', 'Lead delete ho gayi.');
    redirect('admin/leads.php');
}

$perPage = 25;
$page = max(1, (int)get('page', 1));
$total = (int)db_val("SELECT COUNT(*) FROM leads");
$leads = db_all("SELECT l.*, c.name AS category, ci.name AS city,
                   (SELECT GROUP_CONCAT(p.company SEPARATOR ', ') FROM lead_matches lm JOIN member_profiles p ON p.user_id = lm.member_id WHERE lm.lead_id = l.id) AS sent_to
                 FROM leads l LEFT JOIN categories c ON c.id = l.category_id LEFT JOIN cities ci ON ci.id = l.city_id
                 ORDER BY l.id DESC LIMIT ? OFFSET ?", [$perPage, ($page - 1) * $perPage]);

$pageTitle = 'Leads';
require '../includes/dash_header.php';
?>
<div class="card table-wrap">
  <table class="table">
    <tr><th>Date</th><th>From</th><th>Type</th><th>Category / City</th><th>Message</th><th>Sent To</th><th></th></tr>
    <?php foreach ($leads as $l): ?>
      <tr>
        <td class="small"><?= date('M d, Y', strtotime($l['created_at'])) ?></td>
        <td><strong><?= e($l['name']) ?></strong><br><span class="muted small"><?= e($l['email']) ?> <?= e($l['phone']) ?></span></td>
        <td><?= $l['source'] === 'quote' ? 'Quote' : 'Profile' ?></td>
        <td><?= e($l['category']) ?><?= $l['city'] ? ' / ' . e($l['city']) : '' ?></td>
        <td><?= e(mb_strimwidth((string)$l['message'], 0, 80, '...')) ?></td>
        <td class="small"><?= e($l['sent_to'] ?: '— no match —') ?></td>
        <td><form method="post" onsubmit="return confirm('Delete lead?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $l['id'] ?>"><button class="btn btn-sm btn-danger"><i class="fa-solid fa-trash"></i></button></form></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$leads): ?><tr><td colspan="7" class="muted">Abhi koi lead nahi.</td></tr><?php endif; ?>
  </table>
  <?= paginate($total, $perPage, $page) ?>
</div>
<?php require '../includes/dash_footer.php'; ?>
