<?php
$title = 'Notifications';
require_once __DIR__ . '/../includes/header.php';

require_role(['admin', 'staff']);

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$residents = $pdo->query('SELECT id, first_name, last_name FROM residents ORDER BY last_name, first_name LIMIT 2000')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validate($_POST['csrf_token'] ?? null);

    $mode = (string)($_POST['mode'] ?? 'one');
    $residentId = (int)($_POST['resident_id'] ?? 0);
    $titleText = trim((string)($_POST['title'] ?? ''));
    $bodyText = trim((string)($_POST['body'] ?? ''));

    if ($titleText === '' || $bodyText === '') {
        $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Title and message are required.'];
        redirect('/BMIS/barangay-system/admin/notifications.php');
    }

    if ($mode === 'all') {
        $stmt = $pdo->query('SELECT id FROM residents WHERE is_active=1');
        $ids = $stmt->fetchAll();

        $ins = $pdo->prepare('INSERT INTO resident_notifications (resident_id, title, body, is_read) VALUES (:rid, :t, :b, 0)');
        foreach ($ids as $row) {
            $ins->execute([
                ':rid' => (int)$row['id'],
                ':t' => $titleText,
                ':b' => $bodyText,
            ]);
        }

        $_SESSION['flash'] = ['type' => 'success', 'text' => 'Notification sent to all active residents.'];
        redirect('/BMIS/barangay-system/admin/notifications.php');
    }

    if ($residentId <= 0) {
        $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Select a resident.' ];
        redirect('/BMIS/barangay-system/admin/notifications.php');
    }

    $stmt = $pdo->prepare('INSERT INTO resident_notifications (resident_id, title, body, is_read) VALUES (:rid, :t, :b, 0)');
    $stmt->execute([
        ':rid' => $residentId,
        ':t' => $titleText,
        ':b' => $bodyText,
    ]);

    $_SESSION['flash'] = ['type' => 'success', 'text' => 'Notification sent.' ];
    redirect('/BMIS/barangay-system/admin/notifications.php');
}

$history = $pdo->query('SELECT n.id, n.title, n.body, n.is_read, n.created_at, r.first_name, r.last_name
    FROM resident_notifications n
    JOIN residents r ON r.id = n.resident_id
    ORDER BY n.created_at DESC
    LIMIT 200')->fetchAll();
?>

<?php if (is_array($flash) && !empty($flash['text'])): ?>
    <div class="alert alert-<?= h((string)($flash['type'] ?? 'info')) ?>" role="alert"><?= h((string)$flash['text']) ?></div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-12 col-lg-5">
        <div class="cardish p-3 p-md-4">
            <div class="h5 mb-1">Send Notification</div>
            <div class="text-muted mb-3">Send a message to one resident or all residents.</div>

            <form method="post" class="row g-3">
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">

                <div class="col-12">
                    <label class="form-label">Send To</label>
                    <select class="form-select" name="mode" onchange="document.getElementById('residentPicker').style.display = (this.value==='one'?'block':'none');">
                        <option value="one">One resident</option>
                        <option value="all">All active residents</option>
                    </select>
                </div>

                <div class="col-12" id="residentPicker">
                    <label class="form-label">Resident</label>
                    <select class="form-select" name="resident_id">
                        <option value="0">-- Select --</option>
                        <?php foreach ($residents as $r): ?>
                            <option value="<?= h((string)$r['id']) ?>"><?= h((string)$r['last_name']) ?>, <?= h((string)$r['first_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12">
                    <label class="form-label">Title</label>
                    <input class="form-control" name="title" required>
                </div>

                <div class="col-12">
                    <label class="form-label">Message</label>
                    <textarea class="form-control" name="body" rows="4" required></textarea>
                </div>

                <div class="col-12">
                    <button class="btn btn-primary btn-touch" type="submit">Send</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-12 col-lg-7">
        <div class="cardish p-3 p-md-4">
            <div class="h5 mb-1">History</div>
            <div class="text-muted mb-3">Latest 200 notifications.</div>

            <div class="table-responsive-sticky">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                    <tr>
                        <th>Resident</th>
                        <th>Title</th>
                        <th class="d-none d-lg-table-cell">Message</th>
                        <th>Read</th>
                        <th class="d-none d-md-table-cell">Created</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($history)): ?>
                        <tr><td colspan="5" class="text-muted p-4">No notifications yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($history as $n): ?>
                            <tr>
                                <td class="fw-semibold"><?= h((string)$n['last_name']) ?>, <?= h((string)$n['first_name']) ?></td>
                                <td><?= h((string)$n['title']) ?></td>
                                <td class="d-none d-lg-table-cell text-muted small" style="max-width:420px"><?= h((string)$n['body']) ?></td>
                                <td>
                                    <?php if ((int)$n['is_read'] === 1): ?>
                                        <span class="badge text-bg-success">Yes</span>
                                    <?php else: ?>
                                        <span class="badge text-bg-secondary">No</span>
                                    <?php endif; ?>
                                </td>
                                <td class="d-none d-md-table-cell text-muted small"><?= h((string)$n['created_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
