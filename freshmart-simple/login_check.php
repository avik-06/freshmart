<?php
/**
 * PIPELINE STEP 1b — Verify credentials and start the session.
 * Reached only by the POST from login.php's form.
 *
 * SECURITY:
 *  - The phone number is looked up with a prepared statement
 *    (db_select_one, see db.php), so it is impossible for a typed
 *    phone number to be interpreted as SQL.
 *  - Passwords are never stored in plain text. password_verify()
 *    checks the submitted password against the bcrypt hash that
 *    register.php (or schema.sql's seed data) saved — the plain
 *    password itself is never kept anywhere.
 */
require 'db.php';
require 'functions.php';

$phone = trim($_POST['phone'] ?? '');
$password = $_POST['password'] ?? '';

$user = db_select_one(
    'SELECT id, role, name, password_hash FROM users WHERE phone = ?',
    's',
    [$phone]
);

if (!$user || !password_verify($password, $user['password_hash'])) {
    redirect('login.php?error=' . urlencode('Phone or password is wrong.'));
}

// Only the fields other pages need go into the session — the
// password hash itself never leaves the database row.
$_SESSION['user'] = [
    'id' => (int) $user['id'],
    'role' => $user['role'],
    'name' => $user['name'],
];

// Customers land on the shop; staff land on the orders they need to
// act on next (module M5/M6's "accept order" step).
redirect($user['role'] === 'customer' ? 'products.php' : 'staff_orders.php');
