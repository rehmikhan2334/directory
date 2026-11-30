<?php
require 'includes/init.php';

$types = post_types();
$type = get('type', 'blog');
if (!isset($types[$type])) $type = 'blog';
$intro = [
    'blog'   => 'Tips, guides and news from our member businesses',
    'event'  => 'Workshops, classes and meetups happening near you',
    'job'    => 'Latest job openings at local businesses',
    'coupon' => 'Exclusive deals and discounts from local businesses',
    'discussion' => 'Questions and conversations from the community',
];

$perPage = max(1, (int)setting('per_page', 12));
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
    <p><?= e($intro[$type]) ?></p>
    <div class="tabs">
      <?php foreach ($types as $k => $label): ?><a class="<?= $k === $type ? 'active' : '' ?>" href="?type=<?= $k ?>"><?= e($label) ?></a><?php endforeach; ?>
    </div>
  </div>
</section>
<div class="container section">
  <?php if (!$posts): ?><div class="card empty"><i class="fa-regular fa-folder-open"></i><h3>Nothing here yet</h3><p>Check back soon for new <?= strtolower(e($types[$type])) ?>.</p></div><?php endif; ?>
  <div class="grid grid-3">
    <?php foreach ($posts as $p) include 'includes/post_card.php'; ?>
  </div>
  <?= paginate($total, $perPage, $page) ?>
</div>
<?php require 'includes/footer.php'; ?>
