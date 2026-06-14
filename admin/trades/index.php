<?php
$pageTitle = 'Trades';
$base_path = dirname(dirname(__DIR__));
require_once $base_path . '/includes/auth_check.php';
require_role('admin');
require_once $base_path . '/config/database.php';

// Get statistics
$stmt = $pdo->query("SELECT COUNT(*) as total, SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as active FROM trades");
$stats = $stmt->fetch(PDO::FETCH_ASSOC);
$total_trades = $stats['total'] ?? 0;
$active_trades = $stats['active'] ?? 0;

// Search filter
$search = $_GET['search'] ?? '';
$search_param = "%$search%";

$query = "SELECT * FROM trades";
$params = [];

if (!empty($search)) {
    $query .= " WHERE trade_name LIKE ? OR description LIKE ?";
    $params = [$search_param, $search_param];
}

$query .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$trades = $stmt->fetchAll();

require_once $base_path . '/includes/modern-layout-start.php';
?>

<!-- Page Header -->
<div class="page-header mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1 class="page-title"><i class="bi bi-briefcase"></i> Trades</h1>
            <p class="page-subtitle">Manage all available trades and programs</p>
        </div>
        <div class="page-actions">
            <a href="add.php" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> Add Trade
            </a>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="kpi-grid mb-4">
    <div class="kpi-card">
        <div class="kpi-label">Total Trades</div>
        <div class="kpi-value"><?= $total_trades ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Active Trades</div>
        <div class="kpi-value" style="color: var(--success);"><?= $active_trades ?></div>
    </div>
</div>

<?php display_flash_message(); ?>

<!-- Filters -->
<form method="GET" class="card mb-4">
    <div class="card-body d-flex gap-3 align-items-end">
        <div class="form-group mb-0 flex-grow-1">
            <label class="form-label">Search Trades</label>
            <input type="text" name="search" class="form-control" placeholder="Search by trade name or description..." value="<?= htmlspecialchars($search) ?>">
        </div>
        <div class="form-group mb-0">
            <button type="submit" class="btn btn-primary h-100">
                <i class="bi bi-search"></i> Search
            </button>
            <?php if (!empty($search)): ?>
            <a href="index.php" class="btn btn-secondary h-100 ms-2">Clear</a>
            <?php endif; ?>
        </div>
    </div>
</form>

<!-- Trades Table -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th style="width: 80px;">ID</th>
                        <th>Trade Name</th>
                        <th>Description</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($trades)): ?>
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted">No trades found</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($trades as $trade): ?>
                    <tr>
                        <td class="text-muted fw-bold">#<?= $trade['id'] ?></td>
                        <td class="fw-bold"><?= htmlspecialchars($trade['trade_name']) ?></td>
                        <td class="text-muted small text-truncate" style="max-width: 300px;">
                            <?= htmlspecialchars($trade['description']) ?>
                        </td>
                        <td>
                            <?php if ($trade['status']): ?>
                                <span class="badge bg-success bg-opacity-10 text-success border border-success">Active</span>
                            <?php else: ?>
                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <div class="d-flex justify-content-end gap-2">
                                <a href="edit.php?id=<?= $trade['id'] ?>" class="btn btn-icon secondary btn-sm" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form action="delete.php" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this trade?');">
                                    <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                                    <input type="hidden" name="id" value="<?= $trade['id'] ?>">
                                    <button type="submit" class="btn btn-icon secondary btn-sm text-danger" title="Delete">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once $base_path . '/includes/modern-layout-end.php'; ?>
