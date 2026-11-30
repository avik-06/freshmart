<?php
/**
 * PIPELINE STEP 1a — Login form.
 * This file only ever shows the form; login_check.php (the next
 * file) is what actually checks the password and starts the
 * session. Splitting "show the form" from "handle the submit"
 * into two files keeps each one doing exactly one job.
 */
require 'db.php';
require 'functions.php';

if (current_user()) {
    redirect('products.php');
}

$error = $_GET['error'] ?? '';

require 'header.php';
?>
<h1 class="h3 mb-3">Login</h1>
<?php if ($error !== ''): ?>
    <p class="error"><?= h($error) ?></p>
<?php endif; ?>
<form method="post" action="login_check.php" class="col-sm-6">
    <div class="mb-3">
        <label class="form-label">Phone</label>
        <input type="text" name="phone" class="form-control" required autofocus>
    </div>
    <div class="mb-3">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" required>
    </div>
    <button type="submit" class="btn btn-primary">Login</button>
    <a href="register.php" class="btn btn-link">Create an account</a>
</form>
<!-- <p><small>Demo logins (password <code>pass123</code> for both): staff
phone <code>9000000001</code>, customer phone <code>9100000001</code>.</small></p> -->
<?php require 'footer.php'; ?>
