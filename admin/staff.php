<?php
// Staff & Admins (sirf super admin)
require '_init.php';

$perms = staff_permissions();
$edit = get('edit') !== '' ? (get('edit') === 'new' ? [] : db_one("SELECT * FROM users WHERE id = ? AND role IN ('admin','staff')", [(int)get('edit')])) : null;

if (is_post()) {
    csrf_check();
    $sid = (int)post('id');
    if (post('action') === 'delete') {
        if ($sid === (int)$me['id']) {
            flash('error', 'Aap apna account delete nahi kar sakte.');
        } else {
            db_exec("DELETE FROM users WHERE id = ? AND role IN ('admin','staff')", [$sid]);
            flash('success', 'Account delete ho gaya.');
        }
        redirect('admin/staff.php');
    }
    $email = strtolower(post('email'));
    $role = post('role') === 'admin' ? 'admin' : 'staff';
    $chosen = array_values(array_intersect(array_keys($perms), $_POST['perms'] ?? []));
    $password = $_POST['password'] ?? '';
    $err = '';
    if (post('name') === '' || !valid_email($email)) $err = 'Naam aur sahi email zaroori hain.';
    elseif (db_val("SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?", [$email, $sid])) $err = 'Yeh email pehle se use ho rahi hai.';
    elseif (!$sid && strlen($password) < 8) $err = 'Naye account ke liye password kam az kam 8 characters.';
    elseif ($sid === (int)$me['id'] && $role !== 'admin') $err = 'Aap apna admin role nahi hata sakte.';
    if ($err) {
        flash('error', $err);
        redirect('admin/staff.php?edit=' . ($sid ?: 'new'));
    }
    $status = post('status') === 'suspended' ? 'suspended' : 'active';
    if ($sid) {
        db_exec("UPDATE users SET name=?, email=?, role=?, status=?, permissions=? WHERE id=?", [post('name'), $email, $role, $status, json_encode($chosen), $sid]);
        if ($password !== '') db_exec("UPDATE users SET password = ? WHERE id = ?", [password_hash($password, PASSWORD_DEFAULT), $sid]);
    } else {
        db_exec("INSERT INTO users (name, email, password, role, status, permissions) VALUES (?, ?, ?, ?, ?, ?)",
            [post('name'), $email, password_hash($password, PASSWORD_DEFAULT), $role, $status, json_encode($chosen)]);
    }
    flash('success', 'Account save ho gaya.');
    redirect('admin/staff.php');
}

$staff = db_all("SELECT * FROM users WHERE role IN ('admin','staff') ORDER BY role, name");
$pageTitle = 'Staff & Admins';
require '../includes/dash_header.php';
?>
<?php if ($edit === null): ?>
  <div class="card table-wrap">
    <div class="results-head"><h2>Team accounts</h2><a class="btn" href="?edit=new"><i class="fa-solid fa-user-plus"></i> Add Staff</a></div>
    <table class="table">
      <tr><th>Name</th><th>Role</th><th>Permissions</th><th>Status</th><th>Last login</th><th></th></tr>
      <?php foreach ($staff as $s): $sp = json_decode((string)$s['permissions'], true) ?: []; ?>
        <tr>
          <td><div class="cell-user"><div class="avatar"><?= e(mb_strtoupper(mb_substr($s['name'], 0, 1))) ?></div><div><b><?= e($s['name']) ?></b><br><span class="muted small"><?= e($s['email']) ?></span></div></div></td>
          <td><span class="status <?= $s['role'] === 'admin' ? 's-active' : '' ?>"><?= $s['role'] === 'admin' ? 'Super Admin' : 'Staff' ?></span></td>
          <td class="small"><?= $s['role'] === 'admin' ? 'Full access' : e(implode(', ', array_map(fn($p) => $perms[$p] ?? $p, $sp)) ?: 'None') ?></td>
          <td><span class="status s-<?= e($s['status']) ?>"><?= e($s['status']) ?></span></td>
          <td class="small"><?= $s['last_login'] ? time_ago($s['last_login']) : 'Never' ?></td>
          <td class="actions">
            <a class="btn btn-sm btn-light" href="?edit=<?= $s['id'] ?>"><i class="fa-solid fa-pen"></i></a>
            <?php if ($s['id'] != $me['id']): ?><form method="post" onsubmit="return confirm('Delete this account?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $s['id'] ?>"><button class="btn btn-sm btn-danger"><i class="fa-solid fa-trash"></i></button></form><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
<?php else: $f = $edit ?: ['role' => 'staff', 'status' => 'active', 'permissions' => '[]']; $fp = json_decode((string)$f['permissions'], true) ?: []; ?>
  <p><a href="staff.php">&larr; All staff</a></p>
  <div class="card narrow-card" style="max-width:760px">
    <form method="post" class="form">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($f['id'] ?? 0) ?>">
      <div class="form-row">
        <div><label>Name</label><input type="text" name="name" value="<?= e($f['name'] ?? '') ?>" required></div>
        <div><label>Email</label><input type="email" name="email" value="<?= e($f['email'] ?? '') ?>" required></div>
      </div>
      <div class="form-row">
        <div><label>Password <?= $edit ? '<span class="muted small">(khali = no change)</span>' : '' ?></label><input type="password" name="password" <?= $edit ? '' : 'required' ?>></div>
        <div><label>Role</label><select name="role" onchange="document.getElementById('permBox').style.display=this.value==='admin'?'none':''"><option value="staff">Staff (limited)</option><option value="admin" <?= $f['role'] === 'admin' ? 'selected' : '' ?>>Super Admin (full access)</option></select></div>
        <div><label>Status</label><select name="status"><option value="active">Active</option><option value="suspended" <?= $f['status'] === 'suspended' ? 'selected' : '' ?>>Suspended</option></select></div>
      </div>
      <div id="permBox" style="<?= $f['role'] === 'admin' ? 'display:none' : '' ?>">
        <label>Permissions <span class="muted small">(staff kya kya manage kar sakta hai)</span></label>
        <div class="checks">
          <?php foreach ($perms as $k => $l): ?><label class="check"><input type="checkbox" name="perms[]" value="<?= $k ?>" <?= in_array($k, $fp, true) ? 'checked' : '' ?>> <?= e($l) ?></label><?php endforeach; ?>
        </div>
      </div>
      <button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> Save Account</button>
    </form>
  </div>
<?php endif; ?>
<?php require '../includes/dash_footer.php'; ?>
