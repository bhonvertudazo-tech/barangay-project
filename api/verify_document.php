<?php
require_once __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Method not allowed', 405);
}

$code = trim((string)($_GET['code'] ?? ''));
if ($code === '') {
    json_error('code is required', 422);
}

$stmt = $pdo->prepare('SELECT d.id, d.document_type, d.purpose, d.status, d.control_no, d.or_no, d.issued_at, d.valid_until, d.verification_code, d.created_at,
        r.first_name, r.middle_name, r.last_name, r.address
    FROM documents d
    INNER JOIN residents r ON r.id = d.resident_id
    WHERE d.verification_code = :c
    LIMIT 1');
$stmt->execute([':c' => $code]);
$row = $stmt->fetch();

if (!$row) {
    json_response(['ok' => true, 'valid' => false]);
}

json_response(['ok' => true, 'valid' => true, 'data' => $row]);
