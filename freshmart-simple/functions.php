<?php
/**
 * FreshMart Mini — shared helpers (no database code here; that's
 * db.php's job). Every page includes this right after db.php:
 *     require 'db.php';
 *     require 'functions.php';
 */
session_start();

/**
 * Escape a value before printing it into HTML. Used around every
 * single piece of user-entered or database text that gets echoed
 * (names, search terms, etc.) so it can't be used to inject HTML
 * or JavaScript into the page (XSS).
 */
function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Who is logged in, if anyone. login_check.php is the only place
 * that writes $_SESSION['user'], and it only ever stores the three
 * fields below — never the password hash — so every other page can
 * read "who is this" without a database query.
 */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

/** Bounce guests back to the login page. */
function require_login(): void
{
    if (!current_user()) {
        header('Location: login.php');
        exit();
    }
}

/** Like require_login(), but also demands a specific role. */
function require_role(string $role): void
{
    require_login();
    if (current_user()['role'] !== $role) {
        http_response_code(403);
        echo 'You are not allowed to see this page.';
        exit();
    }
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit();
}
