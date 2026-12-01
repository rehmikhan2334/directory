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
        <?php foreach (plan_features($p) as [$label, $ok]): ?>
          <li class="<?= $ok ? '' : 'off' ?>"><i class="fa-solid <?= $ok ? 'fa-check' : 'fa-lock' ?>"></i> <?= e($label) ?></li>
        <?php endforeach; ?>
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
