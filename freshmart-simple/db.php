<?php
/**
 * FreshMart Mini — database connection + tiny query helpers.
 * --------------------------------------------------------------
 * Every page that touches the database starts with:
 *     require 'db.php';
 * which gives it $conn, plus three helper functions below.
 *
 * SECURITY — this is the one rule that matters most in this whole
 * project: we NEVER build SQL by gluing user input into a string.
 * Every single query (in every file) uses a prepared statement —
 * the SQL text (with ? placeholders) is sent to MySQL first, and
 * the actual values are bound afterwards. That separation is what
 * makes SQL injection impossible here: a value can never be
 * interpreted as SQL syntax, no matter what a user types into a
 * form or URL.
 */

$DB_HOST = 'localhost';
$DB_NAME = 'freshmart_mini';
$DB_USER = 'root';
$DB_PASS = '';

$conn = mysqli_connect($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if (!$conn) {
    die('Database connection failed: ' . mysqli_connect_error());
}
mysqli_set_charset($conn, 'utf8mb4');

/**
 * Run a SELECT and return every row as an array.
 * $types is the mysqli bind-param type string, e.g. 'si' for
 * (string, int) — only needed when $params is not empty.
 */
function db_select(string $sql, string $types = '', array $params = []): array
{
    global $conn;
    $stmt = mysqli_prepare($conn, $sql);
    if ($params) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    mysqli_stmt_close($stmt);
    return $rows;
}

/** Same as db_select() but for when you only expect zero or one row. */
function db_select_one(string $sql, string $types = '', array $params = []): ?array
{
    $rows = db_select($sql, $types, $params);
    return $rows[0] ?? null;
}

/**
 * Run an INSERT / UPDATE / DELETE. Returns the executed statement
 * so the caller can read mysqli_insert_id($conn) or
 * mysqli_stmt_affected_rows($stmt) if it needs to, then must close
 * it with mysqli_stmt_close($stmt).
 */
function db_run(string $sql, string $types = '', array $params = []): mysqli_stmt
{
    global $conn;
    $stmt = mysqli_prepare($conn, $sql);
    if ($params) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    return $stmt;
}
