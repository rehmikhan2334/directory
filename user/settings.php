<?php
require '_init.php';
if (is_post()) {
    csrf_check();
    $a = post('action');
    if ($a === 'profile') {
        $name = post('name');
        if ($name === '') flash('error', 'Name is required.');
        else {
            db_exec("UPDATE users SET name = ? WHERE id = ?", [$name, (int)$me['id']]);
            if (!empty($_FILES['avatar']['name'])) {
                try { $img = upload_image('avatar', 'avatars'); } catch (Exception $ex) { $img = null; flash('error', $ex->getMessage()); }
                if ($img) { delete_upload($me['avatar'] ?? ''); db_exec("UPDATE users SET avatar = ? WHERE id = ?", [$img, (int)$me['id']]); }
            }
            flash('success', 'Profile updated.');
        }
    } elseif ($a === 'password') {
        $new = $_POST['new_password'] ?? '';
        if (!password_verify($_POST['current_password'] ?? '', $me['password'])) flash('error', 'Current password is incorrect.');
        elseif (strlen($new) < 8) flash('error', 'New password must be at least 8 characters.');
        elseif ($new !== ($_POST['confirm_password'] ?? '')) flash('error', 'Passwords do not match.');
        else { db_exec("UPDATE users SET password = ? WHERE id = ?", [password_hash($new, PASSWORD_DEFAULT), (int)$me['id']]); flash('success', 'Password changed.'); }
    } elseif ($a === 'delete') {
        if (!password_verify($_POST['confirm_delete_password'] ?? '', $me['password']) || post('confirm_text') !== 'DELETE') {
            flash('error', 'To delete your account, type DELETE and enter your current password.');
        } else {
            delete_account((int)$me['id']);
            $_SESSION = [];
            flash('success', 'Your account and personal data have been deleted.');
            redirect('index.php');
        }
    }
    redirect('user/settings.php');
}
$pageTitle = 'Account Settings';
$pageIcon = 'fa-solid fa-gear';
require '../includes/user_header.php';
?>
<div class="card narrow-card">
  <h3>Profile</h3>
  <form method="post" class="form" enctype="multipart/form-data">
    <?= csrf_field() ?><input type="hidden" name="action" value="profile">
    <label>Name</label><input type="text" name="name" value="<?= e($me['name']) ?>" required>
    <label>Email</label><input type="email" value="<?= e($me['email']) ?>" disabled>
    <label>Profile photo (optional)</label><input type="file" name="avatar" accept="image/*">
    <button class="btn" type="submit">Save profile</button>
  </form>
</div>
<div class="card narrow-card">
  <h3>Change password</h3>
  <form method="post" class="form">
    <?= csrf_field() ?><input type="hidden" name="action" value="password">
    <label>Current password</label><input type="password" name="current_password" required autocomplete="current-password">
    <label>New password</label><input type="password" name="new_password" minlength="8" required autocomplete="new-password">
    <label>Confirm new password</label><input type="password" name="confirm_password" minlength="8" required autocomplete="new-password">
    <button class="btn" type="submit">Update password</button>
  </form>
</div>
<div class="card narrow-card danger-zone">
  <h3><i class="fa-solid fa-triangle-exclamation"></i> Delete account</h3>
  <p class="muted small">This permanently deletes your account, saved providers and profile photo. Reviews you wrote are kept anonymously unless you delete them first on the My Reviews page. This cannot be undone.</p>
  <form method="post" class="form" onsubmit="return confirm('Permanently delete your account?')">
    <?= csrf_field() ?><input type="hidden" name="action" value="delete">
    <label>Type DELETE to confirm</label><input type="text" name="confirm_text" required autocomplete="off">
    <label>Current password</label><input type="password" name="confirm_delete_password" required>
    <button class="btn btn-danger" type="submit">Delete my account</button>
  </form>
</div>
<?php require '../includes/account_footer.php'; ?>
