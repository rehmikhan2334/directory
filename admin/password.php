<?php
require '_init.php';

if (is_post()) {
    csrf_check();
    $new = $_POST['new_password'] ?? '';
    if (!password_verify($_POST['current_password'] ?? '', $me['password'])) {
        flash('error', 'Current password ghalat hai.');
    } elseif (strlen($new) < 8) {
        flash('error', 'Admin password kam az kam 8 characters ka ho.');
    } elseif ($new !== ($_POST['confirm_password'] ?? '')) {
        flash('error', 'Passwords match nahi kar rahe.');
    } else {
        db_exec("UPDATE users SET password = ?, email = ? WHERE id = ?",
            [password_hash($new, PASSWORD_DEFAULT), valid_email(post('email')) ? strtolower(post('email')) : $me['email'], (int)$me['id']]);
        flash('success', 'Admin login update ho gaya.');
    }
    redirect('admin/password.php');
}

$pageTitle = 'Change Password';
require '../includes/dash_header.php';
?>
<div class="card narrow-card">
  <form method="post" class="form">
    <?= csrf_field() ?>
    <label>Admin Email</label><input type="email" name="email" value="<?= e($me['email']) ?>">
    <label>Current Password</label><input type="password" name="current_password" required>
    <label>New Password</label><input type="password" name="new_password" required>
    <label>Confirm New Password</label><input type="password" name="confirm_password" required>
    <button class="btn" type="submit">Update</button>
  </form>
</div>
<?php require '../includes/dash_footer.php'; ?>
