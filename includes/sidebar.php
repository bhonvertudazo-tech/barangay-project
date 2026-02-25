<?php
$path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
function nav_active(string $needle, string $path): string {
    return str_contains($path, $needle) ? ' active' : '';
}
?>
<aside class="sidebar">
    <div class="brand">
        <div class="brand-badge">
            <i class="bi bi-shield-check"></i>
        </div>
        <div class="brand-text">
            <span class="brand-main">BMIS</span>
            <span class="brand-sub">Pro</span>
        </div>
    </div>
    <div class="nav">
        <a class="nav-link<?= nav_active('/admin/dashboard.php', $path) ?>" href="/BMIS/barangay-system/admin/dashboard.php">
            <i class="bi bi-speedometer2"></i>
            <span>Dashboard</span>
        </a>
        <a class="nav-link<?= nav_active('/admin/residents.php', $path) ?>" href="/BMIS/barangay-system/admin/residents.php">
            <i class="bi bi-people"></i>
            <span>Residents</span>
        </a>
        <a class="nav-link<?= nav_active('/admin/documents.php', $path) ?>" href="/BMIS/barangay-system/admin/documents.php">
            <i class="bi bi-file-earmark-text"></i>
            <span>Documents</span>
        </a>
        <a class="nav-link<?= nav_active('/admin/blotter.php', $path) ?>" href="/BMIS/barangay-system/admin/blotter.php">
            <i class="bi bi-journal-text"></i>
            <span>Blotter</span>
        </a>
        <a class="nav-link<?= nav_active('/admin/mediation.php', $path) ?>" href="/BMIS/barangay-system/admin/mediation.php">
            <i class="bi bi-people-fill"></i>
            <span>Mediation</span>
        </a>
        <a class="nav-link<?= nav_active('/admin/notifications.php', $path) ?>" href="/BMIS/barangay-system/admin/notifications.php">
            <i class="bi bi-bell"></i>
            <span>Notifications</span>
        </a>
    </div>
    <div class="sidebar-footer">
        <div class="user-card">
            <div class="user-avatar">
                <?= strtoupper(substr($_SESSION['user']['full_name'] ?? 'A', 0, 1)) ?>
            </div>
            <div class="user-info">
                <div class="user-name"><?= htmlspecialchars($_SESSION['user']['full_name'] ?? 'Admin') ?></div>
                <div class="user-role"><?= ucfirst($_SESSION['user']['role'] ?? 'Administrator') ?></div>
            </div>
            <div class="user-status" title="Online"></div>
        </div>
    </div>
</aside>
