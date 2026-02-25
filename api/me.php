<?php
require_once __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Method not allowed', 405);
}

$user = require_api_user($pdo);

$resident = null;
if ($user['resident_id'] !== null) {
    $stmt = $pdo->prepare('SELECT id, first_name, middle_name, last_name, birth_date, gender, civil_status, address, contact_number, email, occupation, is_active
        FROM residents WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => (int)$user['resident_id']]);
    $resident = $stmt->fetch() ?: null;
}

json_response([
    'ok' => true,
    'user' => $user,
    'resident' => $resident,
]);
