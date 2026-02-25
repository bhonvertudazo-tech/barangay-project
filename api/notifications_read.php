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
$ids = $data['ids'] ?? null;

if (!is_array($ids) || count($ids) === 0) {
    json_error('ids must be a non-empty array', 422);
}

$clean = [];
foreach ($ids as $id) {
    if (is_int($id) || (is_string($id) && ctype_digit($id))) {
        $clean[] = (int)$id;
    }
}

if (count($clean) === 0) {
    json_error('No valid ids', 422);
}

$placeholders = implode(',', array_fill(0, count($clean), '?'));
$params = array_merge([(int)$user['resident_id']], $clean);

$sql = 'UPDATE resident_notifications SET is_read = 1 WHERE resident_id = ? AND id IN (' . $placeholders . ')';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);

json_response(['ok' => true]);
