<?php

declare(strict_types=1);

mysqli_report(MYSQLI_REPORT_OFF);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

ini_set('display_errors', '0');
ini_set('log_errors', '1');

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }

    throw new ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(static function (Throwable $e): void {
    http_response_code(500);
    error_log((string)$e);

    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $e->getMessage() . PHP_EOL);
        exit(1);
    }

    echo 'An unexpected error occurred.';
    exit;
});

$DB_HOST = '127.0.0.1';
$DB_NAME = 'barangay';
$DB_USER = 'root';
$DB_PASS = '';

$dsn = "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (Throwable $e) {
    error_log((string)$e);
    http_response_code(500);
    echo 'Database connection failed.';
    exit;
}

function h(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_validate(?string $token): void
{
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (!is_string($sessionToken) || !is_string($token) || $sessionToken === '' || !hash_equals($sessionToken, $token)) {
        http_response_code(400);
        echo 'Invalid CSRF token.';
        exit;
    }
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function require_login(): void
{
    if (empty($_SESSION['user']) || !is_array($_SESSION['user'])) {
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        $path = is_string($uri) ? (parse_url($uri, PHP_URL_PATH) ?: '') : '';
        $query = is_string($uri) ? (parse_url($uri, PHP_URL_QUERY) ?: '') : '';

        $next = $path;
        if ($query !== '') {
            $next .= '?' . $query;
        }

        if (!is_string($next) || $next === '' || !str_starts_with($next, '/BMIS/barangay-system/')) {
            $next = '/BMIS/barangay-system/admin/dashboard.php';
        }

        redirect('/BMIS/barangay-system/login.php?next=' . rawurlencode($next));
    }
}

function require_role(array $roles): void
{
    require_login();

    $role = $_SESSION['user']['role'] ?? null;
    if (!is_string($role) || !in_array($role, $roles, true)) {
        http_response_code(403);
        echo 'Forbidden.';
        exit;
    }
}

function current_user_id(): ?int
{
    $id = $_SESSION['user']['id'] ?? null;
    return is_int($id) ? $id : (is_numeric($id) ? (int)$id : null);
}
