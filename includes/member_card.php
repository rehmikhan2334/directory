<?php // $m = member row (from member_select_sql) ?>
<a class="listing-card" href="<?= url('profile.php?slug=' . urlencode($m['slug'])) ?>">
  <div class="listing-cover">
    <img src="<?= $m['cover'] ? img_sized($m['cover'], 640, 320) : 'https://picsum.photos/seed/' . e($m['slug']) . '/640/320' ?>" alt="" loading="lazy" decoding="async">
    <div class="listing-badges">
      <?php if (!empty($m['cat_name'])): ?><span class="badge badge-cat"><i class="<?= e($m['cat_icon'] ?: 'fa-solid fa-tag') ?>"></i> <?= e($m['cat_name']) ?></span><?php else: ?><span></span><?php endif; ?>
      <?php if (!empty($m['featured'])): ?><span class="badge badge-featured"><i class="fa-solid fa-crown"></i> Featured</span><?php elseif (!empty($m['verified'])): ?><span class="badge badge-verified"><i class="fa-solid fa-circle-check"></i> Verified</span><?php endif; ?>
    </div>
  </div>
  <div class="listing-body">
    <img class="listing-logo" src="<?= img_sized($m['logo'], 128) ?>" alt="<?= e($m['company']) ?>" loading="lazy" decoding="async">
    <h3><?= e($m['company']) ?> <?php if (!empty($m['verified'])): ?><i class="fa-solid fa-circle-check" style="color:var(--primary);font-size:.8em" title="Verified"></i><?php endif; ?></h3>
    <div class="tagline"><?= e($m['tagline'] ?: 'Trusted local business') ?></div>
    <div class="listing-foot">
      <?php if (!empty($m['review_count'])): ?>
        <span class="rating"><i class="fa-solid fa-star" style="color:var(--star)"></i> <?= number_format((float)$m['avg_rating'], 1) ?> <span class="muted">(<?= (int)$m['review_count'] ?>)</span></span>
      <?php else: ?>
        <span class="muted">No reviews yet</span>
      <?php endif; ?>
      <?php if (!empty($m['city_name'])): ?><span><i class="fa-solid fa-location-dot"></i> <?= e($m['city_name']) ?></span><?php endif; ?>
    </div>
  </div>
</a>
