<?php
// Conditions / treatments (search filter + provider profiles)
require '_init.php';
$edit = get('edit') ? db_one("SELECT * FROM treatments WHERE id = ?", [(int)get('edit')]) : null;

if (is_post()) {
    csrf_check();
    if (post('action') === 'delete') {
        db_exec("DELETE FROM treatments WHERE id = ?", [(int)post('id')]);
        flash('success', 'Treatment deleted.');
        redirect('admin/treatments.php');
    }
    $name = post('name');
    $tid = (int)post('id');
    if ($name === '') flash('error', 'Name is required.');
    elseif ($tid) {
        db_exec("UPDATE treatments SET name = ?, slug = ?, sort_order = ? WHERE id = ?", [$name, unique_slug('treatments', $name, $tid), (int)post('sort_order'), $tid]);
        flash('success', 'Treatment updated.');
    } else {
        db_exec("INSERT INTO treatments (name, slug, sort_order) VALUES (?, ?, ?)", [$name, unique_slug('treatments', $name), (int)post('sort_order')]);
        flash('success', 'Treatment added.');
    }
    redirect('admin/treatments.php');
}

$rows = db_all("SELECT t.*, (SELECT COUNT(*) FROM member_treatments mt WHERE mt.treatment_id = t.id) AS providers FROM treatments t ORDER BY sort_order, name");
$f = $edit ?: [];
$pageTitle = 'Conditions & Treatments';
require '../includes/dash_header.php';
?>
<div class="grid grid-2-1">
  <div class="card table-wrap">
    <table class="table">
      <tr><th>Name</th><th>Order</th><th>Providers</th><th></th></tr>
      <?php foreach ($rows as $t): ?>
        <tr>
          <td><a target="_blank" href="<?= url('search.php?treatment=' . urlencode($t['slug'])) ?>"><?= e($t['name']) ?></a></td>
          <td><?= (int)$t['sort_order'] ?></td><td><?= (int)$t['providers'] ?></td>
          <td class="actions">
            <a class="btn btn-sm btn-light" href="?edit=<?= $t['id'] ?>"><i class="fa-solid fa-pen"></i></a>
            <form method="post" onsubmit="return confirm('Delete this treatment? It will be removed from all providers.')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $t['id'] ?>"><button class="btn btn-sm btn-danger"><i class="fa-solid fa-trash"></i></button></form>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
  <div class="card">
    <h2><?= $edit ? 'Edit' : 'Add' ?> condition / treatment</h2>
    <form method="post" class="form">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($f['id'] ?? 0) ?>">
      <label>Name</label><input type="text" name="name" value="<?= e($f['name'] ?? '') ?>" required>
      <label>Sort order</label><input type="number" name="sort_order" value="<?= (int)($f['sort_order'] ?? 0) ?>">
      <button class="btn" type="submit"><?= $edit ? 'Update' : 'Add' ?></button>
      <?php if ($edit): ?><a class="btn btn-light" href="treatments.php">Cancel</a><?php endif; ?>
    </form>
  </div>
</div>
<?php require '../includes/dash_footer.php'; ?>
