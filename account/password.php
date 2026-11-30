<?php
require '_init.php';

if (is_post()) {
    csrf_check();
    if (post('action') === 'delete') {
        if (!password_verify($_POST['confirm_delete_password'] ?? '', $me['password']) || post('confirm_text') !== 'DELETE') {
            flash('error', 'To delete your account, type DELETE and enter your current password.');
            redirect('account/password.php');
        }
        log_activity('Account deleted by member', $me['email']);
        delete_account((int)$me['id']);
        $_SESSION = [];
        flash('success', 'Your account, listing and uploaded files have been deleted.');
        redirect('index.php');
    }
    $new = $_POST['new_password'] ?? '';
    if (!password_verify($_POST['current_password'] ?? '', $me['password'])) {
        flash('error', 'Current password is incorrect.');
    } elseif (strlen($new) < 8) {
        flash('error', 'New password must be at least 8 characters.');
    } elseif ($new !== ($_POST['confirm_password'] ?? '')) {
        flash('error', 'Passwords do not match.');
    } else {
        db_exec("UPDATE users SET password = ? WHERE id = ?", [password_hash($new, PASSWORD_DEFAULT), (int)$me['id']]);
        flash('success', 'Password changed.');
    }
    redirect('account/password.php');
}

$pageTitle = 'Password & Security';
$pageIcon = 'fa-solid fa-key';
require '../includes/account_header.php';
?>
<div class="card narrow-card">
  <h3>Change password</h3>
  <form method="post" class="form">
    <?= csrf_field() ?>
    <label>Current password</label><input type="password" name="current_password" required autocomplete="current-password">
    <label>New password</label><input type="password" name="new_password" minlength="8" required autocomplete="new-password">
    <label>Confirm new password</label><input type="password" name="confirm_password" minlength="8" required autocomplete="new-password">
    <button class="btn" type="submit">Update password</button>
  </form>
</div>
<div class="card narrow-card danger-zone">
  <h3><i class="fa-solid fa-triangle-exclamation"></i> Delete account</h3>
  <p class="muted small">Permanently deletes your login, provider listing, photos, posts and chats. Invoices are removed with the account; cancel any paid subscription first on the Plan &amp; Billing page. This cannot be undone.</p>
  <form method="post" class="form" onsubmit="return confirm('Permanently delete your account and listing?')">
    <?= csrf_field() ?><input type="hidden" name="action" value="delete">
    <label>Type DELETE to confirm</label><input type="text" name="confirm_text" required autocomplete="off">
    <label>Current password</label><input type="password" name="confirm_delete_password" required>
    <button class="btn btn-danger" type="submit">Delete my account</button>
  </form>
</div>
<?php require '../includes/account_footer.php'; ?>
