<?php
require '_init.php';
$id = (int)$me['id'];
$types = post_types();
$count = (int)db_val("SELECT COUNT(*) FROM posts WHERE user_id = ?", [$id]);
$max = (int)$myPlan['max_posts'];

$edit = null;
if (get('edit')) $edit = db_one("SELECT * FROM posts WHERE id = ? AND user_id = ?", [(int)get('edit'), $id]);

if (is_post()) {
    csrf_check();
    $action = post('action');

    if ($action === 'delete') {
        $p = db_one("SELECT * FROM posts WHERE id = ? AND user_id = ?", [(int)post('id'), $id]);
        if ($p) {
            delete_upload($p['image']);
            db_exec("DELETE FROM posts WHERE id = ?", [(int)$p['id']]);
            flash('success', 'Post delete ho gayi.');
        }
        redirect('account/posts.php');
    }

    $postId = (int)post('id');
    $existing = $postId ? db_one("SELECT * FROM posts WHERE id = ? AND user_id = ?", [$postId, $id]) : null;
    if (!$existing && $count >= $max) {
        flash('error', "Aapke plan mein sirf $max posts allowed hain.");
        redirect('account/posts.php');
    }

    $type = isset($types[post('type')]) ? post('type') : 'blog';
    $title = post('title');
    if ($title === '') {
        flash('error', 'Title zaroori hai.');
        redirect('account/posts.php');
    }
    try {
        $img = upload_image('image', 'posts');
    } catch (Exception $ex) {
        flash('error', $ex->getMessage());
        redirect('account/posts.php');
    }
    if ($img && $existing) delete_upload($existing['image']);

    $vals = [$type, $title, post('content'), post('event_date') ?: null, post('location'), post('price'),
             $img ?: ($existing['image'] ?? ''), post('status') === 'draft' ? 'draft' : 'published'];

    if ($existing) {
        db_exec("UPDATE posts SET type=?, title=?, content=?, event_date=?, location=?, price=?, image=?, status=? WHERE id=? AND user_id=?",
            array_merge($vals, [$postId, $id]));
        flash('success', 'Post update ho gayi.');
    } else {
        db_exec("INSERT INTO posts (type, title, content, event_date, location, price, image, status, user_id) VALUES (?,?,?,?,?,?,?,?,?)",
            array_merge($vals, [$id]));
        flash('success', 'Post publish ho gayi.');
    }
    redirect('account/posts.php');
}

$posts = db_all("SELECT * FROM posts WHERE user_id = ? ORDER BY id DESC", [$id]);
$f = $edit ?: [];
$pageTitle = 'My Posts';
require '../includes/dash_header.php';
?>
<div class="card">
  <h2><?= $edit ? 'Edit Post' : 'Add New Post' ?> <small class="muted">(<?= $count ?> / <?= $max ?>)</small></h2>
  <form method="post" enctype="multipart/form-data" class="form">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)($f['id'] ?? 0) ?>">
    <div class="form-row">
      <div><label>Type</label>
        <select name="type"><?php foreach ($types as $k => $l): ?><option value="<?= $k ?>" <?= ($f['type'] ?? '') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
      </div>
      <div><label>Status</label>
        <select name="status"><option value="published">Published</option><option value="draft" <?= ($f['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option></select>
      </div>
    </div>
    <label>Title</label>
    <input type="text" name="title" value="<?= e($f['title'] ?? '') ?>" required>
    <label>Content</label>
    <textarea name="content" rows="6"><?= e($f['content'] ?? '') ?></textarea>
    <div class="form-row">
      <div><label>Date (events)</label><input type="date" name="event_date" value="<?= e($f['event_date'] ?? '') ?>"></div>
      <div><label>Location</label><input type="text" name="location" value="<?= e($f['location'] ?? '') ?>"></div>
      <div><label>Price / Salary / Discount</label><input type="text" name="price" value="<?= e($f['price'] ?? '') ?>"></div>
    </div>
    <label>Image</label>
    <input type="file" name="image" accept="image/*">
    <button class="btn" type="submit" <?= !$edit && $count >= $max ? 'disabled' : '' ?>><?= $edit ? 'Update Post' : 'Publish Post' ?></button>
    <?php if ($edit): ?><a class="btn btn-light" href="posts.php">Cancel</a><?php endif; ?>
  </form>
</div>

<div class="card">
  <table class="table">
    <tr><th>Title</th><th>Type</th><th>Status</th><th>Date</th><th></th></tr>
    <?php foreach ($posts as $p): ?>
      <tr>
        <td><a href="<?= url('post.php?id=' . $p['id']) ?>" target="_blank"><?= e($p['title']) ?></a></td>
        <td><?= e($types[$p['type']]) ?></td>
        <td><span class="status s-<?= e($p['status']) ?>"><?= e($p['status']) ?></span></td>
        <td><?= date('M d, Y', strtotime($p['created_at'])) ?></td>
        <td class="actions">
          <a class="btn btn-sm btn-light" href="?edit=<?= $p['id'] ?>"><i class="fa-solid fa-pen"></i></a>
          <form method="post" onsubmit="return confirm('Delete this post?')">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $p['id'] ?>">
            <button class="btn btn-sm btn-danger"><i class="fa-solid fa-trash"></i></button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$posts): ?><tr><td colspan="5" class="muted">Abhi koi post nahi.</td></tr><?php endif; ?>
  </table>
</div>
<?php require '../includes/dash_footer.php'; ?>
