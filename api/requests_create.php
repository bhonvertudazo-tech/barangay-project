<?php
require_once __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed', 405);
}

$user = require_api_user($pdo);
if ($user['role'] !== 'resident' || $user['resident_id'] === null) {
    json_error('Forbidden', 403);
}

$data = read_json_body();
$documentType = trim((string)($data['document_type'] ?? ''));
$purpose = trim((string)($data['purpose'] ?? ''));

if ($documentType === '' || $purpose === '') {
    json_error('Document type and purpose are required.', 422);
}

$stmt = $pdo->prepare("INSERT INTO documents (resident_id, document_type, purpose, status, verification_code) VALUES (:rid, :dt, :p, 'Pending', :vc)");
$stmt->execute([
    ':rid' => (int)$user['resident_id'],
    ':dt' => $documentType,
    ':p' => $purpose,
    ':vc' => bin2hex(random_bytes(16)),
]);

json_response(['ok' => true, 'id' => (int)$pdo->lastInsertId()], 201);
