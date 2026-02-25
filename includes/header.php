<?php
require_once __DIR__ . '/config.php';
require_login();

$title = $title ?? 'BMIS';

// Get unread notifications count
$unreadCount = 0;
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM resident_notifications WHERE is_read = 0");
    $unreadCount = (int)$stmt->fetchColumn();
} catch (Throwable $e) {
    // ignore
}

$currentDate = date('M j, Y \· g:i A');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title) ?> · BMIS Pro</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/BMIS/barangay-system/css/style.css" rel="stylesheet">
</head>
<body>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<div class="app-shell">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-left">
                <button class="btn btn-outline-secondary d-lg-none" id="sidebarToggle" type="button" aria-label="Toggle menu">
                    <i class="bi bi-list"></i>
                </button>
                <div class="topbar-search d-none d-md-block">
                    <i class="bi bi-search"></i>
                    <input type="text" placeholder="Search residents, documents, or cases..." id="globalSearch">
                </div>
            </div>
            <div class="topbar-right">
                <div class="topbar-date d-none d-md-block"><?= $currentDate ?></div>
                <a href="/BMIS/barangay-system/admin/notifications.php" class="topbar-icon-btn">
                    <i class="bi bi-bell"></i>
                    <?php if ($unreadCount > 0): ?>
                        <span class="topbar-badge"><?= $unreadCount > 99 ? '99+' : $unreadCount ?></span>
                    <?php endif; ?>
                </a>
                <div class="topbar-avatar">
                    <?= strtoupper(substr($_SESSION['user']['full_name'] ?? 'A', 0, 1)) ?>
                </div>
            </div>
        </div>
        <div class="content">
<script>
(function(){
  var btn=document.getElementById('sidebarToggle');
  var overlay=document.getElementById('sidebarOverlay');
  function close(){document.body.classList.remove('sidebar-open');}
  function toggle(){document.body.classList.toggle('sidebar-open');}
  if(btn){btn.addEventListener('click',toggle);}
  if(overlay){overlay.addEventListener('click',close);}
})();
</script>
