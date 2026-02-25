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

$respondentName = trim((string)($data['respondent_name'] ?? ''));
$respondentAlias = trim((string)($data['respondent_alias'] ?? ''));
$respondentAddress = trim((string)($data['respondent_address'] ?? ''));
$respondentContact = trim((string)($data['respondent_contact'] ?? ''));
$caseTitle = trim((string)($data['case_title'] ?? ''));
$cause = trim((string)($data['cause'] ?? ''));
$desired = trim((string)($data['desired_settlement'] ?? ''));

if ($respondentName === '' || $caseTitle === '' || $cause === '' || $desired === '') {
    json_error('Missing required fields.', 422);
}

$stmt = $pdo->prepare('INSERT INTO mediation_requests (
    resident_id, respondent_name, respondent_alias, respondent_address, respondent_contact,
    case_title, cause, desired_settlement, status
) VALUES (
    :rid, :rn, :ra, :raddr, :rc,
    :ct, :c, :ds, \'Pending\'
)');

$stmt->execute([
    ':rid' => (int)$user['resident_id'],
    ':rn' => $respondentName,
    ':ra' => ($respondentAlias !== '' ? $respondentAlias : null),
    ':raddr' => ($respondentAddress !== '' ? $respondentAddress : null),
    ':rc' => ($respondentContact !== '' ? $respondentContact : null),
    ':ct' => $caseTitle,
    ':c' => $cause,
    ':ds' => $desired,
]);

json_response(['ok' => true, 'id' => (int)$pdo->lastInsertId()], 201);
