<?php // City card ($c with name, state_code, total, image) ?>
<a class="kcity" href="<?= url('search.php?city=' . (int)$c['id']) ?>">
  <span class="kcity-img"><img src="<?= e(city_image($c)) ?>" alt="<?= e($c['name']) ?>" loading="lazy"></span>
  <span class="kcity-body">
    <b><?= e($c['name']) ?><?= !empty($c['state_code']) ? ', ' . e($c['state_code']) : '' ?></b>
    <span><?= (int)($c['total'] ?? $c['n'] ?? 0) ?> provider<?= (int)($c['total'] ?? $c['n'] ?? 0) === 1 ? '' : 's' ?></span>
    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
  </span>
</a>
