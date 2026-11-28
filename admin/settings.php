<?php
require '_init.php';

$fields = [
    'site_name'            => ['Site Name', 'text'],
    'site_tagline'         => ['Tagline (homepage heading)', 'text'],
    'primary_color'        => ['Primary Color', 'color'],
    'currency'             => ['Currency Symbol', 'text'],
    'contact_email'        => ['Contact Email', 'email'],
    'per_page'             => ['Results per page', 'number'],
    'quote_max_matches'    => ['Quote request kitne members ko jaye', 'number'],
    'auto_approve_members' => ['Naye members auto-approve', 'bool'],
    'auto_approve_reviews' => ['Reviews auto-approve', 'bool'],
];

if (is_post()) {
    csrf_check();
    foreach ($fields as $key => [$label, $type]) {
        $val = $type === 'bool' ? (post($key) ? '1' : '0') : post($key);
        db_exec("INSERT INTO settings (skey, svalue) VALUES (?, ?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)", [$key, $val]);
    }
    flash('success', 'Settings save ho gayi.');
    redirect('admin/settings.php');
}

$pageTitle = 'Settings';
require '../includes/dash_header.php';
?>
<div class="card narrow-card">
  <form method="post" class="form">
    <?= csrf_field() ?>
    <?php foreach ($fields as $key => [$label, $type]): ?>
      <?php if ($type === 'bool'): ?>
        <label class="check"><input type="checkbox" name="<?= $key ?>" value="1" <?= setting($key) === '1' ? 'checked' : '' ?>> <?= e($label) ?></label>
      <?php else: ?>
        <label><?= e($label) ?></label>
        <input type="<?= $type ?>" name="<?= $key ?>" value="<?= e(setting($key)) ?>">
      <?php endif; ?>
    <?php endforeach; ?>
    <button class="btn" type="submit">Save Settings</button>
  </form>
</div>
<?php require '../includes/dash_footer.php'; ?>
