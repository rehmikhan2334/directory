<?php
// Blog articles (site editorial) + comment moderation
require '_init.php';
$tab = get('tab') === 'comments' ? 'comments' : 'articles';
$edit = get('edit') !== '' ? (get('edit') === 'new' ? [] : db_one("SELECT * FROM posts WHERE id = ? AND type = 'blog'", [(int)get('edit')])) : null;

if (is_post()) {
    csrf_check();
    $a = post('action');
    if ($a === 'save') {
        $pid = (int)post('id');
        $title = post('title');
        if ($title === '') { flash('error', 'Title is required.'); redirect('admin/blog.php?edit=' . ($pid ?: 'new')); }
        try { $img = upload_image('image_file', 'blog'); } catch (Exception $ex) { flash('error', $ex->getMessage()); redirect('admin/blog.php?edit=' . ($pid ?: 'new')); }
        $image = $img ?: post('image');
        $status = post('status') === 'draft' ? 'draft' : 'published';
        $content = $_POST['content'] ?? '';
        if ($pid) {
            db_exec("UPDATE posts SET title = ?, slug = ?, content = ?, image = ?, status = ? WHERE id = ? AND type = 'blog'",
                [$title, unique_slug('posts', post('slug') ?: $title, $pid), $content, $image, $status, $pid]);
        } else {
            $pid = db_exec("INSERT INTO posts (user_id, type, title, content, image, status) VALUES (?, 'blog', ?, ?, ?, ?)", [(int)$me['id'], $title, $content, $image, $status]);
            db_exec("UPDATE posts SET slug = ? WHERE id = ?", [unique_slug('posts', post('slug') ?: $title, $pid), $pid]);
        }
        flash('success', 'Article saved.');
        redirect('admin/blog.php?edit=' . $pid);
    } elseif ($a === 'delete') {
        db_exec("DELETE FROM posts WHERE id = ? AND type = 'blog'", [(int)post('id')]);
        flash('success', 'Article deleted.');
    } elseif (in_array($a, ['approved', 'rejected'], true)) {
        db_exec("UPDATE post_comments SET status = ? WHERE id = ?", [$a, (int)post('id')]);
        flash('success', 'Comment ' . $a . '.');
    } elseif ($a === 'delete_comment') {
        db_exec("DELETE FROM post_comments WHERE id = ?", [(int)post('id')]);
        flash('success', 'Comment deleted.');
    }
    redirect('admin/blog.php?tab=' . $tab);
}

$pendingComments = (int)db_val("SELECT COUNT(*) FROM post_comments WHERE status = 'pending'");
$pageTitle = 'Blog';
require '../includes/dash_header.php';
?>
<div class="tabs">
  <a class="<?= $tab === 'articles' ? 'active' : '' ?>" href="?">Articles</a>
  <a class="<?= $tab === 'comments' ? 'active' : '' ?>" href="?tab=comments">Comments<?= $pendingComments ? " ($pendingComments)" : '' ?></a>
  <a href="?edit=new" style="margin-left:auto"><i class="fa-solid fa-plus"></i> New article</a>
</div>

<?php if ($edit !== null): $f = $edit ?: []; ?>
  <form method="post" enctype="multipart/form-data" class="form card">
    <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($f['id'] ?? 0) ?>">
    <label>Title *</label><input type="text" name="title" value="<?= e($f['title'] ?? '') ?>" required>
    <label>URL slug <span class="muted small">(blank = from title)</span></label><input type="text" name="slug" value="<?= e($f['slug'] ?? '') ?>">
    <div class="form-row">
      <div><label>Featured image (upload)</label><input type="file" name="image_file" accept="image/*"></div>
      <div><label>…or image URL / Media Library path</label><input type="text" name="image" value="<?= e($f['image'] ?? '') ?>"></div>
    </div>
    <label>Content <span class="muted small">(HTML allowed: &lt;h2&gt;, &lt;p&gt;, &lt;ul&gt;, &lt;a&gt;, &lt;img&gt;…)</span></label>
    <textarea name="content" rows="18" style="font-family:ui-monospace,monospace;font-size:13px"><?= e($f['content'] ?? '') ?></textarea>
    <p class="help">Write in plain language, cite reputable sources for medical facts, and avoid promising outcomes.</p>
    <label>Status</label>
    <select name="status"><option value="published">Published</option><option value="draft" <?= ($f['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option></select>
    <button class="btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> Save article</button>
    <?php if (!empty($f['slug'])): ?><a class="btn btn-light" target="_blank" href="<?= url('post.php?slug=' . urlencode($f['slug'])) ?>">View</a><?php endif; ?>
    <a class="btn btn-light" href="blog.php">Back</a>
  </form>
<?php elseif ($tab === 'articles'): $rows = db_all("SELECT p.*, u.name AS author, (SELECT COUNT(*) FROM post_comments c WHERE c.post_id = p.id) AS comments FROM posts p JOIN users u ON u.id = p.user_id WHERE p.type = 'blog' ORDER BY p.id DESC"); ?>
  <div class="card table-wrap"><table class="table">
    <tr><th>Title</th><th>Author</th><th>Status</th><th>Views</th><th>Comments</th><th>Date</th><th></th></tr>
    <?php foreach ($rows as $r): ?>
      <tr><td><a href="?edit=<?= $r['id'] ?>"><?= e($r['title']) ?></a></td><td><?= e($r['author']) ?></td>
        <td><span class="status s-<?= e($r['status']) ?>"><?= e($r['status']) ?></span></td><td><?= (int)$r['views'] ?></td><td><?= (int)$r['comments'] ?></td>
        <td class="small"><?= date('M j, Y', strtotime($r['created_at'])) ?></td>
        <td class="actions"><a class="btn btn-sm btn-light" href="?edit=<?= $r['id'] ?>"><i class="fa-solid fa-pen"></i></a>
          <form method="post" onsubmit="return confirm('Delete article?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-danger" name="action" value="delete"><i class="fa-solid fa-trash"></i></button></form></td></tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7" class="muted">No articles yet.</td></tr><?php endif; ?>
  </table></div>
<?php else: $rows = db_all("SELECT c.*, p.title, p.slug FROM post_comments c JOIN posts p ON p.id = c.post_id ORDER BY c.status = 'pending' DESC, c.id DESC LIMIT 300"); ?>
  <div class="card table-wrap"><table class="table">
    <tr><th>Comment</th><th>By</th><th>Article</th><th>Status</th><th></th></tr>
    <?php foreach ($rows as $c): ?>
      <tr><td style="max-width:420px"><?= nl2br(e($c['comment'])) ?></td><td><?= e($c['name']) ?><br><span class="muted small"><?= e($c['email']) ?></span></td>
        <td><a target="_blank" href="<?= url('post.php?slug=' . urlencode($c['slug'])) ?>"><?= e($c['title']) ?></a></td>
        <td><span class="status s-<?= e($c['status']) ?>"><?= e($c['status']) ?></span></td>
        <td class="actions"><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $c['id'] ?>">
          <?php if ($c['status'] !== 'approved'): ?><button class="btn btn-sm" name="action" value="approved">Approve</button><?php endif; ?>
          <?php if ($c['status'] !== 'rejected'): ?><button class="btn btn-sm btn-light" name="action" value="rejected">Reject</button><?php endif; ?>
          <button class="btn btn-sm btn-danger" name="action" value="delete_comment" onclick="return confirm('Delete comment?')"><i class="fa-solid fa-trash"></i></button></form></td></tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="5" class="muted">No comments.</td></tr><?php endif; ?>
  </table></div>
<?php endif; ?>
<?php require '../includes/dash_footer.php'; ?>
