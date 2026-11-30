<?php
// Plan cards with Monthly / Yearly toggle (plans.php, join.php). Needs $plans.
$hasYearly = (bool)array_filter($plans, fn($p) => (float)($p['price_yearly'] ?? 0) > 0);
?>
<?php if ($hasYearly): ?>
<div class="cycle-toggle" role="group" aria-label="Billing cycle">
  <button type="button" class="active" data-cycle="monthly">Monthly</button>
  <button type="button" data-cycle="yearly">Yearly <span class="save">Save up to 2 months</span></button>
</div>
<?php endif; ?>
<div class="grid grid-<?= min(3, max(1, count($plans))) ?> plans">
  <?php foreach ($plans as $p):
      $feat = trim((string)($p['features_text'] ?? '')) !== '' ? array_filter(array_map('trim', preg_split('/\r?\n/', $p['features_text']))) : null;
      $yr = (float)($p['price_yearly'] ?? 0); ?>
    <div class="card plan<?= $p['featured'] ? ' plan-pop' : '' ?>">
      <?php if ($p['featured']): ?><span class="plan-ribbon"><i class="fa-solid fa-crown"></i> Most Popular</span><?php endif; ?>
      <h3><?= e($p['name']) ?></h3>
      <p class="muted" style="margin:0"><?= e($p['description']) ?></p>
      <?php if ($p['price'] > 0): ?>
        <div class="price" data-show="monthly"><?= money($p['price']) ?> <small>/ month</small></div>
        <?php if ($yr > 0): ?><div class="price" data-show="yearly" hidden><?= money($yr) ?> <small>/ year</small></div><?php endif; ?>
      <?php else: ?>
        <div class="price">Free <small>forever</small></div>
      <?php endif; ?>
      <a class="btn btn-block <?= $p['featured'] ? '' : 'btn-light' ?>" data-plan-link href="<?= url('register.php?plan=' . $p['id']) ?>">Get started with <?= e($p['name']) ?></a>
      <ul class="features">
        <?php if ($feat): foreach ($feat as $f): ?>
          <li><i class="fa-solid fa-check"></i> <?= e($f) ?></li>
        <?php endforeach; else: ?>
          <li><i class="fa-solid fa-check"></i> Provider profile page</li>
          <li><i class="fa-solid fa-check"></i> <?= (int)$p['max_photos'] ?> gallery photos</li>
          <li><i class="fa-solid fa-check"></i> <?= (int)$p['max_categories'] ?> categor<?= $p['max_categories'] == 1 ? 'y' : 'ies' ?></li>
          <li class="<?= $p['show_contact'] ? '' : 'off' ?>"><i class="fa-solid <?= $p['show_contact'] ? 'fa-check' : 'fa-xmark' ?>"></i> Phone &amp; website displayed</li>
          <li class="<?= $p['receive_leads'] ? '' : 'off' ?>"><i class="fa-solid <?= $p['receive_leads'] ? 'fa-check' : 'fa-xmark' ?>"></i> Receive patient enquiries</li>
          <li class="<?= $p['featured'] ? '' : 'off' ?>"><i class="fa-solid <?= $p['featured'] ? 'fa-check' : 'fa-xmark' ?>"></i> Featured on homepage</li>
        <?php endif; ?>
      </ul>
    </div>
  <?php endforeach; ?>
</div>
<script>
(function(){ var t = document.querySelector('.cycle-toggle'); if (!t) return;
  t.addEventListener('click', function(e){ var b = e.target.closest('button'); if (!b) return; var c = b.dataset.cycle;
    t.querySelectorAll('button').forEach(function(x){ x.classList.toggle('active', x === b); });
    document.querySelectorAll('.plans .plan').forEach(function(card){
      var y = card.querySelector('[data-show="yearly"]'), m = card.querySelector('[data-show="monthly"]');
      if (m) { m.hidden = c === 'yearly' && !!y; } if (y) y.hidden = c !== 'yearly';
      var a = card.querySelector('[data-plan-link]'); a.href = a.href.replace(/&cycle=\w+/, '') + (c === 'yearly' && y ? '&cycle=yearly' : '');
    }); });
})();
</script>
