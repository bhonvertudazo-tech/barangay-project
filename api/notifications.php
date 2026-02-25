<?php
require_once __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Method not allowed', 405);
}

$user = require_api_user($pdo);
if ($user['role'] !== 'resident' || $user['resident_id'] === null) {
    json_error('Forbidden', 403);
}

$stmt = $pdo->prepare('SELECT id, title, body, is_read, created_at
    FROM resident_notifications
    WHERE resident_id = :rid
    ORDER BY id DESC');
$stmt->execute([':rid' => (int)$user['resident_id']]);

$unread = 0;
foreach ($stmt->fetchAll() as $row) {
    if ((int)($row['is_read'] ?? 0) === 0) {
        $unread++;
    }
    $rows[] = $row;
}

json_response([
    'ok' => true,
    'unread' => $unread,
    'data' => $rows ?? [],
]);
