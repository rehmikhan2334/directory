<?php
require '_init.php';
$saved = saved_providers((int)$me['id']);
$pageTitle = 'Saved Providers';
$pageIcon = 'fa-regular fa-heart';
require '../includes/user_header.php';
?>
<div class="card">
<?php if (!$saved): ?>
  <p class="muted">No saved providers yet. Browse the directory and tap the heart on any provider to save it.</p>
  <a class="btn" href="<?= url('search.php') ?>">Find a provider</a>
<?php else: ?>
  <div class="grid grid-3"><?php foreach ($saved as $m) include '../includes/pro_card.php'; ?></div>
<?php endif; ?>
</div>
<?php require '../includes/account_footer.php'; ?>
