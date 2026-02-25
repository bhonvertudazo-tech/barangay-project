<?php
require_once __DIR__ . '/../includes/config.php';
require_role(['admin', 'staff']);

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    echo 'Invalid mediation request.';
    exit;
}

$stmt = $pdo->prepare('SELECT m.*, r.first_name, r.middle_name, r.last_name, r.address
    FROM mediation_requests m
    JOIN residents r ON r.id = m.resident_id
    WHERE m.id = :id
    LIMIT 1');
$stmt->execute([':id' => $id]);
$mr = $stmt->fetch();

if (!$mr) {
    http_response_code(404);
    echo 'Not found.';
    exit;
}

$residentName = trim((string)$mr['first_name'] . ' ' . (string)($mr['middle_name'] ?? '') . ' ' . (string)$mr['last_name']);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Print Mediation Certificate</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body{background:#fff}
        .sheet{max-width:900px;margin:24px auto;padding:28px;border:1px solid #e5e7eb}
        .muted{color:#6b7280}
        @media print{
            .no-print{display:none!important}
            .sheet{border:0;margin:0;max-width:none}
        }
    </style>
</head>
<body>
<div class="sheet">
    <div class="d-flex justify-content-between align-items-start no-print mb-3">
        <div>
            <div class="h5 mb-0">Mediation Certificate</div>
            <div class="muted">Basic print template (for completed cases)</div>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-primary" onclick="window.print()">Print</button>
            <a class="btn btn-outline-secondary" href="/BMIS/barangay-system/admin/mediation.php?action=view&id=<?= htmlspecialchars((string)$mr['id']) ?>">Back</a>
        </div>
    </div>

    <div class="text-center mb-4">
        <div class="fw-bold">CERTIFICATE OF MEDIATION</div>
        <div class="muted">Case: <?= htmlspecialchars((string)$mr['case_title']) ?></div>
    </div>

    <p>
        This is to certify that the mediation hearing for the case titled
        <span class="fw-semibold"><?= htmlspecialchars((string)$mr['case_title']) ?></span>
        involving <span class="fw-semibold"><?= htmlspecialchars($residentName) ?></span> (complainant)
        and <span class="fw-semibold"><?= htmlspecialchars((string)$mr['respondent_name']) ?></span> (respondent)
        has been conducted.
    </p>

    <div class="row g-3">
        <div class="col-12 col-md-6">
            <div class="muted">Scheduled At</div>
            <div class="fw-semibold"><?= htmlspecialchars((string)($mr['scheduled_at'] ?? '')) ?></div>
        </div>
        <div class="col-12 col-md-6">
            <div class="muted">Location</div>
            <div class="fw-semibold"><?= htmlspecialchars((string)($mr['settlement_location'] ?? '')) ?></div>
        </div>
        <div class="col-12 col-md-6">
            <div class="muted">Hearing Result</div>
            <div class="fw-semibold"><?= htmlspecialchars((string)($mr['hearing_result'] ?? '')) ?></div>
        </div>
        <div class="col-12 col-md-6">
            <div class="muted">Status</div>
            <div class="fw-semibold"><?= htmlspecialchars((string)$mr['status']) ?></div>
        </div>
    </div>

    <div class="mt-5 d-flex justify-content-end">
        <div style="width:280px;text-align:center">
            <div style="border-top:1px solid #111" class="pt-2">Barangay Official</div>
        </div>
    </div>
</div>
</body>
</html>
