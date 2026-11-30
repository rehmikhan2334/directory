<?php
require '_init.php';
$rows = db_all("SELECT l.*, GROUP_CONCAT(p.company SEPARATOR ', ') AS companies, MIN(p.slug) AS slug
                FROM leads l LEFT JOIN lead_matches lm ON lm.lead_id = l.id LEFT JOIN member_profiles p ON p.user_id = lm.member_id
                WHERE l.user_id = ? GROUP BY l.id ORDER BY l.id DESC", [(int)$me['id']]);
$pageTitle = 'My Enquiries';
$pageIcon = 'fa-regular fa-paper-plane';
require '../includes/user_header.php';
?>
<div class="card">
  <p class="muted small">Enquiries you've sent to providers while logged in. Providers reply directly by email or phone.</p>
  <?php if (!$rows): ?><p class="muted">No enquiries yet.</p><?php else: ?>
  <div class="table-wrap"><table class="table"><thead><tr><th>Date</th><th>Sent to</th><th>Message</th></tr></thead><tbody>
  <?php foreach ($rows as $l): ?>
    <tr><td style="white-space:nowrap"><?= date('M j, Y', strtotime($l['created_at'])) ?></td>
      <td><?= $l['companies'] ? e($l['companies']) : '<span class="muted">Awaiting match</span>' ?></td>
      <td><?= nl2br(e($l['message'])) ?></td></tr>
  <?php endforeach; ?>
  </tbody></table></div><?php endif; ?>
</div>
<?php require '../includes/account_footer.php'; ?>
