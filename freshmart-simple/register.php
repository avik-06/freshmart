<?php
/**
 * PIPELINE STEP 0 — Customer sign-up.
 * Unlike login, this one file does both jobs: GET shows the form,
 * POST creates the account. Only customers can self-register here;
 * the one staff account is created directly by schema.sql, which
 * keeps "who can accept orders" out of a public form.
 *
 * After creating the account, a new customer is sent to
 * addresses.php?first=1 — a chance to add a delivery address right
 * away, with a Skip link if they'd rather do it later. That one
 * page also handles adding addresses afterward and picking one at
 * checkout, so address-adding logic only lives in one place.
 */
require 'db.php';
require 'functions.php';

$error = '';
$name = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name === '' || $phone === '' || $password === '') {
        $error = 'All fields are required.';
    } else {
        // Prepared statement again: the phone number a user typed
        // can never break out of this SQL.
        $existing = db_select_one('SELECT id FROM users WHERE phone = ?', 's', [$phone]);
        if ($existing) {
            $error = 'That phone number is already registered.';
        } else {
            // password_hash() makes a salted bcrypt hash. We store
            // only this hash — never the raw password — so even a
            // leaked database does not hand out passwords directly.
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = db_run(
                "INSERT INTO users (role, name, phone, password_hash) VALUES ('customer', ?, ?, ?)",
                'sss',
                [$name, $phone, $hash]
            );
            $userId = (int) mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);

            // Log the new customer straight in, same as login_check.php would.
            $_SESSION['user'] = ['id' => $userId, 'role' => 'customer', 'name' => $name];
            redirect('addresses.php?first=1');
        }
    }
}

require 'header.php';
?>
<h1 class="h3 mb-3">Create account</h1>
<?php if ($error !== ''): ?>
    <p class="error"><?= h($error) ?></p>
<?php endif; ?>
<form method="post" action="register.php" class="col-sm-6">
    <div class="mb-3">
        <label class="form-label">Name</label>
        <input type="text" name="name" class="form-control" value="<?= h($name) ?>" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Phone</label>
        <input type="text" name="phone" class="form-control" value="<?= h($phone) ?>" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" required>
    </div>
    <button type="submit" class="btn btn-primary">Create account</button>
    <a href="login.php" class="btn btn-link">Login</a>
</form>
<?php require 'footer.php'; ?>
