<?php
// Patients / site users (role = user)
require '_init.php';
if (is_post()) {
    csrf_check();
    $uid = (int)post('id');
    $u = db_one("SELECT * FROM users WHERE id = ? AND role = 'user'", [$uid]);
    if ($u && post('action') === 'delete') {
        delete_account($uid);
        log_activity('User deleted', $u['email']);
        flash('success', 'User deleted.');
    } elseif ($u && in_array(post('action'), ['suspend', 'activate'], true)) {
        db_exec("UPDATE users SET status = ? WHERE id = ?", [post('action') === 'suspend' ? 'suspended' : 'active', $uid]);
        flash('success', 'User ' . (post('action') === 'suspend' ? 'suspended' : 'activated') . '.');
    } elseif ($u && post('action') === 'verify') {
        db_exec("UPDATE users SET email_verified_at = NOW(), verify_token = '' WHERE id = ?", [$uid]);
        flash('success', 'Email marked as verified.');
    }
    redirect('admin/users.php?q=' . urlencode(get('q')));
}
$q = get('q');
$params = [];
$where = "u.role = 'user'";
if ($q !== '') { $where .= " AND (u.name LIKE ? OR u.email LIKE ?)"; $params = ["%$q%", "%$q%"]; }
$rows = db_all("SELECT u.*, (SELECT COUNT(*) FROM reviews r WHERE r.user_id = u.id) AS reviews, (SELECT COUNT(*) FROM leads l WHERE l.user_id = u.id) AS enquiries,
                (SELECT COUNT(*) FROM favorites f WHERE f.user_id = u.id) AS saved FROM users u WHERE $where ORDER BY u.id DESC LIMIT 500", $params);
$pageTitle = 'Users (patients)';
require '../includes/dash_header.php';
?>
<form class="toolbar" method="get"><input type="text" name="q" value="<?= e($q) ?>" placeholder="Search name or email"><button class="btn btn-sm">Search</button></form>
<div class="card table-wrap">
  <table class="table">
    <tr><th>Name</th><th>Email</th><th>Joined</th><th>Saved</th><th>Reviews</th><th>Enquiries</th><th>Status</th><th></th></tr>
    <?php foreach ($rows as $u): ?>
      <tr>
        <td><?= e($u['name']) ?></td>
        <td><?= e($u['email']) ?><?= $u['email_verified_at'] ? '' : ' <span class="status s-pending">unverified</span>' ?></td>
        <td><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
        <td><?= (int)$u['saved'] ?></td><td><?= (int)$u['reviews'] ?></td><td><?= (int)$u['enquiries'] ?></td>
        <td><span class="status s-<?= e($u['status']) ?>"><?= e($u['status']) ?></span></td>
        <td class="actions">
          <?php if (!$u['email_verified_at']): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="btn btn-sm btn-light" name="action" value="verify" title="Mark email verified"><i class="fa-solid fa-envelope-circle-check"></i></button></form><?php endif; ?>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="btn btn-sm btn-light" name="action" value="<?= $u['status'] === 'suspended' ? 'activate' : 'suspend' ?>"><?= $u['status'] === 'suspended' ? 'Activate' : 'Suspend' ?></button></form>
          <form method="post" onsubmit="return confirm('Delete this user and their personal data?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="btn btn-sm btn-danger" name="action" value="delete"><i class="fa-solid fa-trash"></i></button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="8" class="muted">No users yet.</td></tr><?php endif; ?>
  </table>
</div>
<?php require '../includes/dash_footer.php'; ?>
