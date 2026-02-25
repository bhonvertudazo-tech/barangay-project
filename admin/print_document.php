<?php
require_once __DIR__ . '/../includes/config.php';
require_role(['admin', 'staff']);

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    echo 'Invalid document.';
    exit;
}

$stmt = $pdo->prepare('SELECT d.*, r.first_name, r.middle_name, r.last_name, r.address
    FROM documents d
    JOIN residents r ON r.id = d.resident_id
    WHERE d.id = :id
    LIMIT 1');
$stmt->execute([':id' => $id]);
$doc = $stmt->fetch();

if (!$doc) {
    http_response_code(404);
    echo 'Not found.';
    exit;
}

$fullName = trim((string)$doc['first_name'] . ' ' . (string)($doc['middle_name'] ?? '') . ' ' . (string)$doc['last_name']);
$docType = (string)$doc['document_type'];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Print Document</title>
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
            <div class="h5 mb-0">Printable Document</div>
            <div class="muted">This is a basic print template. You can refine the layout later.</div>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-primary" onclick="window.print()">Print</button>
            <a class="btn btn-outline-secondary" href="/BMIS/barangay-system/admin/documents.php?action=view&id=<?= htmlspecialchars((string)$doc['id']) ?>">Back</a>
        </div>
    </div>

    <div class="text-center mb-4">
        <div class="fw-bold">BARANGAY DOCUMENT</div>
        <div class="muted">(<?= htmlspecialchars($docType) ?>)</div>
    </div>

    <div class="mb-3">
        <div class="muted">Control No</div>
        <div class="fw-semibold"><?= htmlspecialchars((string)($doc['control_no'] ?? '')) ?></div>
    </div>

    <p>
        This is to certify that <span class="fw-semibold"><?= htmlspecialchars($fullName) ?></span>
        residing at <span class="fw-semibold"><?= htmlspecialchars((string)$doc['address']) ?></span>
        has requested a <span class="fw-semibold"><?= htmlspecialchars($docType) ?></span>.
    </p>

    <p>
        Purpose: <span class="fw-semibold"><?= htmlspecialchars((string)$doc['purpose']) ?></span>
    </p>

    <div class="row mt-4">
        <div class="col-6">
            <div class="muted">Issued At</div>
            <div class="fw-semibold"><?= htmlspecialchars((string)($doc['issued_at'] ?? '')) ?></div>
        </div>
        <div class="col-6">
            <div class="muted">Valid Until</div>
            <div class="fw-semibold"><?= htmlspecialchars((string)($doc['valid_until'] ?? '')) ?></div>
        </div>
    </div>

    <div class="mt-4">
        <div class="muted">Verification Code</div>
        <div class="fw-semibold"><?= htmlspecialchars((string)($doc['verification_code'] ?? '')) ?></div>
    </div>

    <div class="mt-5 d-flex justify-content-end">
        <div style="width:280px;text-align:center">
            <div style="border-top:1px solid #111" class="pt-2">Authorized Signature</div>
        </div>
    </div>
</div>
</body>
</html>
