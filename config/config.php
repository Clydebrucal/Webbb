<?php

/* Initializes the database and session, and defines shared authentication and response helpers. */
declare(strict_types=1);
session_start();

$host = 'localhost';
$dbname = 'beanstack';
$dbuser = 'root';
$dbpass = '';

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
        $dbuser,
        $dbpass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    $pdo->exec("SET time_zone = '+08:00'");
} catch (PDOException $e) {
    http_response_code(500);
    exit('Database connection failed. Start MySQL in XAMPP and run setup.php first.');
}

/** Escapes a value for safe insertion into HTML text or attributes. */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
/** Accepts valid email addresses only when their domain is gmail.com. */
function is_valid_gmail_address(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false
        && strtolower(substr($email, -10)) === '@gmail.com';
}
/** Returns the session's CSRF token, creating one when needed. */
function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
/** Validates a submitted CSRF token using a constant-time comparison. */
function csrf_token_is_valid($token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && is_string($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}
/** Reports whether the session contains an authenticated user ID. */
function logged_in(): bool
{
    return isset($_SESSION['user_id']);
}
/** Redirects unauthenticated requests to the sign-in page. */
function require_login(): void
{
    if (!logged_in()) {
        header('Location: login.php');
        exit;
    }
}
/** Reports whether the current session has the administrator role. */
function is_admin(): bool
{
    return ($_SESSION['role'] ?? '') === 'admin';
}
/** Reports whether the current session has the staff role. */
function is_staff(): bool
{
    return ($_SESSION['role'] ?? '') === 'staff';
}
/** Stops requests unless the signed-in user has the administrator role. */
function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        exit('Access denied. This page is for administrators only.');
    }
}
/** Stops requests unless the signed-in user has the staff role. */
function require_staff(): void
{
    require_login();
    if (!is_staff()) {
        http_response_code(403);
        exit('Access denied. This page is for staff members only.');
    }
}
/** Stores a flash message and its presentation type in the session. */
function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}
/** Sends the browser to the given URL and terminates the current request. */
function redirect(string $url): never
{
    header("Location: {$url}");
    exit;
}
