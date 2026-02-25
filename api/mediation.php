<?php
require_once __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Method not allowed', 405);
}

$user = require_api_user($pdo);
if ($user['role'] !== 'resident' || $user['resident_id'] === null) {
    json_error('Forbidden', 403);
}

$stmt = $pdo->prepare('SELECT id, respondent_name, respondent_alias, respondent_address, respondent_contact, case_title, cause, desired_settlement, status, scheduled_at, settlement_location, notes, no_show_count, is_failed, failed_reason, created_at, updated_at
    FROM mediation_requests
    WHERE resident_id = :rid
    ORDER BY id DESC');
$stmt->execute([':rid' => (int)$user['resident_id']]);

json_response([
    'ok' => true,
    'data' => $stmt->fetchAll(),
]);
