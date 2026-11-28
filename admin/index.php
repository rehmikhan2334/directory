<?php
require '_init.php';

$stats = [
    ['fa-solid fa-users', db_val("SELECT COUNT(*) FROM users WHERE role='member'"), 'Total Members'],
    ['fa-solid fa-user-clock', $pendingMembers, 'Pending Members'],
    ['fa-solid fa-dollar-sign', money(db_val("SELECT COALESCE(SUM(amount),0) FROM invoices WHERE status='paid'")), 'Total Revenue'],
    ['fa-solid fa-inbox', db_val("SELECT COUNT(*) FROM leads"), 'Total Leads'],
    ['fa-solid fa-star', db_val("SELECT COUNT(*) FROM reviews"), 'Reviews'],
    ['fa-solid fa-newspaper', db_val("SELECT COUNT(*) FROM posts"), 'Posts'],
    ['fa-solid fa-folder-tree', db_val("SELECT COUNT(*) FROM categories"), 'Categories'],
    ['fa-solid fa-file-invoice', $pendingInvoices, 'Pending Invoices'],
];
$newMembers = db_all("SELECT u.*, p.company, p.logo, pl.name AS plan_name FROM users u
                      LEFT JOIN member_profiles p ON p.user_id = u.id LEFT JOIN plans pl ON pl.id = u.plan_id
                      WHERE u.role = 'member' ORDER BY u.id DESC LIMIT 8");
$byPlan = db_all("SELECT pl.name, COUNT(u.id) AS total FROM plans pl LEFT JOIN users u ON u.plan_id = pl.id AND u.role='member' GROUP BY pl.id ORDER BY pl.sort_order");

$pageTitle = 'Dashboard';
require '../includes/dash_header.php';
?>
<div class="grid grid-4 stats">
  <?php foreach ($stats as [$icon, $val, $label]): ?>
    <div class="card stat"><div class="stat-icon"><i class="<?= $icon ?>"></i></div><div><b><?= e($val) ?></b><span><?= e($label) ?></span></div></div>
  <?php endforeach; ?>
</div>

<div class="grid grid-2-1">
  <div class="card">
    <h2 class="card-title"><i class="fa-solid fa-user-plus"></i> Newest Members</h2>
    <table class="table">
      <tr><th>Business</th><th>Plan</th><th>Status</th><th>Joined</th></tr>
      <?php foreach ($newMembers as $m): ?>
        <tr>
          <td><div class="cell-user"><img src="<?= img_url($m['logo']) ?>" alt=""><div><a href="member_edit.php?id=<?= $m['id'] ?>"><b><?= e($m['company']) ?></b></a><br><span class="muted small"><?= e($m['name']) ?></span></div></div></td><td><?= e($m['plan_name']) ?></td>
          <td><span class="status s-<?= e($m['status']) ?>"><?= e($m['status']) ?></span></td>
          <td><?= date('M d, Y', strtotime($m['created_at'])) ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
  <div class="card">
    <h2 class="card-title"><i class="fa-solid fa-layer-group"></i> Members by Plan</h2>
    <?php foreach ($byPlan as $bp): ?>
      <div class="row-item"><?= e($bp['name']) ?> <b class="float-right"><?= (int)$bp['total'] ?></b></div>
    <?php endforeach; ?>
    <h2 class="card-title" style="margin-top:24px"><i class="fa-solid fa-bolt"></i> Quick Links</h2>
    <a class="btn btn-sm btn-block" href="member_edit.php">+ Add Member</a>
    <a class="btn btn-sm btn-block btn-light" href="reviews.php">Moderate Reviews</a>
    <a class="btn btn-sm btn-block btn-light" href="invoices.php">Pending Invoices</a>
  </div>
</div>
<?php require '../includes/dash_footer.php'; ?>
