<?php
$title = 'Not Found';
http_response_code(404);
echo 'Not Found.';
exit;

$title = 'Create Admin/Staff';
require_once __DIR__ . '/../includes/header.php';

require_role(['admin']);

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validate($_POST['csrf_token'] ?? null);

    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $role = (string)($_POST['role'] ?? 'staff');

    if ($fullName === '' || $username === '' || $password === '') {
        $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Please fill in all required fields.'];
        redirect('/BMIS/barangay-system/admin/register_admin.php');
    }

    if (!in_array($role, ['admin', 'staff'], true)) {
        $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Invalid role.'];
        redirect('/BMIS/barangay-system/admin/register_admin.php');
    }

    $stmt = $pdo->prepare('SELECT 1 FROM users WHERE username = :u LIMIT 1');
    $stmt->execute([':u' => $username]);
    if ($stmt->fetchColumn()) {
        $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Username already exists.'];
        redirect('/BMIS/barangay-system/admin/register_admin.php');
    }

    $stmt = $pdo->prepare('INSERT INTO users (username, password, full_name, role, resident_id, is_active) VALUES (:u, :p, :n, :r, NULL, 1)');
    $stmt->execute([
        ':u' => $username,
        ':p' => password_hash($password, PASSWORD_DEFAULT),
        ':n' => $fullName,
        ':r' => $role,
    ]);

    $_SESSION['flash'] = ['type' => 'success', 'text' => ucfirst($role) . ' account created successfully.'];
    redirect('/BMIS/barangay-system/admin/register_admin.php');
}
?>

<div class="cardish p-3 p-md-4" style="max-width:720px">
    <div class="h5 mb-1">Create Admin/Staff Account</div>
    <div class="text-muted mb-3">Admin-only page to add new admin or staff users.</div>

    <?php if (is_array($flash) && !empty($flash['text'])): ?>
        <div class="alert alert-<?= h((string)($flash['type'] ?? 'info')) ?>" role="alert"><?= h((string)$flash['text']) ?></div>
    <?php endif; ?>

    <form method="post" class="row g-3">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">

        <div class="col-12 col-md-6">
            <label class="form-label">Full Name *</label>
            <input class="form-control" name="full_name" required>
        </div>

        <div class="col-12 col-md-3">
            <label class="form-label">Username *</label>
            <input class="form-control" name="username" autocomplete="off" required>
        </div>

        <div class="col-12 col-md-3">
            <label class="form-label">Password *</label>
            <input class="form-control" type="password" name="password" autocomplete="new-password" required>
        </div>

        <div class="col-12 col-md-4">
            <label class="form-label">Role *</label>
            <select class="form-select" name="role" required>
                <option value="staff">Staff</option>
                <option value="admin">Admin</option>
            </select>
        </div>

        <div class="col-12 d-flex gap-2">
            <button class="btn btn-primary btn-touch" type="submit">Create Account</button>
            <a class="btn btn-outline-secondary btn-touch" href="/BMIS/barangay-system/admin/dashboard.php">Back</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
