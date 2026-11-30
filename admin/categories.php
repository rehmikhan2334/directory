<?php
require '_init.php';

$edit = get('edit') ? db_one("SELECT * FROM categories WHERE id = ?", [(int)get('edit')]) : null;

if (is_post()) {
    csrf_check();
    if (post('action') === 'delete') {
        db_exec("DELETE FROM categories WHERE id = ?", [(int)post('id')]);
        flash('success', 'Category delete ho gayi.');
        redirect('admin/categories.php');
    }
    $name = post('name');
    $cid = (int)post('id');
    $parent = (int)post('parent_id') ?: null;
    if ($parent === $cid) $parent = null;
    try {
        $catImg = upload_image('image_file', 'categories');
    } catch (Exception $ex) {
        flash('error', $ex->getMessage());
        redirect('admin/categories.php');
    }
    $catImage = $catImg ?: post('image');
    if ($name === '') {
        flash('error', 'Name zaroori hai.');
    } elseif ($cid) {
        db_exec("UPDATE categories SET name=?, slug=?, parent_id=?, icon=?, image=? WHERE id=?",
            [$name, unique_slug('categories', post('slug') ?: $name, $cid), $parent, post('icon') ?: 'fa-solid fa-folder', $catImage, $cid]);
        flash('success', 'Category update ho gayi.');
    } else {
        db_exec("INSERT INTO categories (name, slug, parent_id, icon, image) VALUES (?, ?, ?, ?, ?)",
            [$name, unique_slug('categories', post('slug') ?: $name), $parent, post('icon') ?: 'fa-solid fa-folder', $catImage]);
        flash('success', 'Category add ho gayi.');
    }
    redirect('admin/categories.php');
}

$cats = db_all("SELECT c.*, pc.name AS parent_name, (SELECT COUNT(*) FROM member_categories mc WHERE mc.category_id = c.id) AS members
                FROM categories c LEFT JOIN categories pc ON pc.id = c.parent_id
                ORDER BY COALESCE(c.parent_id, c.id), c.parent_id IS NOT NULL, c.name");
$tops = db_all("SELECT * FROM categories WHERE parent_id IS NULL ORDER BY name");
$f = $edit ?: [];

$pageTitle = 'Categories';
require '../includes/dash_header.php';
?>
<div class="grid grid-2-1">
  <div class="card table-wrap">
    <table class="table">
      <tr><th>Category</th><th>Slug</th><th>Members</th><th></th></tr>
      <?php foreach ($cats as $c): ?>
        <tr>
          <td><?= $c['parent_id'] ? '&nbsp;&nbsp;— ' : '' ?><i class="<?= e($c['icon']) ?>"></i> <?= e($c['name']) ?></td>
          <td class="muted"><?= e($c['slug']) ?></td>
          <td><?= (int)$c['members'] ?></td>
          <td class="actions">
            <a class="btn btn-sm btn-light" href="?edit=<?= $c['id'] ?>"><i class="fa-solid fa-pen"></i></a>
            <form method="post" onsubmit="return confirm('Delete category (aur sub-categories)?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $c['id'] ?>"><button class="btn btn-sm btn-danger"><i class="fa-solid fa-trash"></i></button></form>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
  <div class="card">
    <h2><?= $edit ? 'Edit Category' : 'Add Category' ?></h2>
    <form method="post" class="form" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int)($f['id'] ?? 0) ?>">
      <label>Name</label><input type="text" name="name" value="<?= e($f['name'] ?? '') ?>" required>
      <label>Slug <small class="muted">(optional)</small></label><input type="text" name="slug" value="<?= e($f['slug'] ?? '') ?>">
      <label>Parent Category</label>
      <select name="parent_id"><option value="">— Top level —</option>
        <?php foreach ($tops as $t): ?><option value="<?= $t['id'] ?>" <?= ($f['parent_id'] ?? '') == $t['id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option><?php endforeach; ?>
      </select>
      <label>Icon class <small class="muted">(Font Awesome, e.g. fa-solid fa-tooth)</small></label>
      <input type="text" name="icon" value="<?= e($f['icon'] ?? 'fa-solid fa-folder') ?>">
      <label>Photo <span class="muted small">(homepage "Browse by category" card)</span></label>
      <?php if (!empty($f['image'])): ?><img class="thumb" src="<?= img_url($f['image']) ?>" alt=""><?php endif; ?>
      <input type="file" name="image_file" accept="image/*">
      <input type="text" name="image" value="<?= e($f['image'] ?? '') ?>" placeholder="ya image URL" style="margin-top:6px">
      <button class="btn" type="submit"><?= $edit ? 'Update' : 'Add' ?></button>
      <?php if ($edit): ?><a class="btn btn-light" href="categories.php">Cancel</a><?php endif; ?>
    </form>
  </div>
</div>
<?php require '../includes/dash_footer.php'; ?>
