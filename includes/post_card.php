<?php // $p = post row (company optional) ?>
<a class="post-card" href="<?= url(!empty($p['slug']) ? 'post.php?slug=' . urlencode($p['slug']) : 'post.php?id=' . $p['id']) ?>">
  <div class="post-img">
    <?php if ($p['image']): ?><img src="<?= img_url($p['image']) ?>" alt="" loading="lazy"><?php endif; ?>
    <span class="tag"><?= e(post_types()[$p['type']]) ?></span>
    <?php if ($p['type'] === 'event' && $p['event_date']): ?>
      <div class="date-chip"><b><?= date('d', strtotime($p['event_date'])) ?></b><span><?= date('M', strtotime($p['event_date'])) ?></span></div>
    <?php endif; ?>
    <?php if ($p['type'] === 'coupon' && $p['price']): ?><div class="deal-chip"><?= e($p['price']) ?></div><?php endif; ?>
  </div>
  <div class="post-body">
    <h3><?= e($p['title']) ?></h3>
    <p class="muted small"><?= e(mb_strimwidth(strip_tags((string)$p['content']), 0, 110, '...')) ?></p>
    <div class="post-meta">
      <?php if (!empty($p['company'])): ?><span><i class="fa-solid fa-store"></i> <?= e($p['company']) ?></span><?php endif; ?>
      <?php if ($p['type'] !== 'coupon' && $p['location']): ?><span><i class="fa-solid fa-location-dot"></i> <?= e($p['location']) ?></span><?php endif; ?>
      <?php if ($p['type'] === 'job' && $p['price']): ?><span><i class="fa-solid fa-money-bill-wave"></i> <?= e($p['price']) ?></span><?php endif; ?>
      <?php if ($p['type'] === 'coupon' && $p['event_date']): ?><span><i class="fa-regular fa-clock"></i> Valid till <?= date('M d, Y', strtotime($p['event_date'])) ?></span><?php endif; ?>
      <?php if ($p['type'] === 'blog'): ?><span><i class="fa-regular fa-calendar"></i> <?= date('M d, Y', strtotime($p['created_at'])) ?></span><?php endif; ?>
    </div>
  </div>
</a>
