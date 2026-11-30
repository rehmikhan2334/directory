<?php
// Member posts: Articles, Events, Discussions, Jobs, Deals (har type ka alag page)
require '_init.php';
$id = (int)$me['id'];
$types = post_types();
$type = isset($types[get('type')]) ? get('type') : 'blog';
$labels = ['blog' => 'Website Blog Articles', 'event' => 'Events', 'discussion' => 'Discussions', 'job' => 'Jobs', 'coupon' => 'Deals & Coupons'];
$icons = ['blog' => 'fa-solid fa-pen', 'event' => 'fa-regular fa-calendar', 'discussion' => 'fa-solid fa-bullhorn', 'job' => 'fa-solid fa-briefcase', 'coupon' => 'fa-solid fa-tags'];
$count = (int)db_val("SELECT COUNT(*) FROM posts WHERE user_id = ?", [$id]);
$max = (int)$myPlan['max_posts'];

$edit = get('edit') ? db_one("SELECT * FROM posts WHERE id = ? AND user_id = ?", [(int)get('edit'), $id]) : null;
if ($edit) $type = $edit['type'];
$showForm = $edit || get('new');

if (is_post()) {
    csrf_check();
    $back = 'account/posts.php?type=' . $type;

    if (post('action') === 'delete') {
        $p = db_one("SELECT * FROM posts WHERE id = ? AND user_id = ?", [(int)post('id'), $id]);
        if ($p) {
            delete_upload($p['image']);
            db_exec("DELETE FROM posts WHERE id = ?", [(int)$p['id']]);
            flash('success', 'Post delete ho gayi.');
        }
        redirect($back);
    }

    $postId = (int)post('id');
    $existing = $postId ? db_one("SELECT * FROM posts WHERE id = ? AND user_id = ?", [$postId, $id]) : null;
    if (!$existing && $count >= $max) {
        flash('error', "Aapke plan mein sirf $max posts allowed hain. Zyada ke liye plan upgrade karein.");
        redirect($back);
    }
    $ptype = isset($types[post('type')]) ? post('type') : $type;
    if (post('title') === '') {
        flash('error', 'Title zaroori hai.');
        redirect($back . '&new=1');
    }
    try {
        $img = upload_image('image', 'posts');
    } catch (Exception $ex) {
        flash('error', $ex->getMessage());
        redirect($back . '&new=1');
    }
    if ($img && $existing) delete_upload($existing['image']);

    $vals = [$ptype, post('title'), post('content'), post('event_date') ?: null, post('location'), post('price'),
             $img ?: ($existing['image'] ?? ''), post('status') === 'draft' ? 'draft' : 'published'];
    if ($existing) {
        db_exec("UPDATE posts SET type=?, title=?, content=?, event_date=?, location=?, price=?, image=?, status=? WHERE id=? AND user_id=?", array_merge($vals, [$postId, $id]));
        flash('success', 'Post updated.');
    } else {
        $newId = db_exec("INSERT INTO posts (type, title, content, event_date, location, price, image, status, user_id) VALUES (?,?,?,?,?,?,?,?,?)", array_merge($vals, [$id]));
        db_exec("UPDATE posts SET slug = ? WHERE id = ?", [unique_slug('posts', post('title'), $newId), $newId]);
        flash('success', 'Post published.');
    }
    redirect('account/posts.php?type=' . $ptype);
}

$posts = db_all("SELECT * FROM posts WHERE user_id = ? AND type = ? ORDER BY id DESC", [$id, $type]);
$f = $edit ?: ['type' => $type];
$dateLabel = ['event' => 'Event date', 'coupon' => 'Valid until', 'job' => 'Apply before'][$type] ?? 'Date';
$priceLabel = ['event' => 'Ticket price', 'coupon' => 'Discount (e.g. 20% OFF)', 'job' => 'Salary'][$type] ?? 'Price';

$pageTitle = $labels[$type];
$pageIcon = $icons[$type];
require '../includes/account_header.php';
?>
<?php if ($showForm): ?>
  <div class="panel">
    <div class="panel-head"><h2><i class="<?= $icons[$type] ?>"></i> <?= $edit ? 'Edit' : 'New' ?> <?= e(rtrim($types[$type], 's')) ?></h2><a class="btn btn-sm btn-light" href="posts.php?type=<?= $type ?>">Cancel</a></div>
    <div class="panel-body">
      <form method="post" enctype="multipart/form-data" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)($f['id'] ?? 0) ?>">
        <input type="hidden" name="type" value="<?= e($type) ?>">
        <label>Title</label><input type="text" name="title" value="<?= e($f['title'] ?? '') ?>" required>
        <label><?= $type === 'discussion' ? 'Your question / topic' : 'Description' ?></label>
        <textarea name="content" rows="7"><?= e($f['content'] ?? '') ?></textarea>
        <?php if ($type !== 'blog' && $type !== 'discussion'): ?>
          <div class="form-row">
            <div><label><?= $dateLabel ?></label><input type="date" name="event_date" value="<?= e($f['event_date'] ?? '') ?>"></div>
            <div><label>Location</label><input type="text" name="location" value="<?= e($f['location'] ?? '') ?>"></div>
            <div><label><?= $priceLabel ?></label><input type="text" name="price" value="<?= e($f['price'] ?? '') ?>"></div>
          </div>
        <?php endif; ?>
        <div class="form-row">
          <div><label>Image</label><?php if (!empty($f['image'])): ?><img class="thumb" src="<?= img_url($f['image']) ?>" alt=""><?php endif; ?><input type="file" name="image" accept="image/*"></div>
          <div><label>Status</label><select name="status"><option value="published">Published</option><option value="draft" <?= ($f['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option></select></div>
        </div>
        <button class="btn" type="submit" <?= !$edit && $count >= $max ? 'disabled' : '' ?>><i class="fa-solid fa-paper-plane"></i> <?= $edit ? 'Update' : 'Publish' ?></button>
        <?php if (!$edit && $count >= $max): ?><p class="help">Post limit poori ho gayi (<?= $count ?>/<?= $max ?>). <a href="billing.php">Upgrade karein</a></p><?php endif; ?>
      </form>
    </div>
  </div>
<?php endif; ?>

<div class="panel">
  <div class="panel-head"><h2><i class="fa-solid fa-list"></i> My <?= e($labels[$type]) ?> <span class="muted small" style="font-weight:400">· total posts <?= $count ?>/<?= $max ?></span></h2>
    <?php if (!$showForm): ?><a class="btn btn-sm" href="?type=<?= $type ?>&new=1"><i class="fa-solid fa-plus"></i> Add New</a><?php endif; ?></div>
  <div class="panel-body table-wrap" style="padding:0">
    <table class="table">
      <tr><th>Title</th><th>Status</th><th>Date</th><th></th></tr>
      <?php foreach ($posts as $p): ?>
        <tr>
          <td><div class="cell-user"><?php if ($p['image']): ?><img src="<?= img_url($p['image']) ?>" alt=""><?php endif; ?><a href="<?= url('post.php?id=' . $p['id']) ?>" target="_blank"><b><?= e($p['title']) ?></b></a></div></td>
          <td><span class="status s-<?= e($p['status']) ?>"><?= e($p['status']) ?></span></td>
          <td class="small"><?= date('M d, Y', strtotime($p['created_at'])) ?></td>
          <td class="actions">
            <a class="btn btn-sm btn-light" href="?edit=<?= $p['id'] ?>"><i class="fa-solid fa-pen"></i></a>
            <form method="post" onsubmit="return confirm('Delete this post?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="btn btn-sm btn-danger"><i class="fa-solid fa-trash"></i></button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$posts): ?><tr><td colspan="4"><div class="empty"><i class="<?= $icons[$type] ?>"></i>Abhi koi <?= strtolower(e($labels[$type])) ?> nahi. <a href="?type=<?= $type ?>&new=1">Pehli post banayein</a></div></td></tr><?php endif; ?>
    </table>
  </div>
</div>
<?php require '../includes/account_footer.php'; ?>
