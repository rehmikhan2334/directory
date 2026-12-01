<?php
require '_init.php';

$edit = get('edit') ? db_one("SELECT * FROM plans WHERE id = ?", [(int)get('edit')]) : null;

if (is_post()) {
    csrf_check();
    if (post('action') === 'delete') {
        $pid = (int)post('id');
        if ($pid === free_plan_id()) {
            flash('error', 'The default free plan cannot be deleted.');
        } else {
            db_exec("UPDATE users SET plan_id = ? WHERE plan_id = ?", [free_plan_id(), $pid]);
            db_exec("DELETE FROM plans WHERE id = ?", [$pid]);
            flash('success', 'Plan deleted. Its members were moved to the free plan.');
        }
        redirect('admin/plans.php');
    }

    $cycle = in_array(post('billing_cycle'), ['free', 'monthly', 'yearly', 'one_time'], true) ? post('billing_cycle') : 'monthly';
    $price = max(0, (float)post('price'));
    if ($price == 0) $cycle = 'free';
    $vals = [post('name'), post('description'), $price, $cycle, (int)post('max_photos'), (int)post('max_categories'),
             (int)post('max_posts'), (int)post('search_priority'), post('featured') ? 1 : 0, post('show_contact') ? 1 : 0,
             post('receive_leads') ? 1 : 0, (int)post('sort_order'), post('status') === 'hidden' ? 'hidden' : 'active'];

    if (post('name') === '') {
        flash('error', 'Plan name is required.');
    } elseif ((int)post('id')) {
        db_exec("UPDATE plans SET name=?, description=?, price=?, billing_cycle=?, max_photos=?, max_categories=?, max_posts=?, search_priority=?, featured=?, show_contact=?, receive_leads=?, sort_order=?, status=? WHERE id=?",
            array_merge($vals, [(int)post('id')]));
        $planId = (int)post('id');
        flash('success', 'Plan updated.');
    } else {
        $planId = db_exec("INSERT INTO plans (name, description, price, billing_cycle, max_photos, max_categories, max_posts, search_priority, featured, show_contact, receive_leads, sort_order, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)", $vals);
        flash('success', 'Plan created.');
    }
    if (!empty($planId)) {
        db_exec("UPDATE plans SET allow_chat = ?, allow_social = ?, allow_map = ? WHERE id = ?",
            [post('allow_chat') ? 1 : 0, post('allow_social') ? 1 : 0, post('allow_map') ? 1 : 0, $planId]);
    }
    redirect('admin/plans.php');
}

$plans = db_all("SELECT pl.*, (SELECT COUNT(*) FROM users u WHERE u.plan_id = pl.id AND u.role='member') AS members FROM plans pl ORDER BY sort_order, price");
$f = $edit ?: ['max_photos' => 5, 'max_categories' => 2, 'max_posts' => 5, 'search_priority' => 0, 'show_contact' => 1, 'receive_leads' => 1, 'sort_order' => count($plans) + 1];

$pageTitle = 'Membership Plans';
require '../includes/dash_header.php';
?>
<div class="card table-wrap">
  <table class="table">
    <tr><th>Plan</th><th>Price</th><th>Photos</th><th>Categories</th><th>Posts</th><th>Priority</th><th>Featured</th><th>Members</th><th>Status</th><th></th></tr>
    <?php foreach ($plans as $p): ?>
      <tr>
        <td><strong><?= e($p['name']) ?></strong></td>
        <td><?= $p['price'] > 0 ? money($p['price']) . ' ' . e(plan_cycle_label($p['billing_cycle'])) : 'Free' ?></td>
        <td><?= (int)$p['max_photos'] ?></td><td><?= (int)$p['max_categories'] ?></td><td><?= (int)$p['max_posts'] ?></td>
        <td><?= (int)$p['search_priority'] ?></td><td><?= $p['featured'] ? 'Yes' : 'No' ?></td>
        <td><a href="members.php?plan=<?= $p['id'] ?>"><?= (int)$p['members'] ?></a></td>
        <td><span class="status s-<?= e($p['status']) ?>"><?= e($p['status']) ?></span></td>
        <td class="actions">
          <a class="btn btn-sm btn-light" href="?edit=<?= $p['id'] ?>"><i class="fa-solid fa-pen"></i></a>
          <form method="post" onsubmit="return confirm('Delete this plan?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="btn btn-sm btn-danger"><i class="fa-solid fa-trash"></i></button></form>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>

<div class="card">
  <h2><?= $edit ? 'Edit Plan: ' . e($edit['name']) : 'Add New Plan' ?></h2>
  <form method="post" class="form">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)($f['id'] ?? 0) ?>">
    <div class="form-row">
      <div><label>Name</label><input type="text" name="name" value="<?= e($f['name'] ?? '') ?>" required></div>
      <div><label>Price</label><input type="number" step="0.01" min="0" name="price" value="<?= e($f['price'] ?? '0') ?>"></div>
      <div><label>Billing</label>
        <select name="billing_cycle"><?php foreach (['free' => 'Free', 'monthly' => 'Monthly', 'yearly' => 'Yearly', 'one_time' => 'One Time'] as $k => $l): ?><option value="<?= $k ?>" <?= ($f['billing_cycle'] ?? 'monthly') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
      </div>
    </div>
    <label>Description</label><input type="text" name="description" value="<?= e($f['description'] ?? '') ?>">
    <div class="form-row">
      <div><label>Max Photos</label><input type="number" min="0" name="max_photos" value="<?= (int)$f['max_photos'] ?>"></div>
      <div><label>Max Categories</label><input type="number" min="0" name="max_categories" value="<?= (int)$f['max_categories'] ?>"></div>
      <div><label>Max Posts</label><input type="number" min="0" name="max_posts" value="<?= (int)$f['max_posts'] ?>"></div>
      <div><label>Search Priority</label><input type="number" name="search_priority" value="<?= (int)$f['search_priority'] ?>"></div>
      <div><label>Sort Order</label><input type="number" name="sort_order" value="<?= (int)$f['sort_order'] ?>"></div>
    </div>
    <div class="checks">
      <label class="check"><input type="checkbox" name="featured" value="1" <?= !empty($f['featured']) ? 'checked' : '' ?>> Featured listing (top of search results)</label>
      <label class="check"><input type="checkbox" name="show_contact" value="1" <?= !empty($f['show_contact']) ? 'checked' : '' ?>> Show phone & website</label>
      <label class="check"><input type="checkbox" name="receive_leads" value="1" <?= !empty($f['receive_leads']) ? 'checked' : '' ?>> Receive quote leads</label>
      <label class="check"><input type="checkbox" name="allow_chat" value="1" <?= !isset($f['allow_chat']) || !empty($f['allow_chat']) ? 'checked' : '' ?>> Live chat with patients</label>
      <label class="check"><input type="checkbox" name="allow_social" value="1" <?= !isset($f['allow_social']) || !empty($f['allow_social']) ? 'checked' : '' ?>> Social media links on listing</label>
      <label class="check"><input type="checkbox" name="allow_map" value="1" <?= !isset($f['allow_map']) || !empty($f['allow_map']) ? 'checked' : '' ?>> Map location pin on listing</label>
      <label class="check"><input type="checkbox" name="status" value="hidden" <?= ($f['status'] ?? '') === 'hidden' ? 'checked' : '' ?>> Hidden (not shown on the sign-up page)</label>
    </div>
    <button class="btn" type="submit"><?= $edit ? 'Update Plan' : 'Add Plan' ?></button>
    <?php if ($edit): ?><a class="btn btn-light" href="plans.php">Cancel</a><?php endif; ?>
  </form>
</div>
<?php require '../includes/dash_footer.php'; ?>
