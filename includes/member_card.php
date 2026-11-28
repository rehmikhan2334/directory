<?php // $m = member row (search query se) ?>
<div class="card member-card<?= !empty($m['featured']) ? ' featured' : '' ?>">
  <?php if (!empty($m['featured'])): ?><span class="badge-featured"><i class="fa-solid fa-crown"></i> Featured</span><?php endif; ?>
  <a href="<?= url('profile.php?slug=' . urlencode($m['slug'])) ?>" class="member-logo">
    <img src="<?= img_url($m['logo']) ?>" alt="<?= e($m['company']) ?>">
  </a>
  <div class="member-info">
    <h3><a href="<?= url('profile.php?slug=' . urlencode($m['slug'])) ?>"><?= e($m['company']) ?></a></h3>
    <?php if ($m['tagline']): ?><p class="muted"><?= e($m['tagline']) ?></p><?php endif; ?>
    <div class="meta">
      <?php if (!empty($m['city_name'])): ?><span><i class="fa-solid fa-location-dot"></i> <?= e($m['city_name']) ?></span><?php endif; ?>
      <?php if (!empty($m['review_count'])): ?><span><?= stars($m['avg_rating']) ?> (<?= (int)$m['review_count'] ?>)</span><?php endif; ?>
    </div>
  </div>
</div>
