<?php
require_once __DIR__ . '/includes/config.php';

if (!empty($_SESSION['user'])) {
    redirect('/BMIS/barangay-system/admin/dashboard.php');
}

$error = '';
$next = (string)($_GET['next'] ?? '');
if ($next !== '' && !str_starts_with($next, '/BMIS/barangay-system/')) {
    $next = '';
}

$adminExists = ((int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn() > 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validate($_POST['csrf_token'] ?? null);

    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    $postedNext = (string)($_POST['next'] ?? '');
    if ($postedNext !== '' && str_starts_with($postedNext, '/BMIS/barangay-system/')) {
        $next = $postedNext;
    }

    $stmt = $pdo->prepare('SELECT id, username, password, full_name, role, is_active FROM users WHERE username = :u LIMIT 1');
    $stmt->execute([':u' => $username]);
    $user = $stmt->fetch();

    if (!$user || (int)$user['is_active'] !== 1 || !password_verify($password, (string)$user['password'])) {
        $error = 'Invalid credentials.';
    } else {
        $_SESSION['user'] = [
            'id' => (int)$user['id'],
            'username' => (string)$user['username'],
            'full_name' => (string)$user['full_name'],
            'role' => (string)$user['role'],
        ];

        if ($next !== '') {
            redirect($next);
        }

        redirect('/BMIS/barangay-system/admin/dashboard.php');
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - BMIS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/BMIS/barangay-system/css/style.css" rel="stylesheet">
</head>
<body class="d-flex align-items-center" style="min-height:100vh">
<div class="container" style="max-width:420px">
    <div class="cardish p-4">
        <div class="h4 mb-1">BMIS</div>
        <div class="text-muted mb-3">Admin/Staff Login</div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger" role="alert"><?= h($error) ?></div>
        <?php endif; ?>

        <form method="post" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="next" value="<?= h($next) ?>">
            <div class="mb-3">
                <label class="form-label">Username</label>
                <input class="form-control" name="username" autocomplete="username" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <input class="form-control" type="password" name="password" autocomplete="current-password" required>
            </div>
            <button class="btn btn-primary w-100 btn-touch" type="submit">Sign in</button>
        </form>

        <?php if (!$adminExists): ?>
            <div class="mt-3 text-center">
                <a class="link-secondary text-decoration-none" href="/BMIS/barangay-system/register.php">Create Admin Account</a>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
