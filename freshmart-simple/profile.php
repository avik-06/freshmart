<?php
/**
 * Account profile — view your own name/phone/role, and change your
 * password. Works the same for customers and staff.
 */
require 'db.php';
require 'functions.php';
require_login();

$me = current_user();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    $user = db_select_one('SELECT password_hash FROM users WHERE id = ?', 'i', [$me['id']]);

    if (!password_verify($currentPassword, $user['password_hash'])) {
        $error = 'Current password is wrong.';
    } elseif (strlen($newPassword) < 6) {
        $error = 'New password must be at least 6 characters.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'New password and confirmation do not match.';
    } else {
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        db_run('UPDATE users SET password_hash = ? WHERE id = ?', 'si', [$hash, $me['id']]);
        $success = 'Password changed.';
    }
}

// Re-read the account's own row fresh, rather than trusting the
// (deliberately minimal) fields already sitting in the session.
$account = db_select_one('SELECT name, phone, role FROM users WHERE id = ?', 'i', [$me['id']]);

require 'header.php';
?>
<h1 class="h3 mb-3">Your profile</h1>
<p><strong>Name:</strong> <?= h($account['name']) ?></p>
<p><strong>Phone:</strong> <?= h($account['phone']) ?></p>
<p><strong>Role:</strong> <?= h(ucfirst($account['role'])) ?></p>

<h2 class="h5 mt-4">Change password</h2>
<?php if ($error !== ''): ?>
    <p class="error"><?= h($error) ?></p>
<?php endif; ?>
<?php if ($success !== ''): ?>
    <p><strong><?= h($success) ?></strong></p>
<?php endif; ?>
<form method="post" action="profile.php" class="col-sm-6">
    <div class="mb-3">
        <label class="form-label">Current password</label>
        <input type="password" name="current_password" class="form-control" required>
    </div>
    <div class="mb-3">
        <label class="form-label">New password</label>
        <input type="password" name="new_password" class="form-control" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Confirm new password</label>
        <input type="password" name="confirm_password" class="form-control" required>
    </div>
    <button type="submit" class="btn btn-primary">Change password</button>
</form>
<?php require 'footer.php'; ?>
