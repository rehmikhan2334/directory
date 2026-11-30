<?php
require '_init.php';

if (is_post()) {
    csrf_check();
    $new = $_POST['new_password'] ?? '';
    if (!password_verify($_POST['current_password'] ?? '', $me['password'])) {
        flash('error', 'Current password ghalat hai.');
    } elseif (strlen($new) < 6) {
        flash('error', 'Naya password kam az kam 6 characters ka ho.');
    } elseif ($new !== ($_POST['confirm_password'] ?? '')) {
        flash('error', 'Passwords match nahi kar rahe.');
    } else {
        db_exec("UPDATE users SET password = ? WHERE id = ?", [password_hash($new, PASSWORD_DEFAULT), (int)$me['id']]);
        flash('success', 'Password change ho gaya.');
    }
    redirect('account/password.php');
}

$pageTitle = 'Change Password';
$pageIcon = 'fa-solid fa-key';
require '../includes/account_header.php';
?>
<div class="card narrow-card">
  <form method="post" class="form">
    <?= csrf_field() ?>
    <label>Current Password</label><input type="password" name="current_password" required>
    <label>New Password</label><input type="password" name="new_password" required>
    <label>Confirm New Password</label><input type="password" name="confirm_password" required>
    <button class="btn" type="submit">Update Password</button>
  </form>
</div>
<?php require '../includes/account_footer.php'; ?>
