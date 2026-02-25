<?php
require_once __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Method not allowed', 405);
}

$user = require_api_user($pdo);
if ($user['role'] !== 'resident' || $user['resident_id'] === null) {
    json_error('Forbidden', 403);
}

$stmt = $pdo->prepare('SELECT id, document_type, purpose, status, release_fee, release_pickup_at, control_no, or_no, issued_at, valid_until, verification_code, created_at, processed_at
    FROM documents
    WHERE resident_id = :rid
    ORDER BY id DESC');
$stmt->execute([':rid' => (int)$user['resident_id']]);

json_response([
    'ok' => true,
    'data' => $stmt->fetchAll(),
]);
