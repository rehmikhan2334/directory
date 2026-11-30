<?php
require '_init.php';

$edit = get('edit') ? db_one("SELECT * FROM discount_codes WHERE id = ?", [(int)get('edit')]) : null;

if (is_post()) {
    csrf_check();
    if (post('action') === 'delete') {
        db_exec("DELETE FROM discount_codes WHERE id = ?", [(int)post('id')]);
        flash('success', 'Discount code delete ho gaya.');
        redirect('admin/discounts.php');
    }
    $code = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', post('code')));
    $did = (int)post('id');
    $vals = [$code, post('type') === 'fixed' ? 'fixed' : 'percent', max(0, (float)post('value')), ((int)post('plan_id')) ?: null,
             max(0, (int)post('max_uses')), post('expires_at') ?: null, post('status') === 'inactive' ? 'inactive' : 'active'];
    if ($code === '' || (float)post('value') <= 0) {
        flash('error', 'Code aur value zaroori hain.');
    } elseif (db_val("SELECT COUNT(*) FROM discount_codes WHERE code = ? AND id <> ?", [$code, $did])) {
        flash('error', 'Yeh code pehle se maujood hai.');
    } elseif ($did) {
        db_exec("UPDATE discount_codes SET code=?, type=?, value=?, plan_id=?, max_uses=?, expires_at=?, status=? WHERE id=?", array_merge($vals, [$did]));
        flash('success', 'Discount code update ho gaya.');
    } else {
        db_exec("INSERT INTO discount_codes (code, type, value, plan_id, max_uses, expires_at, status) VALUES (?,?,?,?,?,?,?)", $vals);
        flash('success', 'Discount code ban gaya.');
    }
    redirect('admin/discounts.php');
}

$codes = db_all("SELECT d.*, p.name AS plan_name FROM discount_codes d LEFT JOIN plans p ON p.id = d.plan_id ORDER BY d.id DESC");
$plans = db_all("SELECT id, name FROM plans WHERE price > 0 ORDER BY sort_order");
$f = $edit ?: ['type' => 'percent', 'status' => 'active'];

$pageTitle = 'Discount Codes';
require '../includes/dash_header.php';
?>
<div class="grid grid-2-1">
  <div class="card table-wrap">
    <table class="table">
      <tr><th>Code</th><th>Discount</th><th>Plan</th><th>Used</th><th>Expires</th><th>Status</th><th></th></tr>
      <?php foreach ($codes as $d): $expired = $d['expires_at'] && $d['expires_at'] < date('Y-m-d'); ?>
        <tr>
          <td><code style="font-weight:700;color:var(--primary)"><?= e($d['code']) ?></code></td>
          <td><?= $d['type'] === 'percent' ? (float)$d['value'] . '%' : money($d['value']) ?></td>
          <td><?= e($d['plan_name'] ?: 'All plans') ?></td>
          <td><?= (int)$d['used'] ?><?= $d['max_uses'] ? ' / ' . (int)$d['max_uses'] : '' ?></td>
          <td class="small"><?= $d['expires_at'] ? e($d['expires_at']) : 'Never' ?><?= $expired ? ' <span class="status s-cancelled">expired</span>' : '' ?></td>
          <td><span class="status s-<?= $d['status'] === 'active' ? 'active' : 'hidden' ?>"><?= e($d['status']) ?></span></td>
          <td class="actions">
            <a class="btn btn-sm btn-light" href="?edit=<?= $d['id'] ?>"><i class="fa-solid fa-pen"></i></a>
            <form method="post" onsubmit="return confirm('Delete code?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $d['id'] ?>"><button class="btn btn-sm btn-danger"><i class="fa-solid fa-trash"></i></button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$codes): ?><tr><td colspan="7" class="muted">Abhi koi discount code nahi.</td></tr><?php endif; ?>
    </table>
  </div>
  <div class="card">
    <h2 class="card-title"><i class="fa-solid fa-ticket"></i> <?= $edit ? 'Edit Code' : 'New Discount Code' ?></h2>
    <form method="post" class="form">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($f['id'] ?? 0) ?>">
      <label>Code</label><input type="text" name="code" value="<?= e($f['code'] ?? '') ?>" placeholder="SUMMER25" required style="text-transform:uppercase">
      <div class="form-row">
        <div><label>Type</label><select name="type"><option value="percent">Percent %</option><option value="fixed" <?= $f['type'] === 'fixed' ? 'selected' : '' ?>>Fixed amount</option></select></div>
        <div><label>Value</label><input type="number" step="0.01" min="0" name="value" value="<?= e($f['value'] ?? '') ?>" required></div>
      </div>
      <label>Plan</label>
      <select name="plan_id"><option value="">All paid plans</option><?php foreach ($plans as $p): ?><option value="<?= $p['id'] ?>" <?= ($f['plan_id'] ?? '') == $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?></select>
      <div class="form-row">
        <div><label>Max uses <span class="muted small">(0 = unlimited)</span></label><input type="number" min="0" name="max_uses" value="<?= (int)($f['max_uses'] ?? 0) ?>"></div>
        <div><label>Expires on</label><input type="date" name="expires_at" value="<?= e($f['expires_at'] ?? '') ?>"></div>
      </div>
      <label>Status</label><select name="status"><option value="active">Active</option><option value="inactive" <?= $f['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option></select>
      <button class="btn" type="submit"><?= $edit ? 'Update Code' : 'Create Code' ?></button>
      <?php if ($edit): ?><a class="btn btn-light" href="discounts.php">Cancel</a><?php endif; ?>
    </form>
  </div>
</div>
<?php require '../includes/dash_footer.php'; ?>
