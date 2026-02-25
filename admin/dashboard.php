<?php
$title = 'Dashboard Overview';
require_once __DIR__ . '/../includes/header.php';

require_role(['admin', 'staff']);

// Get statistics
$stats = [
    'residents' => (int)$pdo->query('SELECT COUNT(*) FROM residents')->fetchColumn(),
    'pending_documents' => (int)$pdo->query("SELECT COUNT(*) FROM documents WHERE status='Pending'")->fetchColumn(),
    'active_blotter' => (int)$pdo->query("SELECT COUNT(*) FROM blotter WHERE status='Active'")->fetchColumn(),
    'pending_mediations' => (int)$pdo->query("SELECT COUNT(*) FROM mediation_requests WHERE status='Pending'")->fetchColumn(),
];

// Get recent document requests
$recentDocs = $pdo->query("SELECT d.id, d.document_type, d.status, d.created_at, 
    r.first_name, r.last_name 
    FROM documents d 
    JOIN residents r ON r.id = d.resident_id 
    ORDER BY d.created_at DESC 
    LIMIT 5")->fetchAll();

?>

<!-- Dashboard Header -->
<div class="mb-4">
    <h4 class="mb-1">Dashboard Overview</h4>
    <p class="text-muted mb-0">Welcome back, Administrator. Here's what is happening in your barangay today.</p>
</div>

<!-- Stat Cards -->
<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-icon blue">
            <i class="bi bi-people"></i>
        </div>
        <div class="stat-content">
            <div class="stat-label">Total Registered Residents</div>
            <div class="stat-value"><?= number_format($stats['residents']) ?></div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon orange">
            <i class="bi bi-file-earmark-text"></i>
        </div>
        <div class="stat-content">
            <div class="stat-label">Pending Document Requests</div>
            <div class="stat-value"><?= number_format($stats['pending_documents']) ?></div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon red">
            <i class="bi bi-journal-text"></i>
        </div>
        <div class="stat-content">
            <div class="stat-label">Active Blotter Cases</div>
            <div class="stat-value"><?= number_format($stats['active_blotter']) ?></div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon green">
            <i class="bi bi-people-fill"></i>
        </div>
        <div class="stat-content">
            <div class="stat-label">Pending Mediations</div>
            <div class="stat-value"><?= number_format($stats['pending_mediations']) ?></div>
        </div>
    </div>
</div>

<!-- Recent Document Requests -->
<div class="cardish mb-4">
    <div class="cardish-header">
        <div>
            <div class="cardish-title">Recent Document Requests</div>
            <div class="cardish-subtitle">Real-time status of clearance and permit processing</div>
        </div>
        <a href="/BMIS/barangay-system/admin/documents.php" class="btn btn-sm btn-outline-primary">View All Requests</a>
    </div>
    <div class="cardish-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Resident Name</th>
                        <th>Document Type</th>
                        <th>Date Filed</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentDocs)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">No recent document requests</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recentDocs as $doc): 
                            $statusClass = match($doc['status']) {
                                'Pending' => 'pending',
                                'Approved', 'Released' => 'completed',
                                'Processing' => 'processing',
                                default => 'pending'
                            };
                            $statusIcon = match($doc['status']) {
                                'Pending' => 'hourglass-split',
                                'Approved', 'Released' => 'check-circle',
                                'Processing' => 'arrow-repeat',
                                default => 'hourglass-split'
                            };
                        ?>
                        <tr>
                            <td class="text-muted">REQ-<?= str_pad($doc['id'], 3, '0', STR_PAD_LEFT) ?></td>
                            <td class="fw-semibold"><?= htmlspecialchars($doc['first_name'] . ' ' . $doc['last_name']) ?></td>
                            <td><?= htmlspecialchars($doc['document_type']) ?></td>
                            <td class="text-muted"><?= date('M j, Y', strtotime($doc['created_at'])) ?></td>
                            <td>
                                <span class="status-badge <?= $statusClass ?>">
                                    <i class="bi bi-<?= $statusIcon ?>"></i>
                                    <?= htmlspecialchars($doc['status']) ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-primary" href="/BMIS/barangay-system/admin/documents.php?action=view&id=<?= $doc['id'] ?>">Open</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
