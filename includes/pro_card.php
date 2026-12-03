<?php // Ketamine-style business card ($m = member_select_sql row) ?>
<div class="pro-card">
  <?php if (!empty($m['featured'])): ?><span class="pill pill-accent"><i class="fa-solid fa-crown"></i> Featured</span><?php elseif (!empty($m['verified'])): ?><span class="pill"><i class="fa-solid fa-circle-check"></i> Verified</span><?php endif; ?>
  <a href="<?= url('profile.php?slug=' . urlencode($m['slug'])) ?>"><img class="pro-logo" src="<?= img_sized($m['logo'], 128) ?>" alt="<?= e($m['company']) ?>" loading="lazy" decoding="async"></a>
  <h3 title="<?= e($m['company']) ?>"><?= e($m['company']) ?></h3>
  <div class="loc"><i class="fa-solid fa-location-dot" style="color:var(--primary)"></i> <?= e($m['city_name'] ?: '—') ?></div>
  <div class="rating"><?= stars($m['avg_rating'] ?? 0) ?> <b><?= number_format((float)($m['avg_rating'] ?? 0), 1) ?></b> <span class="muted">(<?= (int)($m['review_count'] ?? 0) ?>)</span></div>
  <a class="btn btn-light btn-sm" href="<?= url('profile.php?slug=' . urlencode($m['slug'])) ?>">View Profile</a>
</div>
