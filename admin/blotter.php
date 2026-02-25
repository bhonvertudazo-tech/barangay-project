<?php
$title = 'Blotter';
require_once __DIR__ . '/../includes/header.php';

require_role(['admin', 'staff']);

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$action = (string)($_GET['action'] ?? '');
$id = (int)($_GET['id'] ?? 0);

function blotter_redirect(string $query = ''): void
{
    $base = '/BMIS/barangay-system/admin/blotter.php';
    if ($query !== '') {
        $base .= '?' . $query;
    }
    redirect($base);
}

$residentOptions = $pdo->query('SELECT id, first_name, last_name FROM residents ORDER BY last_name, first_name LIMIT 1000')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validate($_POST['csrf_token'] ?? null);

    $postAction = (string)($_POST['action'] ?? '');

    if ($postAction === 'delete') {
        $delId = (int)($_POST['id'] ?? 0);
        if ($delId <= 0) {
            $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Invalid blotter record.'];
            blotter_redirect();
        }
        $stmt = $pdo->prepare('DELETE FROM blotter WHERE id = :id');
        $stmt->execute([':id' => $delId]);
        $_SESSION['flash'] = ['type' => 'success', 'text' => 'Blotter record deleted.'];
        blotter_redirect();
    }

    if ($postAction === 'save') {
        $saveId = (int)($_POST['id'] ?? 0);

        $complainantId = (int)($_POST['complainant_id'] ?? 0);
        $respondentId = (int)($_POST['respondent_id'] ?? 0);
        $incidentDate = trim((string)($_POST['incident_date'] ?? ''));
        $incidentTime = trim((string)($_POST['incident_time'] ?? ''));
        $location = trim((string)($_POST['location'] ?? ''));
        $nature = trim((string)($_POST['nature'] ?? ''));
        $details = trim((string)($_POST['details'] ?? ''));
        $status = (string)($_POST['status'] ?? 'Active');

        if ($incidentDate === '' || $location === '' || $nature === '' || $details === '') {
            $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Please fill in all required fields.'];
            blotter_redirect($saveId > 0 ? ('action=edit&id=' . rawurlencode((string)$saveId)) : 'action=add');
        }

        if (!in_array($status, ['Active', 'Resolved', 'Dismissed'], true)) {
            $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Invalid status.'];
            blotter_redirect($saveId > 0 ? ('action=edit&id=' . rawurlencode((string)$saveId)) : 'action=add');
        }

        $complainantVal = $complainantId > 0 ? $complainantId : null;
        $respondentVal = $respondentId > 0 ? $respondentId : null;
        $timeVal = $incidentTime !== '' ? $incidentTime : null;

        if ($saveId > 0) {
            $stmt = $pdo->prepare('UPDATE blotter SET
                complainant_id=:c,
                respondent_id=:r,
                incident_date=:d,
                incident_time=:t,
                location=:l,
                nature=:n,
                details=:dt,
                status=:s
                WHERE id=:id');
            $stmt->execute([
                ':c' => $complainantVal,
                ':r' => $respondentVal,
                ':d' => $incidentDate,
                ':t' => $timeVal,
                ':l' => $location,
                ':n' => $nature,
                ':dt' => $details,
                ':s' => $status,
                ':id' => $saveId,
            ]);
            $_SESSION['flash'] = ['type' => 'success', 'text' => 'Blotter record updated.'];
            blotter_redirect('action=view&id=' . rawurlencode((string)$saveId));
        }

        $stmt = $pdo->prepare('INSERT INTO blotter (complainant_id, respondent_id, incident_date, incident_time, location, nature, details, status, recorded_by)
            VALUES (:c,:r,:d,:t,:l,:n,:dt,:s,:rb)');
        $stmt->execute([
            ':c' => $complainantVal,
            ':r' => $respondentVal,
            ':d' => $incidentDate,
            ':t' => $timeVal,
            ':l' => $location,
            ':n' => $nature,
            ':dt' => $details,
            ':s' => $status,
            ':rb' => current_user_id(),
        ]);
        $newId = (int)$pdo->lastInsertId();
        $_SESSION['flash'] = ['type' => 'success', 'text' => 'Blotter record created.'];
        blotter_redirect('action=view&id=' . rawurlencode((string)$newId));
    }
}

$record = null;
if (($action === 'view' || $action === 'edit') && $id > 0) {
    $stmt = $pdo->prepare('SELECT b.*, 
        c.first_name AS c_fn, c.last_name AS c_ln,
        r.first_name AS r_fn, r.last_name AS r_ln
        FROM blotter b
        LEFT JOIN residents c ON c.id = b.complainant_id
        LEFT JOIN residents r ON r.id = b.respondent_id
        WHERE b.id = :id
        LIMIT 1');
    $stmt->execute([':id' => $id]);
    $record = $stmt->fetch();
    if (!$record) {
        $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Blotter record not found.'];
        blotter_redirect();
    }
}

$rows = [];
if ($action === '' || $action === 'list') {
    $rows = $pdo->query('SELECT b.id, b.incident_date, b.location, b.nature, b.status,
        c.first_name AS c_fn, c.last_name AS c_ln,
        r.first_name AS r_fn, r.last_name AS r_ln
        FROM blotter b
        LEFT JOIN residents c ON c.id = b.complainant_id
        LEFT JOIN residents r ON r.id = b.respondent_id
        ORDER BY b.created_at DESC
        LIMIT 500')->fetchAll();
}
?>

<?php if (is_array($flash) && !empty($flash['text'])): ?>
    <div class="alert alert-<?= h((string)($flash['type'] ?? 'info')) ?>" role="alert"><?= h((string)$flash['text']) ?></div>
<?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
    <?php
    $b = is_array($record) ? $record : [
        'id' => 0,
        'complainant_id' => null,
        'respondent_id' => null,
        'incident_date' => '',
        'incident_time' => '',
        'location' => '',
        'nature' => '',
        'details' => '',
        'status' => 'Active',
    ];
    ?>

    <div class="cardish p-3 p-md-4" style="max-width:980px">
        <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
            <div class="h5 mb-0"><?= $action === 'edit' ? 'Edit Blotter' : 'New Blotter' ?></div>
            <a class="btn btn-outline-secondary btn-touch" href="/BMIS/barangay-system/admin/blotter.php">Back</a>
        </div>

        <form method="post" class="row g-3">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= h((string)$b['id']) ?>">

            <div class="col-12 col-md-6">
                <label class="form-label">Complainant (optional)</label>
                <select class="form-select" name="complainant_id">
                    <option value="0">-- None --</option>
                    <?php foreach ($residentOptions as $opt): ?>
                        <option value="<?= h((string)$opt['id']) ?>" <?= ((int)($b['complainant_id'] ?? 0) === (int)$opt['id']) ? 'selected' : '' ?>><?= h((string)$opt['last_name']) ?>, <?= h((string)$opt['first_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-12 col-md-6">
                <label class="form-label">Respondent (optional)</label>
                <select class="form-select" name="respondent_id">
                    <option value="0">-- None --</option>
                    <?php foreach ($residentOptions as $opt): ?>
                        <option value="<?= h((string)$opt['id']) ?>" <?= ((int)($b['respondent_id'] ?? 0) === (int)$opt['id']) ? 'selected' : '' ?>><?= h((string)$opt['last_name']) ?>, <?= h((string)$opt['first_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-12 col-md-4">
                <label class="form-label">Incident Date *</label>
                <input class="form-control" type="date" name="incident_date" value="<?= h((string)$b['incident_date']) ?>" required>
            </div>

            <div class="col-12 col-md-4">
                <label class="form-label">Incident Time</label>
                <input class="form-control" name="incident_time" value="<?= h((string)($b['incident_time'] ?? '')) ?>" placeholder="e.g. 8:30 PM">
            </div>

            <div class="col-12 col-md-4">
                <label class="form-label">Status *</label>
                <select class="form-select" name="status" required>
                    <?php foreach (['Active','Resolved','Dismissed'] as $st): ?>
                        <option value="<?= h($st) ?>" <?= ((string)$b['status'] === $st) ? 'selected' : '' ?>><?= h($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-12">
                <label class="form-label">Location *</label>
                <input class="form-control" name="location" value="<?= h((string)$b['location']) ?>" required>
            </div>

            <div class="col-12 col-md-6">
                <label class="form-label">Nature *</label>
                <input class="form-control" name="nature" value="<?= h((string)$b['nature']) ?>" required>
            </div>

            <div class="col-12">
                <label class="form-label">Details *</label>
                <textarea class="form-control" rows="4" name="details" required><?= h((string)$b['details']) ?></textarea>
            </div>

            <div class="col-12 d-flex gap-2">
                <button class="btn btn-primary btn-touch" type="submit">Save</button>
                <a class="btn btn-outline-secondary btn-touch" href="/BMIS/barangay-system/admin/blotter.php">Cancel</a>
            </div>
        </form>
    </div>

<?php elseif ($action === 'view' && is_array($record)): ?>

    <div class="cardish p-3 p-md-4" style="max-width:980px">
        <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
            <div>
                <div class="h5 mb-0">Blotter Record</div>
                <div class="text-muted small">#<?= h((string)$record['id']) ?> • <?= h((string)$record['incident_date']) ?> • <?= h((string)$record['status']) ?></div>
            </div>
            <div class="d-flex gap-2">
                <a class="btn btn-outline-secondary btn-touch" href="/BMIS/barangay-system/admin/blotter.php">Back</a>
                <a class="btn btn-primary btn-touch" href="/BMIS/barangay-system/admin/blotter.php?action=edit&id=<?= h((string)$record['id']) ?>">Edit</a>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-12 col-md-6">
                <div class="text-muted small">Complainant</div>
                <div class="fw-semibold"><?= h(trim((string)($record['c_ln'] ?? '') . ', ' . (string)($record['c_fn'] ?? ''))) ?></div>
            </div>
            <div class="col-12 col-md-6">
                <div class="text-muted small">Respondent</div>
                <div class="fw-semibold"><?= h(trim((string)($record['r_ln'] ?? '') . ', ' . (string)($record['r_fn'] ?? ''))) ?></div>
            </div>

            <div class="col-12 col-md-4">
                <div class="text-muted small">Location</div>
                <div class="fw-semibold"><?= h((string)$record['location']) ?></div>
            </div>
            <div class="col-12 col-md-4">
                <div class="text-muted small">Nature</div>
                <div class="fw-semibold"><?= h((string)$record['nature']) ?></div>
            </div>
            <div class="col-12 col-md-4">
                <div class="text-muted small">Incident Time</div>
                <div class="fw-semibold"><?= h((string)($record['incident_time'] ?? '')) ?></div>
            </div>

            <div class="col-12">
                <div class="text-muted small">Details</div>
                <div class="fw-semibold"><?= h((string)$record['details']) ?></div>
            </div>
        </div>

        <hr class="my-4">

        <form method="post" onsubmit="return confirm('Delete this blotter record?');">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= h((string)$record['id']) ?>">
            <button class="btn btn-outline-danger btn-touch" type="submit">Delete</button>
        </form>
    </div>

<?php else: ?>

    <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
        <div class="text-muted">Blotter/incident records</div>
        <a class="btn btn-primary btn-touch" href="/BMIS/barangay-system/admin/blotter.php?action=add">New Blotter</a>
    </div>

    <div class="cardish">
        <div class="table-responsive-sticky">
            <table class="table table-hover align-middle mb-0">
                <thead>
                <tr>
                    <th>Date</th>
                    <th>Location</th>
                    <th class="d-none d-lg-table-cell">Nature</th>
                    <th>Status</th>
                    <th style="width:110px"></th>
                </tr>
                </thead>
                <tbody>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="5" class="text-muted p-4">No blotter records.</td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td class="fw-semibold"><?= h((string)$row['incident_date']) ?></td>
                            <td><?= h((string)$row['location']) ?></td>
                            <td class="d-none d-lg-table-cell text-muted small"><?= h((string)$row['nature']) ?></td>
                            <td>
                                <?php if ((string)$row['status'] === 'Active'): ?>
                                    <span class="badge text-bg-warning">Active</span>
                                <?php elseif ((string)$row['status'] === 'Resolved'): ?>
                                    <span class="badge text-bg-success">Resolved</span>
                                <?php else: ?>
                                    <span class="badge text-bg-secondary">Dismissed</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-secondary" href="/BMIS/barangay-system/admin/blotter.php?action=view&id=<?= h((string)$row['id']) ?>">View</a>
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
