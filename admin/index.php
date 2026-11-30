<?php
require '_init.php';

$stats = [
    ['fa-solid fa-user-doctor', db_val("SELECT COUNT(*) FROM users WHERE role='member' AND status='active'"), 'Active Providers', 'members.php'],
    ['fa-regular fa-user', db_val("SELECT COUNT(*) FROM users WHERE role='user'"), 'Patient Accounts', 'users.php'],
    ['fa-solid fa-user-clock', $pendingMembers, 'Pending Approvals', 'members.php?status=pending'],
    ['fa-solid fa-shield-halved', db_val("SELECT COUNT(*) FROM verification_requests WHERE status='pending'"), 'Verification Requests', 'verifications.php'],
    ['fa-solid fa-arrows-rotate', db_val("SELECT COUNT(*) FROM users WHERE role='member' AND subscription_status='active' AND plan_id <> ?", [free_plan_id()]), 'Active Subscriptions', 'invoices.php'],
    ['fa-solid fa-dollar-sign', money(db_val("SELECT COALESCE(SUM(amount),0) FROM invoices WHERE status='paid' AND paid_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)")), 'Revenue (30 days)', 'invoices.php?status=paid'],
    ['fa-solid fa-inbox', db_val("SELECT COUNT(*) FROM leads WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)"), 'Enquiries (30 days)', 'leads.php'],
    ['fa-solid fa-star', $pendingReviews, 'Reviews to Moderate', 'reviews.php'],
    ['fa-regular fa-flag', db_val("SELECT COUNT(*) FROM listing_reports WHERE status='open'"), 'Open Listing Reports', 'listing_reports.php'],
    ['fa-regular fa-comments', db_val("SELECT COUNT(*) FROM post_comments WHERE status='pending'"), 'Comments to Moderate', 'blog.php?tab=comments'],
    ['fa-regular fa-envelope', db_val("SELECT COUNT(*) FROM subscribers WHERE status='active'"), 'Newsletter Subscribers', 'subscribers.php'],
    ['fa-solid fa-file-invoice', $pendingInvoices, 'Pending Invoices', 'invoices.php?status=pending'],
];
$newMembers = db_all("SELECT u.*, p.company, p.logo, pl.name AS plan_name FROM users u
                      LEFT JOIN member_profiles p ON p.user_id = u.id LEFT JOIN plans pl ON pl.id = u.plan_id
                      WHERE u.role = 'member' ORDER BY u.id DESC LIMIT 8");
$byPlan = db_all("SELECT pl.name, COUNT(u.id) AS total FROM plans pl LEFT JOIN users u ON u.plan_id = pl.id AND u.role='member' GROUP BY pl.id ORDER BY pl.sort_order");

$pageTitle = 'Dashboard';
require '../includes/dash_header.php';
?>
<div class="grid grid-4 stats">
  <?php foreach ($stats as [$icon, $val, $label, $link]): ?>
    <a class="card stat" href="<?= $link ?>" style="color:inherit"><div class="stat-icon"><i class="<?= $icon ?>"></i></div><div><b><?= e($val) ?></b><span><?= e($label) ?></span></div></a>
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
