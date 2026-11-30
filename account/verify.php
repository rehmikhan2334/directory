<?php
// Verification request: provider submits licence details, admin reviews
require '_init.php';
$id = (int)$me['id'];
$last = db_one("SELECT * FROM verification_requests WHERE member_id = ? ORDER BY id DESC LIMIT 1", [$id]);
if (is_post() && empty($myProfile['verified']) && (!$last || $last['status'] !== 'pending')) {
    csrf_check();
    $f = ['licence_type' => post('licence_type'), 'licence_number' => post('licence_number'), 'clinician_name' => post('clinician_name')];
    if (in_array('', $f, true) || !post('confirm')) {
        flash('error', 'Please fill in the clinician name, licence type and number, and confirm the statement.');
    } else {
        $lookup = post('lookup_url');
        if ($lookup !== '' && !preg_match('#^https?://#i', $lookup)) $lookup = 'https://' . $lookup;
        db_exec("INSERT INTO verification_requests (member_id, licence_type, licence_number, licence_state, clinician_name, lookup_url, notes) VALUES (?, ?, ?, ?, ?, ?, ?)",
            [$id, mb_substr($f['licence_type'], 0, 120), mb_substr($f['licence_number'], 0, 120), strtoupper(substr(post('licence_state'), 0, 2)), mb_substr($f['clinician_name'], 0, 190), mb_substr($lookup, 0, 255), mb_substr(post('notes'), 0, 2000)]);
        foreach (db_all("SELECT id FROM users WHERE role = 'admin'") as $a) notify($a['id'], 'Verification request: ' . ($myProfile['company'] ?? $me['name']), '', 'admin/verifications.php', 'fa-solid fa-shield-halved');
        log_activity('Verification requested', $myProfile['company'] ?? $me['email']);
        flash('success', 'Thanks! Your verification request was sent. We usually review requests within a few business days.');
    }
    redirect('account/verify.php');
}
$history = db_all("SELECT * FROM verification_requests WHERE member_id = ? ORDER BY id DESC", [$id]);
$states = db_all("SELECT code, name FROM states ORDER BY name");
$pageTitle = 'Verification';
$pageIcon = 'fa-solid fa-shield-halved';
require '../includes/account_header.php';
?>
<?php if (!empty($myProfile['verified'])): ?>
  <div class="verify-hero ok"><i class="fa-solid fa-circle-check"></i><div><h2>Your listing is verified</h2><p>Patients see a verified badge on your profile and in search results. Keep your licence details up to date — contact us if anything changes.</p></div></div>
<?php elseif ($last && $last['status'] === 'pending'): ?>
  <div class="verify-hero wait"><i class="fa-regular fa-hourglass-half"></i><div><h2>Request under review</h2><p>Submitted <?= time_ago($last['created_at']) ?>. We'll notify you as soon as our team has checked your licence details.</p></div></div>
<?php else: ?>
  <?php if ($last && $last['status'] === 'rejected'): ?><div class="alert alert-error">Your last request was not approved<?= $last['admin_note'] ? ': ' . e($last['admin_note']) : '' ?>. You can submit updated details below.</div><?php endif; ?>
  <div class="grid grid-2" style="align-items:start">
    <div class="panel" style="margin:0"><div class="panel-head"><h2>Request verification</h2></div><div class="panel-body">
      <form method="post" class="form">
        <?= csrf_field() ?>
        <label>Supervising clinician's full name *</label><input type="text" name="clinician_name" required>
        <div class="form-row">
          <div><label>Licence type *</label><input type="text" name="licence_type" placeholder="e.g. MD, DO, NP, LCSW" required></div>
          <div><label>Licence number *</label><input type="text" name="licence_number" required></div>
        </div>
        <label>Issuing state</label><select name="licence_state"><option value="">Select</option><?php foreach ($states as $s): ?><option value="<?= $s['code'] ?>" <?= ($myProfile['state_code'] ?? '') === $s['code'] ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select>
        <label>Public licence look-up link (optional)</label><input type="url" name="lookup_url" placeholder="https://… state board look-up page">
        <label>Notes for our team (optional)</label><textarea name="notes" rows="3"></textarea>
        <label class="check"><input type="checkbox" name="confirm" value="1" required> I confirm these details are accurate and that I'm authorised to submit them for this practice.</label>
        <button class="btn" type="submit">Submit for review</button>
      </form>
    </div></div>
    <div class="panel" style="margin:0"><div class="panel-head"><h2>How verification works</h2></div><div class="panel-body">
      <ol class="steps-list">
        <li><b>Submit</b> your clinician's licence details.</li>
        <li><b>We check</b> the licence against the issuing board's public look-up.</li>
        <li><b>Badge goes live</b> on your profile and in search once approved.</li>
      </ol>
      <p class="small muted">The badge means we reviewed licence details. It does not endorse any treatment or outcome. We may remove it if a licence lapses.</p>
    </div></div>
  </div>
<?php endif; ?>
<?php if ($history): ?>
<div class="panel" style="margin-top:24px"><div class="panel-head"><h2>Request history</h2></div><div class="panel-body table-wrap">
  <table class="table"><tr><th>Date</th><th>Clinician</th><th>Licence</th><th>Status</th><th>Note</th></tr>
  <?php foreach ($history as $h): ?><tr><td><?= date('M j, Y', strtotime($h['created_at'])) ?></td><td><?= e($h['clinician_name']) ?></td><td><?= e($h['licence_type'] . ' ' . $h['licence_number'] . ($h['licence_state'] ? ' (' . $h['licence_state'] . ')' : '')) ?></td><td><span class="status s-<?= e($h['status']) ?>"><?= e($h['status']) ?></span></td><td><?= e($h['admin_note']) ?></td></tr><?php endforeach; ?>
  </table></div></div>
<?php endif; ?>
<?php require '../includes/account_footer.php'; ?>
