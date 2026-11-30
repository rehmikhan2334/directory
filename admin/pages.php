<?php
require '_init.php';

$edit = get('edit') !== '' ? (get('edit') === 'new' ? [] : db_one("SELECT * FROM pages WHERE id = ?", [(int)get('edit')])) : null;

if (is_post()) {
    csrf_check();
    if (post('action') === 'delete') {
        db_exec("DELETE FROM pages WHERE id = ?", [(int)post('id')]);
        flash('success', 'Page delete ho gaya.');
        redirect('admin/pages.php');
    }
    $pid = (int)post('id');
    $title = post('title');
    if ($title === '') {
        flash('error', 'Title zaroori hai.');
        redirect('admin/pages.php?edit=' . ($pid ?: 'new'));
    }
    $vals = [$title, unique_slug('pages', post('slug') ?: $title, $pid), $_POST['content'] ?? '', post('meta_title'), post('meta_desc'),
             post('show_in_footer') ? 1 : 0, (int)post('sort_order'), post('status') === 'draft' ? 'draft' : 'published'];
    if ($pid) {
        db_exec("UPDATE pages SET title=?, slug=?, content=?, meta_title=?, meta_desc=?, show_in_footer=?, sort_order=?, status=? WHERE id=?", array_merge($vals, [$pid]));
    } else {
        $pid = db_exec("INSERT INTO pages (title, slug, content, meta_title, meta_desc, show_in_footer, sort_order, status) VALUES (?,?,?,?,?,?,?,?)", $vals);
    }
    flash('success', 'Page save ho gaya.');
    redirect('admin/pages.php?edit=' . $pid);
}

$pages = db_all("SELECT * FROM pages ORDER BY sort_order, title");
$pageTitle = $edit !== null ? ($edit ? 'Edit Page: ' . $edit['title'] : 'New Page') : 'Pages';
require '../includes/dash_header.php';
?>
<?php if ($edit === null): ?>
  <div class="card table-wrap">
    <div class="results-head"><h2>Website pages</h2><a class="btn" href="?edit=new"><i class="fa-solid fa-plus"></i> New Page</a></div>
    <table class="table">
      <tr><th>Title</th><th>URL</th><th>Footer</th><th>Status</th><th>Updated</th><th></th></tr>
      <?php foreach ($pages as $p): ?>
        <tr>
          <td><b><?= e($p['title']) ?></b></td>
          <td class="small"><a href="<?= url('page.php?slug=' . urlencode($p['slug'])) ?>" target="_blank">/page.php?slug=<?= e($p['slug']) ?></a></td>
          <td><?= $p['show_in_footer'] ? '<i class="fa-solid fa-check" style="color:var(--success)"></i>' : '—' ?></td>
          <td><span class="status s-<?= e($p['status']) ?>"><?= e($p['status']) ?></span></td>
          <td class="small"><?= time_ago($p['updated_at']) ?></td>
          <td class="actions">
            <a class="btn btn-sm btn-light" href="?edit=<?= $p['id'] ?>"><i class="fa-solid fa-pen"></i> Edit</a>
            <form method="post" onsubmit="return confirm('Delete this page?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="btn btn-sm btn-danger"><i class="fa-solid fa-trash"></i></button></form>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
<?php else: $f = $edit ?: ['status' => 'published', 'show_in_footer' => 1, 'sort_order' => count($pages) + 1]; ?>
  <p><a href="pages.php">&larr; All pages</a></p>
  <form method="post" class="form">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($f['id'] ?? 0) ?>">
    <div class="grid grid-2-1">
      <div class="card">
        <label>Page title</label><input type="text" name="title" value="<?= e($f['title'] ?? '') ?>" required>
        <label>Content <span class="muted small">(HTML allowed: &lt;h2&gt;, &lt;p&gt;, &lt;ul&gt;, &lt;img&gt;...)</span></label>
        <div class="actions" style="margin-bottom:6px">
          <?php foreach (['h2' => 'H2', 'p' => 'P', 'b' => 'Bold', 'ul' => 'List', 'a' => 'Link'] as $t => $l): ?>
            <button type="button" class="btn btn-sm btn-light" onclick="wrapTag('<?= $t ?>')"><?= $l ?></button>
          <?php endforeach; ?>
        </div>
        <textarea name="content" id="pgContent" rows="18" style="font-family:ui-monospace,monospace;font-size:13px"><?= e($f['content'] ?? '') ?></textarea>
      </div>
      <div>
        <div class="card">
          <label>Status</label><select name="status"><option value="published">Published</option><option value="draft" <?= ($f['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option></select>
          <label>URL slug</label><input type="text" name="slug" value="<?= e($f['slug'] ?? '') ?>" placeholder="auto">
          <label>Sort order</label><input type="number" name="sort_order" value="<?= (int)($f['sort_order'] ?? 0) ?>">
          <label class="check"><input type="checkbox" name="show_in_footer" value="1" <?= !empty($f['show_in_footer']) ? 'checked' : '' ?>> Footer mein link dikhayein</label>
          <button class="btn btn-block" type="submit"><i class="fa-solid fa-floppy-disk"></i> Save Page</button>
          <?php if (!empty($f['slug'])): ?><a class="btn btn-light btn-block" href="<?= url('page.php?slug=' . urlencode($f['slug'])) ?>" target="_blank"><i class="fa-solid fa-eye"></i> View</a><?php endif; ?>
        </div>
        <div class="card">
          <h3 class="card-title"><i class="fa-solid fa-magnifying-glass"></i> SEO</h3>
          <label>Meta title</label><input type="text" name="meta_title" value="<?= e($f['meta_title'] ?? '') ?>">
          <label>Meta description</label><textarea name="meta_desc" rows="3"><?= e($f['meta_desc'] ?? '') ?></textarea>
        </div>
      </div>
    </div>
  </form>
  <script>
  function wrapTag(t){const a=document.getElementById('pgContent');const s=a.value.substring(a.selectionStart,a.selectionEnd)||'Text';
    let r=t==='ul'?'<ul>\n  <li>'+s+'</li>\n</ul>':t==='a'?'<a href="https://">'+s+'</a>':'<'+t+'>'+s+'</'+t+'>';
    a.setRangeText(r,a.selectionStart,a.selectionEnd,'end');a.focus();}
  </script>
<?php endif; ?>
<?php require '../includes/dash_footer.php'; ?>
