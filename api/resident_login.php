<?php
require_once __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed', 405);
}

$data = read_json_body();
$username = trim((string)($data['username'] ?? ''));
$password = (string)($data['password'] ?? '');

if ($username === '' || $password === '') {
    json_error('Username and password are required.', 422);
}

$stmt = $pdo->prepare('SELECT rl.id, rl.username, rl.password, rl.resident_id, rl.is_active, r.first_name, r.middle_name, r.last_name
    FROM resident_logins rl
    INNER JOIN residents r ON r.id = rl.resident_id
    WHERE rl.username = :u
    LIMIT 1');
$stmt->execute([':u' => $username]);
$user = $stmt->fetch();

if (!$user || (int)$user['is_active'] !== 1 || !password_verify($password, (string)$user['password'])) {
    json_error('Invalid credentials.', 401);
}

$token = bin2hex(random_bytes(32));
$hash = hash('sha256', $token);

$pdo->prepare('INSERT INTO api_tokens (login_id, token_hash) VALUES (:lid, :h)')
    ->execute([':lid' => (int)$user['id'], ':h' => $hash]);

$fullName = trim((string)$user['first_name'] . ' ' . (string)($user['middle_name'] ?? '') . ' ' . (string)$user['last_name']);

json_response([
    'ok' => true,
    'token' => $token,
    'user' => [
        'id' => (int)$user['id'],
        'username' => (string)$user['username'],
        'full_name' => $fullName,
        'role' => 'resident',
        'resident_id' => (int)$user['resident_id'],
    ],
]);
