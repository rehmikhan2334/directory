<?php
require 'includes/init.php';

$types = post_types();
$type = get('type', 'blog');
if (!isset($types[$type])) $type = 'blog';

$perPage = max(1, (int)setting('per_page', 10));
$page = max(1, (int)get('page', 1));
$total = (int)db_val("SELECT COUNT(*) FROM posts p JOIN users u ON u.id = p.user_id WHERE p.type = ? AND p.status = 'published' AND u.status = 'active'", [$type]);
$posts = db_all("SELECT p.*, mp.company, mp.slug AS member_slug FROM posts p
                 JOIN users u ON u.id = p.user_id
                 LEFT JOIN member_profiles mp ON mp.user_id = p.user_id
                 WHERE p.type = ? AND p.status = 'published' AND u.status = 'active'
                 ORDER BY " . ($type === 'event' ? "p.event_date IS NULL, p.event_date ASC" : "p.id DESC") . " LIMIT ? OFFSET ?",
    [$type, $perPage, ($page - 1) * $perPage]);

$pageTitle = $types[$type];
require 'includes/header.php';
?>
<section class="page-head">
  <div class="container">
    <h1><?= e($types[$type]) ?></h1>
    <div class="tabs">
      <?php foreach ($types as $k => $label): ?><a class="<?= $k === $type ? 'active' : '' ?>" href="?type=<?= $k ?>"><?= e($label) ?></a><?php endforeach; ?>
    </div>
  </div>
</section>
<div class="container section">
  <?php if (!$posts): ?><div class="card empty">Abhi koi post nahi hai.</div><?php endif; ?>
  <div class="grid grid-3">
    <?php foreach ($posts as $p): ?>
      <a class="card post-card" href="<?= url('post.php?id=' . $p['id']) ?>">
        <?php if ($p['image']): ?><img src="<?= img_url($p['image']) ?>" alt=""><?php endif; ?>
        <h3><?= e($p['title']) ?></h3>
        <?php if ($p['event_date']): ?><p><i class="fa-regular fa-calendar"></i> <?= date('M d, Y', strtotime($p['event_date'])) ?></p><?php endif; ?>
        <?php if ($p['location']): ?><p><i class="fa-solid fa-location-dot"></i> <?= e($p['location']) ?></p><?php endif; ?>
        <?php if ($p['price']): ?><p><i class="fa-solid fa-tag"></i> <?= e($p['price']) ?></p><?php endif; ?>
        <p class="muted small">by <?= e($p['company']) ?></p>
      </a>
    <?php endforeach; ?>
  </div>
  <?= paginate($total, $perPage, $page) ?>
</div>
<?php require 'includes/footer.php'; ?>
