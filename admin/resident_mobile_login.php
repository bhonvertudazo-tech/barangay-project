<?php
require_once __DIR__ . '/../includes/config.php';

require_role(['admin', 'staff']);

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

$sessionToken = $_SESSION['csrf_token'] ?? '';
$postedToken = $_POST['csrf_token'] ?? null;
if (!is_string($sessionToken) || !is_string($postedToken) || $sessionToken === '' || !hash_equals($sessionToken, $postedToken)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid CSRF token']);
    exit;
}

try {
    $residentId = (int)($_POST['resident_id'] ?? 0);
    if ($residentId <= 0) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Invalid resident']);
        exit;
    }

function slug_username(string $value): string
{
    $value = strtolower($value);
    $value = preg_replace('/[^a-z0-9]+/', '', $value) ?? '';
    return $value;
}

function generate_password(int $length = 10): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
    $out = '';
    for ($i = 0; $i < $length; $i++) {
        $out .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $out;
}

$stmt = $pdo->prepare('SELECT id, first_name, last_name FROM residents WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $residentId]);
$res = $stmt->fetch();
if (!$res) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Resident not found']);
    exit;
}

$stmt = $pdo->prepare('SELECT id, username FROM resident_logins WHERE resident_id = :rid LIMIT 1');
$stmt->execute([':rid' => $residentId]);
$existing = $stmt->fetch();

$newPasswordPlain = generate_password(10);
$newPasswordHash = password_hash($newPasswordPlain, PASSWORD_DEFAULT);

if ($existing) {
    $stmt = $pdo->prepare('UPDATE resident_logins SET password = :p, is_active = 1 WHERE id = :id');
    $stmt->execute([':p' => $newPasswordHash, ':id' => (int)$existing['id']]);

    echo json_encode([
        'ok' => true,
        'mode' => 'reset',
        'username' => (string)$existing['username'],
        'password' => $newPasswordPlain,
    ]);
    exit;
}

$base = slug_username((string)$res['first_name']) . slug_username((string)$res['last_name']);
if ($base === '') {
    $base = 'resident';
}

$candidate = $base . $residentId;
for ($i = 0; $i < 20; $i++) {
    $stmt = $pdo->prepare('SELECT 1 FROM resident_logins WHERE username = :u LIMIT 1');
    $stmt->execute([':u' => $candidate]);
    if (!$stmt->fetchColumn()) {
        break;
    }
    $candidate = $base . $residentId . random_int(10, 99);
}

$fullName = trim((string)$res['first_name'] . ' ' . (string)$res['last_name']);
$stmt = $pdo->prepare('INSERT INTO resident_logins (resident_id, username, password, is_active) VALUES (:rid, :u, :p, 1)');
$stmt->execute([
    ':rid' => $residentId,
    ':u' => $candidate,
    ':p' => $newPasswordHash,
]);

echo json_encode([
    'ok' => true,
    'mode' => 'create',
    'username' => $candidate,
    'password' => $newPasswordPlain,
]);

} catch (Throwable $e) {
    error_log((string)$e);
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Server error']);
    exit;
}
