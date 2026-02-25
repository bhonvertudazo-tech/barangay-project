<?php
$title = 'Documents';
require_once __DIR__ . '/../includes/header.php';

require_role(['admin', 'staff']);

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$action = (string)($_GET['action'] ?? '');
$id = (int)($_GET['id'] ?? 0);
$q = trim((string)($_GET['q'] ?? ''));
$statusFilter = trim((string)($_GET['status'] ?? ''));

function documents_redirect_self(string $query = ''): void
{
    $base = '/BMIS/barangay-system/admin/documents.php';
    if ($query !== '') {
        $base .= '?' . $query;
    }
    redirect($base);
}

function doc_status_badge(string $status): string
{
    return match ($status) {
        'Pending' => 'text-bg-warning',
        'Approved' => 'text-bg-primary',
        'Rejected' => 'text-bg-danger',
        'Released' => 'text-bg-success',
        default => 'text-bg-secondary',
    };
}

function notify_resident(PDO $pdo, int $residentId, string $title, string $body): void
{
    $stmt = $pdo->prepare('INSERT INTO resident_notifications (resident_id, title, body, is_read) VALUES (:rid, :t, :b, 0)');
    $stmt->execute([
        ':rid' => $residentId,
        ':t' => $title,
        ':b' => $body,
    ]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validate($_POST['csrf_token'] ?? null);

    $postAction = (string)($_POST['action'] ?? '');

    if ($postAction === 'update') {
        $docId = (int)($_POST['id'] ?? 0);
        if ($docId <= 0) {
            $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Invalid document request.'];
            documents_redirect_self();
        }

        $status = (string)($_POST['status'] ?? '');
        $releaseFee = trim((string)($_POST['release_fee'] ?? ''));
        $releasePickupAt = trim((string)($_POST['release_pickup_at'] ?? ''));
        $controlNo = trim((string)($_POST['control_no'] ?? ''));
        $orNo = trim((string)($_POST['or_no'] ?? ''));
        $issuedAt = trim((string)($_POST['issued_at'] ?? ''));
        $validUntil = trim((string)($_POST['valid_until'] ?? ''));

        if (!in_array($status, ['Pending', 'Approved', 'Rejected', 'Released'], true)) {
            $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Invalid status.'];
            documents_redirect_self('action=view&id=' . rawurlencode((string)$docId));
        }

        $stmt = $pdo->prepare('SELECT id, resident_id, document_type, status, verification_code FROM documents WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $docId]);
        $doc = $stmt->fetch();
        if (!$doc) {
            $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Document request not found.'];
            documents_redirect_self();
        }

        $oldStatus = (string)$doc['status'];
        $residentId = (int)$doc['resident_id'];

        $feeVal = null;
        if ($releaseFee !== '') {
            $feeVal = is_numeric($releaseFee) ? (float)$releaseFee : null;
        }

        $pickupVal = ($releasePickupAt !== '') ? $releasePickupAt : null;
        $issuedAtVal = ($issuedAt !== '') ? $issuedAt : null;
        $validUntilVal = ($validUntil !== '') ? $validUntil : null;

        $verificationCode = (string)($doc['verification_code'] ?? '');
        if ($status === 'Approved' && $verificationCode === '') {
            $verificationCode = bin2hex(random_bytes(16));
        }

        $processedAt = null;
        if ($status !== 'Pending') {
            $processedAt = (new DateTime())->format('Y-m-d H:i:s');
        }

        $stmt = $pdo->prepare('UPDATE documents SET
            status = :s,
            release_fee = :fee,
            release_pickup_at = :pickup,
            control_no = :cn,
            or_no = :or_no,
            issued_at = :issued_at,
            valid_until = :valid_until,
            verification_code = :vc,
            issued_by = :ib,
            processed_at = COALESCE(:processed_at, processed_at)
            WHERE id = :id');

        $stmt->execute([
            ':s' => $status,
            ':fee' => $feeVal,
            ':pickup' => $pickupVal,
            ':cn' => ($controlNo !== '' ? $controlNo : null),
            ':or_no' => ($orNo !== '' ? $orNo : null),
            ':issued_at' => $issuedAtVal,
            ':valid_until' => $validUntilVal,
            ':vc' => ($verificationCode !== '' ? $verificationCode : null),
            ':ib' => current_user_id(),
            ':processed_at' => $processedAt,
            ':id' => $docId,
        ]);

        if ($oldStatus !== $status) {
            $title = 'Document Request Update';
            $body = "Your {$doc['document_type']} request is now {$status}.";
            notify_resident($pdo, $residentId, $title, $body);
        }

        $_SESSION['flash'] = ['type' => 'success', 'text' => 'Document request updated.'];
        documents_redirect_self('action=view&id=' . rawurlencode((string)$docId));
    }
}

$doc = null;
if (($action === 'view') && $id > 0) {
    $stmt = $pdo->prepare('SELECT d.*, r.first_name, r.last_name, r.email, r.contact_number, u.full_name AS issued_by_name
        FROM documents d
        JOIN residents r ON r.id = d.resident_id
        LEFT JOIN users u ON u.id = d.issued_by
        WHERE d.id = :id
        LIMIT 1');
    $stmt->execute([':id' => $id]);
    $doc = $stmt->fetch();
    if (!$doc) {
        $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Document request not found.'];
        documents_redirect_self();
    }
}

$rows = [];
if ($action === '' || $action === 'list') {
    $where = [];
    $params = [];

    if ($q !== '') {
        $where[] = '(r.first_name LIKE :q OR r.last_name LIKE :q OR r.email LIKE :q OR d.document_type LIKE :q)';
        $params[':q'] = '%' . $q . '%';
    }

    if ($statusFilter !== '' && in_array($statusFilter, ['Pending', 'Approved', 'Rejected', 'Released'], true)) {
        $where[] = 'd.status = :st';
        $params[':st'] = $statusFilter;
    }

    $sql = 'SELECT d.id, d.document_type, d.purpose, d.status, d.created_at, r.first_name, r.last_name
        FROM documents d
        JOIN residents r ON r.id = d.resident_id';

    if (!empty($where)) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }

    $sql .= ' ORDER BY d.created_at DESC LIMIT 500';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
}
?>

<?php if (is_array($flash) && !empty($flash['text'])): ?>
    <div class="alert alert-<?= h((string)($flash['type'] ?? 'info')) ?>" role="alert"><?= h((string)$flash['text']) ?></div>
<?php endif; ?>

<?php if ($action === 'view' && is_array($doc)): ?>

    <div class="cardish p-3 p-md-4" style="max-width:1100px">
        <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
            <div>
                <div class="h5 mb-1">Document Request</div>
                <div class="text-muted small"><?= h((string)$doc['document_type']) ?> for <?= h((string)$doc['first_name']) ?> <?= h((string)$doc['last_name']) ?></div>
            </div>
            <div class="d-flex gap-2">
                <a class="btn btn-outline-secondary btn-touch" href="/BMIS/barangay-system/admin/documents.php">Back</a>
                <a class="btn btn-outline-secondary btn-touch" target="_blank" href="/BMIS/barangay-system/admin/print_document.php?id=<?= h((string)$doc['id']) ?>">Print</a>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-12 col-md-4">
                <div class="text-muted small">Status</div>
                <div><span class="badge <?= h(doc_status_badge((string)$doc['status'])) ?>"><?= h((string)$doc['status']) ?></span></div>
            </div>
            <div class="col-12 col-md-4">
                <div class="text-muted small">Requested At</div>
                <div class="fw-semibold"><?= h((string)$doc['created_at']) ?></div>
            </div>
            <div class="col-12 col-md-4">
                <div class="text-muted small">Processed At</div>
                <div class="fw-semibold"><?= h((string)($doc['processed_at'] ?? '')) ?></div>
            </div>

            <div class="col-12">
                <div class="text-muted small">Purpose</div>
                <div class="fw-semibold"><?= h((string)$doc['purpose']) ?></div>
            </div>

            <div class="col-12 col-md-6">
                <div class="text-muted small">Resident Contact</div>
                <div class="fw-semibold"><?= h((string)($doc['contact_number'] ?? '')) ?></div>
            </div>
            <div class="col-12 col-md-6">
                <div class="text-muted small">Resident Email</div>
                <div class="fw-semibold"><?= h((string)($doc['email'] ?? '')) ?></div>
            </div>
        </div>

        <hr class="my-4">

        <form method="post" class="row g-3">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?= h((string)$doc['id']) ?>">

            <div class="col-12 col-md-4">
                <label class="form-label">Status</label>
                <select class="form-select" name="status" required>
                    <?php foreach (['Pending','Approved','Rejected','Released'] as $st): ?>
                        <option value="<?= h($st) ?>" <?= ((string)$doc['status'] === $st) ? 'selected' : '' ?>><?= h($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-12 col-md-4">
                <label class="form-label">Release Fee</label>
                <input class="form-control" name="release_fee" value="<?= h((string)($doc['release_fee'] ?? '')) ?>" placeholder="0.00">
            </div>

            <div class="col-12 col-md-4">
                <label class="form-label">Pickup Date/Time</label>
                <input class="form-control" type="datetime-local" name="release_pickup_at" value="<?= h((string)($doc['release_pickup_at'] ?? '')) ?>">
            </div>

            <div class="col-12 col-md-4">
                <label class="form-label">Control No</label>
                <input class="form-control" name="control_no" value="<?= h((string)($doc['control_no'] ?? '')) ?>">
            </div>

            <div class="col-12 col-md-4">
                <label class="form-label">OR No</label>
                <input class="form-control" name="or_no" value="<?= h((string)($doc['or_no'] ?? '')) ?>">
            </div>

            <div class="col-12 col-md-4">
                <label class="form-label">Issued At</label>
                <input class="form-control" type="datetime-local" name="issued_at" value="<?= h((string)($doc['issued_at'] ?? '')) ?>">
            </div>

            <div class="col-12 col-md-4">
                <label class="form-label">Valid Until</label>
                <input class="form-control" type="datetime-local" name="valid_until" value="<?= h((string)($doc['valid_until'] ?? '')) ?>">
            </div>

            <div class="col-12 col-md-8">
                <label class="form-label">Verification Code</label>
                <input class="form-control" value="<?= h((string)($doc['verification_code'] ?? '')) ?>" readonly>
                <div class="form-text">Generated on approval if empty.</div>
            </div>

            <div class="col-12 d-flex gap-2">
                <button class="btn btn-primary btn-touch" type="submit">Save Changes</button>
                <a class="btn btn-outline-secondary btn-touch" href="/BMIS/barangay-system/admin/documents.php">Back to list</a>
            </div>
        </form>

        <div class="text-muted small mt-3">Issued by: <?= h((string)($doc['issued_by_name'] ?? '')) ?></div>
    </div>

<?php else: ?>

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <form class="d-flex flex-wrap gap-2" method="get" action="/BMIS/barangay-system/admin/documents.php">
            <input type="hidden" name="action" value="list">
            <input class="form-control" style="min-width:240px" name="q" placeholder="Search resident/email/type..." value="<?= h($q) ?>">
            <select class="form-select" name="status" style="min-width:180px">
                <option value="">All Status</option>
                <?php foreach (['Pending','Approved','Rejected','Released'] as $st): ?>
                    <option value="<?= h($st) ?>" <?= ($statusFilter === $st) ? 'selected' : '' ?>><?= h($st) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-outline-secondary btn-touch" type="submit">Filter</button>
            <?php if ($q !== '' || $statusFilter !== ''): ?>
                <a class="btn btn-outline-secondary btn-touch" href="/BMIS/barangay-system/admin/documents.php">Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="cardish">
        <div class="table-responsive-sticky">
            <table class="table table-hover align-middle mb-0">
                <thead>
                <tr>
                    <th>Resident</th>
                    <th>Type</th>
                    <th class="d-none d-lg-table-cell">Purpose</th>
                    <th>Status</th>
                    <th class="d-none d-md-table-cell">Requested</th>
                    <th style="width:110px"></th>
                </tr>
                </thead>
                <tbody>
                <?php if (empty($rows)): ?>
                    <tr>
                        <td colspan="6" class="text-muted p-4">No document requests found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td class="fw-semibold"><?= h((string)$row['last_name']) ?>, <?= h((string)$row['first_name']) ?></td>
                            <td><?= h((string)$row['document_type']) ?></td>
                            <td class="d-none d-lg-table-cell text-muted small" style="max-width:520px"><?= h((string)$row['purpose']) ?></td>
                            <td><span class="badge <?= h(doc_status_badge((string)$row['status'])) ?>"><?= h((string)$row['status']) ?></span></td>
                            <td class="d-none d-md-table-cell text-muted small"><?= h((string)$row['created_at']) ?></td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-secondary" href="/BMIS/barangay-system/admin/documents.php?action=view&id=<?= h((string)$row['id']) ?>">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
