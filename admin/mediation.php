<?php
$title = 'Mediation';
require_once __DIR__ . '/../includes/header.php';

require_role(['admin', 'staff']);

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$action = (string)($_GET['action'] ?? '');
$id = (int)($_GET['id'] ?? 0);

function mediation_redirect(string $query = ''): void
{
    $base = '/BMIS/barangay-system/admin/mediation.php';
    if ($query !== '') {
        $base .= '?' . $query;
    }
    redirect($base);
}

function notify_resident(PDO $pdo, int $residentId, string $title, string $body): void
{
    $stmt = $pdo->prepare('INSERT INTO resident_notifications (resident_id, title, body, is_read) VALUES (:rid, :t, :b, 0)');
    $stmt->execute([':rid' => $residentId, ':t' => $title, ':b' => $body]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validate($_POST['csrf_token'] ?? null);

    $postAction = (string)($_POST['action'] ?? '');
    $mid = (int)($_POST['id'] ?? 0);

    if ($mid <= 0) {
        $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Invalid mediation request.'];
        mediation_redirect();
    }

    $stmt = $pdo->prepare('SELECT * FROM mediation_requests WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $mid]);
    $mr = $stmt->fetch();
    if (!$mr) {
        $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Mediation request not found.'];
        mediation_redirect();
    }

    $residentId = (int)$mr['resident_id'];

    if ($postAction === 'decision') {
        $decision = (string)($_POST['decision'] ?? '');
        if (!in_array($decision, ['Approved', 'Rejected'], true)) {
            $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Invalid decision.'];
            mediation_redirect('action=view&id=' . rawurlencode((string)$mid));
        }

        $stmt = $pdo->prepare('UPDATE mediation_requests SET status=:s, approved_by=:ab WHERE id=:id');
        $stmt->execute([':s' => $decision, ':ab' => current_user_id(), ':id' => $mid]);

        notify_resident($pdo, $residentId, 'Mediation Request Update', 'Your mediation request is now ' . $decision . '.');

        $_SESSION['flash'] = ['type' => 'success', 'text' => 'Mediation request updated.'];
        mediation_redirect('action=view&id=' . rawurlencode((string)$mid));
    }

    if ($postAction === 'schedule') {
        $scheduledAt = trim((string)($_POST['scheduled_at'] ?? ''));
        $location = trim((string)($_POST['settlement_location'] ?? ''));

        if ($scheduledAt === '' || $location === '') {
            $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Schedule date/time and location are required.'];
            mediation_redirect('action=view&id=' . rawurlencode((string)$mid));
        }

        $stmt = $pdo->prepare('UPDATE mediation_requests SET status=:s, scheduled_at=:sa, settlement_location=:loc, approved_by=:ab WHERE id=:id');
        $stmt->execute([
            ':s' => 'Scheduled',
            ':sa' => $scheduledAt,
            ':loc' => $location,
            ':ab' => current_user_id(),
            ':id' => $mid,
        ]);

        notify_resident($pdo, $residentId, 'Mediation Scheduled', 'Your mediation has been scheduled on ' . $scheduledAt . ' at ' . $location . '.');

        $_SESSION['flash'] = ['type' => 'success', 'text' => 'Mediation scheduled.'];
        mediation_redirect('action=view&id=' . rawurlencode((string)$mid));
    }

    if ($postAction === 'hearing') {
        $complainantPresent = (int)($_POST['complainant_present'] ?? 0) === 1 ? 1 : 0;
        $inirereklamoPresent = (int)($_POST['inirereklamo_present'] ?? 0) === 1 ? 1 : 0;
        $hearingResult = trim((string)($_POST['hearing_result'] ?? ''));
        $notes = trim((string)($_POST['notes'] ?? ''));

        $noShow = (int)$mr['no_show_count'];
        $isFailed = (int)$mr['is_failed'];
        $failedReason = (string)($mr['failed_reason'] ?? '');

        if ($inirereklamoPresent === 0) {
            $noShow++;
        }

        if ($noShow >= 2) {
            $isFailed = 1;
            $failedReason = 'Inirereklamo no-show (2 times).';
        }

        $newStatus = 'Completed';
        if ($isFailed === 1) {
            $newStatus = 'Rejected';
        }

        $stmt = $pdo->prepare('UPDATE mediation_requests SET
            status=:s,
            complainant_present=:cp,
            inirereklamo_present=:ip,
            hearing_result=:hr,
            notes=:n,
            no_show_count=:ns,
            is_failed=:f,
            failed_reason=:fr
            WHERE id=:id');
        $stmt->execute([
            ':s' => $newStatus,
            ':cp' => $complainantPresent,
            ':ip' => $inirereklamoPresent,
            ':hr' => ($hearingResult !== '' ? $hearingResult : null),
            ':n' => ($notes !== '' ? $notes : null),
            ':ns' => $noShow,
            ':f' => $isFailed,
            ':fr' => ($failedReason !== '' ? $failedReason : null),
            ':id' => $mid,
        ]);

        notify_resident($pdo, $residentId, 'Mediation Hearing Update', 'Your mediation hearing was recorded. Status: ' . $newStatus . '.');

        $_SESSION['flash'] = ['type' => 'success', 'text' => 'Hearing recorded.'];
        mediation_redirect('action=view&id=' . rawurlencode((string)$mid));
    }
}

$mr = null;
if ($action === 'view' && $id > 0) {
    $stmt = $pdo->prepare('SELECT m.*, r.first_name, r.last_name, r.address
        FROM mediation_requests m
        JOIN residents r ON r.id = m.resident_id
        WHERE m.id = :id
        LIMIT 1');
    $stmt->execute([':id' => $id]);
    $mr = $stmt->fetch();
    if (!$mr) {
        $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Mediation request not found.'];
        mediation_redirect();
    }
}

$rows = [];
if ($action === '' || $action === 'list') {
    $rows = $pdo->query('SELECT m.id, m.case_title, m.status, m.scheduled_at, m.created_at, r.first_name, r.last_name
        FROM mediation_requests m
        JOIN residents r ON r.id = m.resident_id
        ORDER BY m.created_at DESC
        LIMIT 500')->fetchAll();
}
?>

<?php if (is_array($flash) && !empty($flash['text'])): ?>
    <div class="alert alert-<?= h((string)($flash['type'] ?? 'info')) ?>" role="alert"><?= h((string)$flash['text']) ?></div>
<?php endif; ?>

<?php if ($action === 'view' && is_array($mr)): ?>

    <div class="cardish p-3 p-md-4" style="max-width:1100px">
        <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
            <div>
                <div class="h5 mb-1">Mediation Request</div>
                <div class="text-muted small"><?= h((string)$mr['case_title']) ?> • <?= h((string)$mr['status']) ?></div>
            </div>
            <div class="d-flex gap-2">
                <a class="btn btn-outline-secondary btn-touch" href="/BMIS/barangay-system/admin/mediation.php">Back</a>
                <a class="btn btn-outline-secondary btn-touch" target="_blank" href="/BMIS/barangay-system/admin/print_mediation_notice.php?id=<?= h((string)$mr['id']) ?>">Print Notice</a>
                <a class="btn btn-outline-secondary btn-touch" target="_blank" href="/BMIS/barangay-system/admin/print_mediation_certificate.php?id=<?= h((string)$mr['id']) ?>">Print Certificate</a>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-12 col-md-6">
                <div class="text-muted small">Resident</div>
                <div class="fw-semibold"><?= h((string)$mr['first_name']) ?> <?= h((string)$mr['last_name']) ?></div>
            </div>
            <div class="col-12 col-md-6">
                <div class="text-muted small">Respondent</div>
                <div class="fw-semibold"><?= h((string)$mr['respondent_name']) ?></div>
            </div>
            <div class="col-12">
                <div class="text-muted small">Cause</div>
                <div class="fw-semibold"><?= h((string)$mr['cause']) ?></div>
            </div>
            <div class="col-12">
                <div class="text-muted small">Desired Settlement</div>
                <div class="fw-semibold"><?= h((string)$mr['desired_settlement']) ?></div>
            </div>
        </div>

        <hr class="my-4">

        <div class="row g-3">
            <div class="col-12 col-lg-4">
                <div class="fw-semibold mb-2">Approve / Reject</div>
                <form method="post" class="d-flex gap-2">
                    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                    <input type="hidden" name="action" value="decision">
                    <input type="hidden" name="id" value="<?= h((string)$mr['id']) ?>">
                    <button class="btn btn-success btn-touch" name="decision" value="Approved" type="submit">Approve</button>
                    <button class="btn btn-outline-danger btn-touch" name="decision" value="Rejected" type="submit">Reject</button>
                </form>
            </div>

            <div class="col-12 col-lg-8">
                <div class="fw-semibold mb-2">Schedule</div>
                <form method="post" class="row g-2">
                    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                    <input type="hidden" name="action" value="schedule">
                    <input type="hidden" name="id" value="<?= h((string)$mr['id']) ?>">
                    <div class="col-12 col-md-6">
                        <input class="form-control" type="datetime-local" name="scheduled_at" value="<?= h((string)($mr['scheduled_at'] ?? '')) ?>" required>
                    </div>
                    <div class="col-12 col-md-4">
                        <input class="form-control" name="settlement_location" placeholder="Location" value="<?= h((string)($mr['settlement_location'] ?? '')) ?>" required>
                    </div>
                    <div class="col-12 col-md-2">
                        <button class="btn btn-primary btn-touch w-100" type="submit">Save</button>
                    </div>
                </form>
            </div>

            <div class="col-12">
                <div class="fw-semibold mb-2">Hearing Result / Attendance</div>
                <form method="post" class="row g-2">
                    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                    <input type="hidden" name="action" value="hearing">
                    <input type="hidden" name="id" value="<?= h((string)$mr['id']) ?>">

                    <div class="col-12 col-md-3">
                        <label class="form-label">Complainant Present</label>
                        <select class="form-select" name="complainant_present">
                            <option value="1" <?= ((int)($mr['complainant_present'] ?? 0) === 1) ? 'selected' : '' ?>>Yes</option>
                            <option value="0" <?= ((int)($mr['complainant_present'] ?? 0) === 0) ? 'selected' : '' ?>>No</option>
                        </select>
                    </div>

                    <div class="col-12 col-md-3">
                        <label class="form-label">Inirereklamo Present</label>
                        <select class="form-select" name="inirereklamo_present">
                            <option value="1" <?= ((int)($mr['inirereklamo_present'] ?? 0) === 1) ? 'selected' : '' ?>>Yes</option>
                            <option value="0" <?= ((int)($mr['inirereklamo_present'] ?? 0) === 0) ? 'selected' : '' ?>>No</option>
                        </select>
                    </div>

                    <div class="col-12 col-md-3">
                        <label class="form-label">Hearing Result</label>
                        <input class="form-control" name="hearing_result" value="<?= h((string)($mr['hearing_result'] ?? '')) ?>" placeholder="Completed/Settled/etc">
                    </div>

                    <div class="col-12 col-md-3">
                        <label class="form-label">No-show Count</label>
                        <input class="form-control" value="<?= h((string)($mr['no_show_count'] ?? 0)) ?>" readonly>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Notes</label>
                        <textarea class="form-control" rows="3" name="notes"><?= h((string)($mr['notes'] ?? '')) ?></textarea>
                    </div>

                    <div class="col-12">
                        <button class="btn btn-primary btn-touch" type="submit">Record Hearing</button>
                        <?php if ((int)($mr['is_failed'] ?? 0) === 1): ?>
                            <div class="text-muted small mt-2">Failed reason: <?= h((string)($mr['failed_reason'] ?? '')) ?></div>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

<?php else: ?>

    <div class="cardish">
        <div class="table-responsive-sticky">
            <table class="table table-hover align-middle mb-0">
                <thead>
                <tr>
                    <th>Case Title</th>
                    <th>Resident</th>
                    <th>Status</th>
                    <th class="d-none d-lg-table-cell">Scheduled</th>
                    <th class="d-none d-md-table-cell">Created</th>
                    <th style="width:110px"></th>
                </tr>
                </thead>
                <tbody>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="6" class="text-muted p-4">No mediation requests.</td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td class="fw-semibold"><?= h((string)$row['case_title']) ?></td>
                            <td><?= h((string)$row['last_name']) ?>, <?= h((string)$row['first_name']) ?></td>
                            <td><span class="badge text-bg-secondary"><?= h((string)$row['status']) ?></span></td>
                            <td class="d-none d-lg-table-cell text-muted small"><?= h((string)($row['scheduled_at'] ?? '')) ?></td>
                            <td class="d-none d-md-table-cell text-muted small"><?= h((string)$row['created_at']) ?></td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-secondary" href="/BMIS/barangay-system/admin/mediation.php?action=view&id=<?= h((string)$row['id']) ?>">View</a>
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
