<?php
require '_init.php';

$edit = get('edit') ? db_one("SELECT * FROM cities WHERE id = ?", [(int)get('edit')]) : null;

if (is_post()) {
    csrf_check();
    if (post('action') === 'delete') {
        db_exec("DELETE FROM cities WHERE id = ?", [(int)post('id')]);
        flash('success', 'Location delete ho gayi.');
        redirect('admin/cities.php');
    }
    $name = post('name');
    $cid = (int)post('id');
    if ($name === '') {
        flash('error', 'City name zaroori hai.');
    } elseif ($cid) {
        db_exec("UPDATE cities SET name=?, slug=?, state=?, country=? WHERE id=?", [$name, unique_slug('cities', $name, $cid), post('state'), post('country'), $cid]);
        flash('success', 'Location update ho gayi.');
    } else {
        db_exec("INSERT INTO cities (name, slug, state, country) VALUES (?, ?, ?, ?)", [$name, unique_slug('cities', $name), post('state'), post('country')]);
        flash('success', 'Location add ho gayi.');
    }
    $cidNow = $cid ?: (int)db_val("SELECT MAX(id) FROM cities");
    if ($name !== '' && $cidNow) {
        db_exec("UPDATE cities SET state_code = ? WHERE id = ?", [strtoupper(substr(post('state_code'), 0, 2)), $cidNow]);
        try { if ($img = upload_image('image', 'cities')) db_exec("UPDATE cities SET image = ? WHERE id = ?", [$img, $cidNow]); } catch (Exception $ex) { flash('error', $ex->getMessage()); }
    }
    redirect('admin/cities.php');
}

$cities = db_all("SELECT c.*, (SELECT COUNT(*) FROM member_profiles p WHERE p.city_id = c.id) AS members FROM cities c ORDER BY country, name");
$f = $edit ?: [];

$pageTitle = 'Locations';
require '../includes/dash_header.php';
?>
<div class="grid grid-2-1">
  <div class="card table-wrap">
    <table class="table">
      <tr><th>City</th><th>State</th><th>Country</th><th>Members</th><th></th></tr>
      <?php foreach ($cities as $c): ?>
        <tr>
          <td><a target="_blank" href="<?= url('search.php?city=' . $c['id']) ?>"><?= e($c['name']) ?></a></td>
          <td><?= e($c['state']) ?></td><td><?= e($c['country']) ?></td><td><?= (int)$c['members'] ?></td>
          <td class="actions">
            <a class="btn btn-sm btn-light" href="?edit=<?= $c['id'] ?>"><i class="fa-solid fa-pen"></i></a>
            <form method="post" onsubmit="return confirm('Delete location?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $c['id'] ?>"><button class="btn btn-sm btn-danger"><i class="fa-solid fa-trash"></i></button></form>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
  <div class="card">
    <h2><?= $edit ? 'Edit Location' : 'Add Location' ?></h2>
    <form method="post" class="form" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int)($f['id'] ?? 0) ?>">
      <label>City</label><input type="text" name="name" value="<?= e($f['name'] ?? '') ?>" required>
      <label>State / Province</label><input type="text" name="state" value="<?= e($f['state'] ?? '') ?>">
      <label>Country</label><input type="text" name="country" value="<?= e($f['country'] ?? '') ?>">
      <label>State code</label><input type="text" name="state_code" maxlength="2" value="<?= e($f['state_code'] ?? '') ?>">
      <label>City photo <span class="muted small">(homepage tile, ~900×700)</span></label>
      <?php if (!empty($f['image'])): ?><img src="<?= img_url($f['image']) ?>" alt="" style="width:100% !important;height:120px !important;object-fit:cover;border-radius:10px;margin-bottom:6px"><?php endif; ?>
      <input type="file" name="image" accept="image/*">
      <button class="btn" type="submit"><?= $edit ? 'Update' : 'Add' ?></button>
      <?php if ($edit): ?><a class="btn btn-light" href="cities.php">Cancel</a><?php endif; ?>
    </form>
  </div>
</div>
<?php require '../includes/dash_footer.php'; ?>
