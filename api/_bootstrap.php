<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json; charset=utf-8');

function json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function json_error(string $message, int $status = 400): void
{
    json_response(['ok' => false, 'error' => $message], $status);
}

function get_bearer_token(): ?string
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if (!is_string($header) || $header === '') {
        return null;
    }

    if (!preg_match('/^Bearer\s+(\S+)$/i', $header, $m)) {
        return null;
    }

    return $m[1] ?? null;
}

function require_api_user(PDO $pdo): array
{
    $token = get_bearer_token();
    if (!is_string($token) || $token === '') {
        json_error('Unauthorized', 401);
    }

    $hash = hash('sha256', $token);

    $stmt = $pdo->prepare('SELECT t.id AS token_id, rl.id, rl.username, rl.resident_id, rl.is_active,
        r.first_name, r.middle_name, r.last_name
        FROM api_tokens t
        INNER JOIN resident_logins rl ON rl.id = t.login_id
        INNER JOIN residents r ON r.id = rl.resident_id
        WHERE t.token_hash = :h
        LIMIT 1');
    $stmt->execute([':h' => $hash]);
    $user = $stmt->fetch();

    if (!$user || (int)$user['is_active'] !== 1) {
        json_error('Unauthorized', 401);
    }

    $pdo->prepare('UPDATE api_tokens SET last_used_at = NOW() WHERE id = :id')->execute([':id' => (int)$user['token_id']]);

    $fullName = trim((string)$user['first_name'] . ' ' . (string)($user['middle_name'] ?? '') . ' ' . (string)$user['last_name']);

    return [
        'id' => (int)$user['id'],
        'username' => (string)$user['username'],
        'full_name' => $fullName,
        'role' => 'resident',
        'resident_id' => (int)$user['resident_id'],
    ];
}

function read_json_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') {
        return [];
    }

    $data = json_decode($raw, true);
    if (!is_array($data)) {
        json_error('Invalid JSON body', 400);
    }

    return $data;
}
