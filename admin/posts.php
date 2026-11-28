<?php
require '_init.php';
$types = post_types();

if (is_post()) {
    csrf_check();
    $pid = (int)post('id');
    $action = post('action');
    if (in_array($action, ['published', 'pending', 'draft'], true)) {
        db_exec("UPDATE posts SET status = ? WHERE id = ?", [$action, $pid]);
        flash('success', 'Post status update ho gaya.');
    } elseif ($action === 'delete') {
        delete_upload(db_val("SELECT image FROM posts WHERE id = ?", [$pid]));
        db_exec("DELETE FROM posts WHERE id = ?", [$pid]);
        flash('success', 'Post delete ho gayi.');
    }
    redirect('admin/posts.php?type=' . urlencode(get('type')));
}

$type = get('type');
$where = isset($types[$type]) ? "WHERE p.type = ?" : "";
$params = isset($types[$type]) ? [$type] : [];
$posts = db_all("SELECT p.*, mp.company FROM posts p LEFT JOIN member_profiles mp ON mp.user_id = p.user_id $where ORDER BY p.id DESC LIMIT 200", $params);

$pageTitle = 'Posts';
require '../includes/dash_header.php';
?>
<div class="tabs">
  <a class="<?= !isset($types[$type]) ? 'active' : '' ?>" href="?">All</a>
  <?php foreach ($types as $k => $l): ?><a class="<?= $type === $k ? 'active' : '' ?>" href="?type=<?= $k ?>"><?= e($l) ?></a><?php endforeach; ?>
</div>
<div class="card table-wrap">
  <table class="table">
    <tr><th>Title</th><th>Type</th><th>Member</th><th>Status</th><th>Date</th><th></th></tr>
    <?php foreach ($posts as $p): ?>
      <tr>
        <td><a target="_blank" href="<?= url('post.php?id=' . $p['id']) ?>"><?= e($p['title']) ?></a></td>
        <td><?= e($types[$p['type']]) ?></td>
        <td><?= e($p['company']) ?></td>
        <td><span class="status s-<?= e($p['status']) ?>"><?= e($p['status']) ?></span></td>
        <td class="small"><?= date('M d, Y', strtotime($p['created_at'])) ?></td>
        <td class="actions"><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?>">
          <?php if ($p['status'] !== 'published'): ?><button class="btn btn-sm" name="action" value="published">Publish</button><?php else: ?><button class="btn btn-sm btn-light" name="action" value="pending">Unpublish</button><?php endif; ?>
          <button class="btn btn-sm btn-danger" name="action" value="delete" onclick="return confirm('Delete post?')"><i class="fa-solid fa-trash"></i></button>
        </form></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$posts): ?><tr><td colspan="6" class="muted">Koi post nahi.</td></tr><?php endif; ?>
  </table>
</div>
<?php require '../includes/dash_footer.php'; ?>
