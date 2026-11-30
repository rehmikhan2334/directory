<?php
// Glossary terms
require '_init.php';
$edit = get('edit') ? db_one("SELECT * FROM glossary WHERE id = ?", [(int)get('edit')]) : null;
if (is_post()) {
    csrf_check();
    if (post('action') === 'delete') { db_exec("DELETE FROM glossary WHERE id = ?", [(int)post('id')]); flash('success', 'Term deleted.'); redirect('admin/glossary.php'); }
    $term = post('term'); $def = post('definition'); $gid = (int)post('id');
    if ($term === '' || $def === '') flash('error', 'Term and definition are required.');
    elseif ($gid) db_exec("UPDATE glossary SET term = ?, slug = ?, definition = ?, source_url = ? WHERE id = ?", [$term, unique_slug('glossary', $term, $gid), $def, post('source_url'), $gid]);
    else db_exec("INSERT INTO glossary (term, slug, definition, source_url) VALUES (?, ?, ?, ?)", [$term, unique_slug('glossary', $term), $def, post('source_url')]);
    flash('success', 'Glossary saved.');
    redirect('admin/glossary.php');
}
$rows = db_all("SELECT * FROM glossary ORDER BY term");
$f = $edit ?: [];
$pageTitle = 'Glossary';
require '../includes/dash_header.php';
?>
<div class="grid grid-2-1">
  <div class="card table-wrap"><table class="table"><tr><th>Term</th><th>Definition</th><th></th></tr>
    <?php foreach ($rows as $r): ?><tr><td><b><?= e($r['term']) ?></b></td><td class="small"><?= e(mb_strimwidth($r['definition'], 0, 120, '…')) ?></td>
      <td class="actions"><a class="btn btn-sm btn-light" href="?edit=<?= $r['id'] ?>"><i class="fa-solid fa-pen"></i></a><form method="post" onsubmit="return confirm('Delete term?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-danger"><i class="fa-solid fa-trash"></i></button></form></td></tr><?php endforeach; ?>
  </table></div>
  <div class="card"><h2><?= $edit ? 'Edit' : 'Add' ?> term</h2>
    <form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($f['id'] ?? 0) ?>">
      <label>Term</label><input type="text" name="term" value="<?= e($f['term'] ?? '') ?>" required>
      <label>Definition</label><textarea name="definition" rows="5" required><?= e($f['definition'] ?? '') ?></textarea>
      <label>Source URL (optional)</label><input type="url" name="source_url" value="<?= e($f['source_url'] ?? '') ?>">
      <button class="btn" type="submit">Save</button> <?php if ($edit): ?><a class="btn btn-light" href="glossary.php">Cancel</a><?php endif; ?>
    </form></div>
</div>
<?php require '../includes/dash_footer.php'; ?>
