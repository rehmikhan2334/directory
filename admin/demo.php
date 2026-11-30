<?php
// Demo data: count + one-click delete
require '_init.php';
if (!is_super_admin()) redirect('admin/index.php');
$demoUsers = (int)db_val("SELECT COUNT(*) FROM users WHERE is_demo = 1");
$demoReviews = (int)db_val("SELECT COUNT(*) FROM reviews WHERE is_demo = 1");
$demoAds = (int)db_val("SELECT COUNT(*) FROM ads WHERE advertiser LIKE '%demo%' OR title LIKE '%(demo)%'");

if (is_post()) {
    csrf_check();
    if (post('confirm_text') !== 'DELETE DEMO') {
        flash('error', 'Type DELETE DEMO to confirm.');
        redirect('admin/demo.php');
    }
    foreach (db_all("SELECT id FROM users WHERE is_demo = 1 AND role IN ('member','user')") as $u) delete_account($u['id']);
    db_exec("DELETE FROM users WHERE is_demo = 1 AND role = 'staff'");
    db_exec("DELETE FROM reviews WHERE is_demo = 1");
    db_exec("DELETE FROM ads WHERE advertiser LIKE '%demo%' OR title LIKE '%(demo)%'");
    db_exec("DELETE FROM leads WHERE email LIKE '%@example.com'");
    save_setting('demo_mode', '0');
    log_activity('Demo data deleted', $demoUsers . ' demo accounts');
    flash('success', 'All demo listings, accounts, reviews and ads were deleted. Your own data and settings are untouched.');
    redirect('admin/demo.php');
}
$pageTitle = 'Demo Data';
require '../includes/dash_header.php';
?>
<div class="card narrow-card">
  <h2><i class="fa-solid fa-flask"></i> Demo data</h2>
  <p>The site ships with fictional sample providers so you can see how everything looks. They are clearly labelled as demo data on the website while <b>demo mode</b> is on.</p>
  <ul>
    <li><b><?= $demoUsers ?></b> demo accounts (providers, users, staff)</li>
    <li><b><?= $demoReviews ?></b> demo reviews</li>
    <li><b><?= $demoAds ?></b> demo banner ads</li>
  </ul>
  <?php if ($demoUsers || $demoReviews || $demoAds): ?>
    <div class="alert alert-error">Deleting demo data is permanent. Real providers and users you added yourself are not affected. Your admin login, settings, plans, categories and pages are kept.</div>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <label>Type <b>DELETE DEMO</b> to confirm</label><input type="text" name="confirm_text" required autocomplete="off">
      <button class="btn btn-danger" type="submit"><i class="fa-solid fa-trash"></i> Delete all demo data</button>
    </form>
  <?php else: ?>
    <p class="muted">No demo data left. 🎉</p>
  <?php endif; ?>
</div>
<?php require '../includes/dash_footer.php'; ?>
