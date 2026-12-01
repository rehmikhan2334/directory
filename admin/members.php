<?php
require '_init.php';

if (is_post() && post('action') === 'bulk') {
    csrf_check();
    $ids = array_map('intval', $_POST['ids'] ?? []);
    $bulk = post('bulk_action');
    $n = 0;
    foreach ($ids as $bid) {
        if (in_array($bulk, ['active', 'pending', 'suspended'], true)) $n += (int)db_exec("UPDATE users SET status = ? WHERE id = ? AND role = 'member'", [$bulk, $bid]);
        elseif (str_starts_with($bulk, 'plan_')) $n += (int)db_exec("UPDATE users SET plan_id = ? WHERE id = ? AND role = 'member'", [(int)substr($bulk, 5), $bid]);
        elseif ($bulk === 'delete') $n += (int)db_exec("DELETE FROM users WHERE id = ? AND role = 'member'", [$bid]);
    }
    flash($ids && $bulk ? 'success' : 'error', $ids && $bulk ? count($ids) . ' members updated.' : 'Select members and an action.');
    redirect('admin/members.php?' . http_build_query(array_intersect_key($_GET, array_flip(['q', 'status', 'plan']))));
}

if (is_post()) {
    csrf_check();
    $uid = (int)post('id');
    $action = post('action');
    if (in_array($action, ['active', 'pending', 'suspended'], true)) {
        $before = db_one("SELECT u.*, p.company, p.slug FROM users u LEFT JOIN member_profiles p ON p.user_id = u.id WHERE u.id = ?", [$uid]);
        db_exec("UPDATE users SET status = ? WHERE id = ? AND role = 'member'", [$action, $uid]);
        if ($before && $action === 'active' && $before['status'] === 'pending') {
            send_email($before['email'], 'listing_approved', ['name' => $before['name'], 'company' => $before['company'], 'listing_url' => url('profile.php?slug=' . urlencode((string)$before['slug']))]);
        }
        flash('success', 'Member status updated.');
    } elseif ($action === 'delete') {
        foreach (db_all("SELECT file FROM member_photos WHERE user_id = ?", [$uid]) as $ph) delete_upload($ph['file']);
        delete_upload(db_val("SELECT logo FROM member_profiles WHERE user_id = ?", [$uid]));
        db_exec("DELETE FROM users WHERE id = ? AND role = 'member'", [$uid]);
        flash('success', 'Member deleted.');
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
if (get('plan') === 'paid') { $where[] = "u.plan_id IN (SELECT id FROM plans WHERE price > 0)"; }
elseif (get('plan') === 'free') { $where[] = "(u.plan_id IS NULL OR u.plan_id IN (SELECT id FROM plans WHERE price <= 0))"; }
elseif (get('plan') !== '') { $where[] = "u.plan_id = ?"; $params[] = (int)get('plan'); }
$whereSql = implode(' AND ', $where);

$perPage = 20;
$page = max(1, (int)get('page', 1));
$total = (int)db_val("SELECT COUNT(*) FROM users u LEFT JOIN member_profiles p ON p.user_id = u.id WHERE $whereSql", $params);
$members = db_all("SELECT u.*, p.company, p.slug, p.logo, pl.name AS plan_name FROM users u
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
      <option value="paid" <?= get('plan') === 'paid' ? 'selected' : '' ?>>All paid plans</option>
      <option value="free" <?= get('plan') === 'free' ? 'selected' : '' ?>>Free plan only</option>
      <?php foreach ($plans as $p): ?><option value="<?= $p['id'] ?>" <?= get('plan') === (string)$p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Filter</button>
    <a class="btn btn-light" href="member_edit.php">+ Add Member</a>
    <a class="btn btn-light" href="import.php"><i class="fa-solid fa-file-import"></i> Import CSV</a>
    <a class="btn btn-light" href="?export=csv"><i class="fa-solid fa-file-export"></i> Export</a>
  </form>
</div>

<form method="post" id="bulkForm"><?= csrf_field() ?><input type="hidden" name="action" value="bulk"></form>
<div class="card table-wrap">
  <div class="results-head">
    <p class="muted" style="margin:0"><?= $total ?> members</p>
    <div class="actions">
      <select name="bulk_action" form="bulkForm" style="padding:8px 10px;border:1px solid var(--border);border-radius:8px;font-family:inherit">
        <option value="">Bulk action...</option>
        <option value="active">Approve / Activate</option>
        <option value="suspended">Suspend</option>
        <option value="pending">Set Pending</option>
        <?php foreach ($plans as $p): ?><option value="plan_<?= $p['id'] ?>">Change plan → <?= e($p['name']) ?></option><?php endforeach; ?>
        <option value="delete">Delete</option>
      </select>
      <button class="btn btn-sm" form="bulkForm" onclick="return confirm('Apply this action to the selected members?')">Apply</button>
    </div>
  </div>
  <table class="table">
    <tr><th><input type="checkbox" onclick="document.querySelectorAll('.bulk-cb').forEach(c=>c.checked=this.checked)"></th><th>ID</th><th>Name / Email</th><th>Company</th><th>Plan</th><th>Status</th><th>Actions</th></tr>
    <?php foreach ($members as $m): ?>
      <tr>
        <td><input type="checkbox" class="bulk-cb" name="ids[]" value="<?= $m['id'] ?>" form="bulkForm"></td>
        <td><?= $m['id'] ?></td>
        <td><div class="cell-user"><img src="<?= img_url($m['logo']) ?>" alt=""><div><strong><?= e($m['name']) ?></strong><br><span class="muted small"><?= e($m['email']) ?></span></div></div></td>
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
