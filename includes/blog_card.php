<?php // Blog card with date badge ($p) ?>
<a class="kb-card" href="<?= url(!empty($p['slug']) ? 'post.php?slug=' . urlencode($p['slug']) : 'post.php?id=' . $p['id']) ?>">
  <span class="kb-img">
    <img src="<?= img_url($p['image'] ?? '') ?>" alt="" loading="lazy">
    <span class="kb-date"><b><?= date('M', strtotime($p['created_at'])) ?></b><?= date('j', strtotime($p['created_at'])) ?></span>
    <span class="kb-cat"><?= e(($p['category'] ?? '') ?: 'Blog') ?></span>
  </span>
  <span class="kb-body">
    <b class="kb-title"><?= e($p['title']) ?></b>
    <small><?= date('F j, Y', strtotime($p['created_at'])) ?></small>
  </span>
</a>
