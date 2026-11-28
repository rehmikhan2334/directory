<?php
require '_init.php';

if (is_post()) {
    csrf_check();
    $uid = (int)post('id');
    $action = post('action');
    if (in_array($action, ['active', 'pending', 'suspended'], true)) {
        db_exec("UPDATE users SET status = ? WHERE id = ? AND role = 'member'", [$action, $uid]);
        flash('success', 'Member status update ho gaya.');
    } elseif ($action === 'delete') {
        foreach (db_all("SELECT file FROM member_photos WHERE user_id = ?", [$uid]) as $ph) delete_upload($ph['file']);
        delete_upload(db_val("SELECT logo FROM member_profiles WHERE user_id = ?", [$uid]));
        db_exec("DELETE FROM users WHERE id = ? AND role = 'member'", [$uid]);
        flash('success', 'Member delete ho gaya.');
    }
    redirect('admin/members.php?' . http_build_query(array_intersect_key($_GET, array_flip(['q', 'status', 'plan']))));
}

// CSV export
if (get('export') === 'csv') {
    $rows = db_all("SELECT u.id, u.name, u.email, u.status, pl.name AS plan, p.company, p.phone, p.website, c.name AS city, u.created_at
                    FROM users u LEFT JOIN member_profiles p ON p.user_id = u.id LEFT JOIN plans pl ON pl.id = u.plan_id
                    LEFT JOIN cities c ON c.id = p.city_id WHERE u.role = 'member' ORDER BY u.id");
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="members-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'Name', 'Email', 'Status', 'Plan', 'Company', 'Phone', 'Website', 'City', 'Joined']);
    foreach ($rows as $r) fputcsv($out, $r);
    exit;
}

$where = ["u.role = 'member'"];
$params = [];
if (get('q') !== '') {
    $where[] = "(u.name LIKE ? OR u.email LIKE ? OR p.company LIKE ?)";
    $like = '%' . get('q') . '%';
    array_push($params, $like, $like, $like);
}
if (get('status') !== '') { $where[] = "u.status = ?"; $params[] = get('status'); }
if (get('plan') !== '') { $where[] = "u.plan_id = ?"; $params[] = (int)get('plan'); }
$whereSql = implode(' AND ', $where);

$perPage = 20;
$page = max(1, (int)get('page', 1));
$total = (int)db_val("SELECT COUNT(*) FROM users u LEFT JOIN member_profiles p ON p.user_id = u.id WHERE $whereSql", $params);
$members = db_all("SELECT u.*, p.company, p.slug, pl.name AS plan_name FROM users u
                   LEFT JOIN member_profiles p ON p.user_id = u.id LEFT JOIN plans pl ON pl.id = u.plan_id
                   WHERE $whereSql ORDER BY u.id DESC LIMIT ? OFFSET ?", array_merge($params, [$perPage, ($page - 1) * $perPage]));
$plans = db_all("SELECT id, name FROM plans ORDER BY sort_order");

$pageTitle = 'Members';
require '../includes/dash_header.php';
?>
<div class="card">
  <form method="get" class="filter-row">
    <input type="text" name="q" value="<?= e(get('q')) ?>" placeholder="Search name, email, company">
    <select name="status">
      <option value="">All Status</option>
      <?php foreach (['active', 'pending', 'suspended'] as $s): ?><option value="<?= $s ?>" <?= get('status') === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
    </select>
    <select name="plan">
      <option value="">All Plans</option>
      <?php foreach ($plans as $p): ?><option value="<?= $p['id'] ?>" <?= get('plan') == $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Filter</button>
    <a class="btn btn-light" href="member_edit.php">+ Add Member</a>
    <a class="btn btn-light" href="import.php"><i class="fa-solid fa-file-import"></i> Import CSV</a>
    <a class="btn btn-light" href="?export=csv"><i class="fa-solid fa-file-export"></i> Export</a>
  </form>
</div>

<div class="card table-wrap">
  <p class="muted"><?= $total ?> members</p>
  <table class="table">
    <tr><th>ID</th><th>Name / Email</th><th>Company</th><th>Plan</th><th>Status</th><th>Actions</th></tr>
    <?php foreach ($members as $m): ?>
      <tr>
        <td><?= $m['id'] ?></td>
        <td><strong><?= e($m['name']) ?></strong><br><span class="muted small"><?= e($m['email']) ?></span></td>
        <td><?php if ($m['slug']): ?><a target="_blank" href="<?= url('profile.php?slug=' . urlencode($m['slug'])) ?>"><?= e($m['company']) ?></a><?php endif; ?></td>
        <td><?= e($m['plan_name']) ?></td>
        <td><span class="status s-<?= e($m['status']) ?>"><?= e($m['status']) ?></span></td>
        <td class="actions">
          <a class="btn btn-sm btn-light" title="Edit" href="member_edit.php?id=<?= $m['id'] ?>"><i class="fa-solid fa-pen"></i></a>
          <a class="btn btn-sm btn-light" title="Login as member" href="impersonate.php?id=<?= $m['id'] ?>&csrf=<?= csrf_token() ?>"><i class="fa-solid fa-right-to-bracket"></i></a>
          <form method="post">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $m['id'] ?>">
            <?php if ($m['status'] !== 'active'): ?><button class="btn btn-sm" name="action" value="active" title="Approve"><i class="fa-solid fa-check"></i></button><?php endif; ?>
            <?php if ($m['status'] !== 'suspended'): ?><button class="btn btn-sm btn-light" name="action" value="suspended" title="Suspend"><i class="fa-solid fa-ban"></i></button><?php endif; ?>
            <button class="btn btn-sm btn-danger" name="action" value="delete" title="Delete" onclick="return confirm('Delete this member and all data?')"><i class="fa-solid fa-trash"></i></button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
  <?= paginate($total, $perPage, $page) ?>
</div>
<?php require '../includes/dash_footer.php'; ?>
