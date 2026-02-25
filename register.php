<?php
require_once __DIR__ . '/includes/config.php';

$adminExists = ((int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn() > 0);
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($adminExists) {
        $message = 'Admin registration is disabled because an admin account already exists.';
        $messageType = 'danger';
    } else {
        csrf_validate($_POST['csrf_token'] ?? null);

        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');

        if ($fullName === '' || $username === '' || $password === '') {
            $message = 'All fields are required.';
            $messageType = 'danger';
        } elseif (strlen($password) < 6) {
            $message = 'Password must be at least 6 characters.';
            $messageType = 'danger';
        } elseif ($password !== $confirmPassword) {
            $message = 'Passwords do not match.';
            $messageType = 'danger';
        } else {
            $stmt = $pdo->prepare('SELECT id FROM users WHERE username = :u LIMIT 1');
            $stmt->execute([':u' => $username]);

            if ($stmt->fetch()) {
                $message = 'Username already taken. Please choose another.';
                $messageType = 'danger';
            } else {
                $stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, role, resident_id, is_active) VALUES (:u, :p, :n, 'admin', NULL, 1)");
                $stmt->execute([
                    ':u' => $username,
                    ':p' => password_hash($password, PASSWORD_DEFAULT),
                    ':n' => $fullName,
                ]);

                $message = 'Admin account created successfully. Please sign in.';
                $messageType = 'success';

                header('Refresh: 2; url=/BMIS/barangay-system/login.php');
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Admin - BMIS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f6f8fb;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .register-card {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.08);
            padding: 2rem;
            width: 100%;
            max-width: 480px;
        }
        .register-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        .register-subtitle {
            color: #6b7280;
            margin-bottom: 1.5rem;
        }
        .btn-primary {
            background: #0d6efd;
            border: none;
            padding: 0.75rem;
            font-weight: 600;
        }
        .login-link {
            text-align: center;
            margin-top: 1rem;
        }
        .login-link a {
            color: #6b7280;
            text-decoration: none;
        }
        .login-link a:hover {
            color: #0d6efd;
        }
    </style>
</head>
<body>
    <div class="register-card">
        <div class="register-title">Register Admin</div>
        <div class="register-subtitle">Create your admin account for BMIS</div>
        
        <?php if ($message): ?>
            <div class="alert alert-<?= $messageType ?>"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        
        <form method="POST" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            
            <div class="mb-3">
                <label class="form-label">Full Name *</label>
                <input type="text" name="full_name" class="form-control" required autofocus>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Username *</label>
                <input type="text" name="username" class="form-control" autocomplete="off" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Password *</label>
                <input type="password" name="password" class="form-control" autocomplete="new-password" required>
                <div class="form-text">Minimum 6 characters</div>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Confirm Password *</label>
                <input type="password" name="confirm_password" class="form-control" autocomplete="new-password" required>
            </div>
            
            <button type="submit" class="btn btn-primary w-100" <?= $adminExists ? 'disabled' : '' ?>>Create Admin Account</button>
        </form>
        
        <div class="login-link">
            Already have an account? <a href="/BMIS/barangay-system/login.php">Sign In</a>
        </div>
    </div>
</body>
</html>
