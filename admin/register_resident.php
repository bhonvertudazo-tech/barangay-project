<?php
$title = 'Not Found';
http_response_code(404);
echo 'Not Found.';
exit;

$title = 'Create Resident Account';
require_once __DIR__ . '/../includes/header.php';

require_role(['admin', 'staff']);

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validate($_POST['csrf_token'] ?? null);

    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    $firstName = trim((string)($_POST['first_name'] ?? ''));
    $middleName = trim((string)($_POST['middle_name'] ?? ''));
    $lastName = trim((string)($_POST['last_name'] ?? ''));
    $birthDate = trim((string)($_POST['birth_date'] ?? ''));
    $gender = (string)($_POST['gender'] ?? '');
    $civilStatus = (string)($_POST['civil_status'] ?? '');
    $address = trim((string)($_POST['address'] ?? ''));
    $contact = trim((string)($_POST['contact_number'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $occupation = trim((string)($_POST['occupation'] ?? ''));

    if ($username === '' || $password === '' || $fullName === '' || $firstName === '' || $lastName === '' || $birthDate === '' || $address === '') {
        $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Please fill in all required fields.'];
        redirect('/BMIS/barangay-system/admin/register_resident.php');
    }

    if (!in_array($gender, ['Male', 'Female'], true)) {
        $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Invalid gender.'];
        redirect('/BMIS/barangay-system/admin/register_resident.php');
    }

    if (!in_array($civilStatus, ['Single', 'Married', 'Widowed', 'Separated'], true)) {
        $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Invalid civil status.'];
        redirect('/BMIS/barangay-system/admin/register_resident.php');
    }

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Invalid email address.'];
        redirect('/BMIS/barangay-system/admin/register_resident.php');
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('SELECT 1 FROM users WHERE username = :u LIMIT 1');
        $stmt->execute([':u' => $username]);
        if ($stmt->fetchColumn()) {
            $pdo->rollBack();
            $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Username already exists.'];
            redirect('/BMIS/barangay-system/admin/register_resident.php');
        }

        if ($email !== '') {
            $stmt = $pdo->prepare('SELECT 1 FROM residents WHERE email = :e LIMIT 1');
            $stmt->execute([':e' => $email]);
            if ($stmt->fetchColumn()) {
                $pdo->rollBack();
                $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Resident email already exists.'];
                redirect('/BMIS/barangay-system/admin/register_resident.php');
            }
        }

        $stmt = $pdo->prepare('INSERT INTO residents (first_name, middle_name, last_name, birth_date, gender, civil_status, address, contact_number, email, occupation, is_active)
            VALUES (:fn, :mn, :ln, :bd, :g, :cs, :addr, :cn, :em, :occ, 1)');
        $stmt->execute([
            ':fn' => $firstName,
            ':mn' => ($middleName !== '' ? $middleName : null),
            ':ln' => $lastName,
            ':bd' => $birthDate,
            ':g' => $gender,
            ':cs' => $civilStatus,
            ':addr' => $address,
            ':cn' => ($contact !== '' ? $contact : null),
            ':em' => ($email !== '' ? $email : null),
            ':occ' => ($occupation !== '' ? $occupation : null),
        ]);

        $residentId = (int)$pdo->lastInsertId();

        $stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, role, resident_id, is_active)
            VALUES (:u, :p, :n, 'resident', :rid, 1)");
        $stmt->execute([
            ':u' => $username,
            ':p' => password_hash($password, PASSWORD_DEFAULT),
            ':n' => $fullName,
            ':rid' => $residentId,
        ]);

        $pdo->commit();

        $_SESSION['flash'] = ['type' => 'success', 'text' => 'Resident account created successfully.'];
        redirect('/BMIS/barangay-system/admin/register_resident.php');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log((string)$e);
        $_SESSION['flash'] = ['type' => 'danger', 'text' => 'Failed to create resident account.'];
        redirect('/BMIS/barangay-system/admin/register_resident.php');
    }
}
?>

<div class="cardish p-3 p-md-4" style="max-width:980px">
    <div class="h5 mb-1">Create Resident Account</div>
    <div class="text-muted mb-3">For mobile app login: creates resident profile + username/password.</div>

    <?php if (is_array($flash) && !empty($flash['text'])): ?>
        <div class="alert alert-<?= h((string)($flash['type'] ?? 'info')) ?>" role="alert"><?= h((string)$flash['text']) ?></div>
    <?php endif; ?>

    <form method="post" class="row g-3">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">

        <div class="col-12">
            <div class="fw-semibold">Login Details</div>
        </div>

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

        <div class="col-12 mt-2">
            <div class="fw-semibold">Resident Profile</div>
        </div>

        <div class="col-12 col-md-4">
            <label class="form-label">First Name *</label>
            <input class="form-control" name="first_name" required>
        </div>

        <div class="col-12 col-md-4">
            <label class="form-label">Middle Name</label>
            <input class="form-control" name="middle_name">
        </div>

        <div class="col-12 col-md-4">
            <label class="form-label">Last Name *</label>
            <input class="form-control" name="last_name" required>
        </div>

        <div class="col-12 col-md-4">
            <label class="form-label">Birth Date *</label>
            <input class="form-control" type="date" name="birth_date" required>
        </div>

        <div class="col-12 col-md-4">
            <label class="form-label">Gender *</label>
            <select class="form-select" name="gender" required>
                <option value="Male">Male</option>
                <option value="Female">Female</option>
            </select>
        </div>

        <div class="col-12 col-md-4">
            <label class="form-label">Civil Status *</label>
            <select class="form-select" name="civil_status" required>
                <option value="Single">Single</option>
                <option value="Married">Married</option>
                <option value="Widowed">Widowed</option>
                <option value="Separated">Separated</option>
            </select>
        </div>

        <div class="col-12">
            <label class="form-label">Address *</label>
            <textarea class="form-control" name="address" rows="3" required></textarea>
        </div>

        <div class="col-12 col-md-4">
            <label class="form-label">Contact Number</label>
            <input class="form-control" name="contact_number">
        </div>

        <div class="col-12 col-md-4">
            <label class="form-label">Email</label>
            <input class="form-control" type="email" name="email">
        </div>

        <div class="col-12 col-md-4">
            <label class="form-label">Occupation</label>
            <input class="form-control" name="occupation">
        </div>

        <div class="col-12 d-flex gap-2">
            <button class="btn btn-primary btn-touch" type="submit">Create Account</button>
            <a class="btn btn-outline-secondary btn-touch" href="/BMIS/barangay-system/admin/dashboard.php">Back</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
