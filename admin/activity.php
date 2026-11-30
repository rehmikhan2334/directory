<?php
require '_init.php';

if (is_post() && post('action') === 'clear') {
    csrf_check();
    db_exec("DELETE FROM activity_log WHERE created_at < NOW() - INTERVAL 30 DAY");
    flash('success', '30 din se purana activity log delete ho gaya.');
    redirect('admin/activity.php');
}

$q = get('q');
$perPage = 50;
$page = max(1, (int)get('page', 1));
$where = $q !== '' ? "WHERE user_name LIKE ? OR action LIKE ? OR details LIKE ?" : '';
$params = $q !== '' ? array_fill(0, 3, '%' . $q . '%') : [];
$total = (int)db_val("SELECT COUNT(*) FROM activity_log $where", $params);
$rows = db_all("SELECT * FROM activity_log $where ORDER BY id DESC LIMIT ? OFFSET ?", array_merge($params, [$perPage, ($page - 1) * $perPage]));

$pageTitle = 'Activity Log';
require '../includes/dash_header.php';
?>
<div class="card table-wrap">
  <div class="results-head">
    <form method="get" class="filter-row" style="flex:1"><input type="text" name="q" value="<?= e($q) ?>" placeholder="Search user, action, details"><button class="btn">Search</button></form>
    <form method="post" onsubmit="return confirm('30 din se purana log delete karein?')"><?= csrf_field() ?><input type="hidden" name="action" value="clear"><button class="btn btn-light"><i class="fa-solid fa-broom"></i> Clear old</button></form>
  </div>
  <table class="table">
    <tr><th>When</th><th>User</th><th>Action</th><th>Details</th><th>IP</th></tr>
    <?php foreach ($rows as $r): ?>
      <tr><td class="small" title="<?= e($r['created_at']) ?>"><?= time_ago($r['created_at']) ?></td><td><b><?= e($r['user_name']) ?></b></td><td><?= e($r['action']) ?></td><td class="small"><?= e($r['details']) ?></td><td class="small muted"><?= e($r['ip']) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="5" class="muted">Koi activity nahi.</td></tr><?php endif; ?>
  </table>
  <?= paginate($total, $perPage, $page) ?>
</div>
<?php require '../includes/dash_footer.php'; ?>
