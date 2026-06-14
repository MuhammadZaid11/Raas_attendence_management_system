<?php
$pageTitle = 'Teachers';
$base_path = dirname(dirname(__DIR__));
require_once $base_path . '/includes/auth_check.php';
require_role('admin');
require_once $base_path . '/config/database.php';

// Get statistics
$stmt = $pdo->query("SELECT COUNT(*) as total, SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as active FROM users WHERE role = 'teacher'");
$stats = $stmt->fetch(PDO::FETCH_ASSOC);
$total_teachers = $stats['total'] ?? 0;
$active_teachers = $stats['active'] ?? 0;

$stmt = $pdo->query("SELECT COUNT(DISTINCT teacher_id) as count FROM teacher_trades");
$assigned_stats = $stmt->fetch(PDO::FETCH_ASSOC);
$assigned_trades = $assigned_stats['count'] ?? 0;

// Search filter
$search = $_GET['search'] ?? '';
$search_param = "%$search%";

$query = "
    SELECT u.*, GROUP_CONCAT(t.trade_name SEPARATOR ', ') as assigned_trades
    FROM users u
    LEFT JOIN teacher_trades tt ON u.id = tt.teacher_id
    LEFT JOIN trades t ON tt.trade_id = t.id
    WHERE u.role = 'teacher'
";
$params = [];

if (!empty($search)) {
    $query .= " AND (u.name LIKE ? OR u.email LIKE ? OR u.username LIKE ?)";
    $params = [$search_param, $search_param, $search_param];
}

$query .= " GROUP BY u.id ORDER BY u.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$teachers = $stmt->fetchAll();

require_once $base_path . '/includes/modern-layout-start.php';
?>

<!-- Page Header -->
<div class="page-header mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1 class="page-title"><i class="bi bi-person-check"></i> Teachers</h1>
            <p class="page-subtitle">Manage and track all teachers</p>
        </div>
        <div class="page-actions">
            <a href="add.php" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> Add Teacher
            </a>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="kpi-grid mb-4">
    <div class="kpi-card">
        <div class="kpi-label">Total Teachers</div>
        <div class="kpi-value"><?= $total_teachers ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Active</div>
        <div class="kpi-value" style="color: var(--success);"><?= $active_teachers ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Assigned to Trades</div>
        <div class="kpi-value" style="color: var(--primary-400);"><?= $assigned_trades ?></div>
    </div>
</div>

<?php display_flash_message(); ?>

<!-- Filters -->
<form method="GET" class="card mb-4">
    <div class="card-body d-flex gap-3 align-items-end">
        <div class="form-group mb-0 flex-grow-1">
            <label class="form-label">Search Teachers</label>
            <input type="text" name="search" class="form-control" placeholder="Search by name, username, or email..." value="<?= htmlspecialchars($search) ?>">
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

<!-- Teachers Table -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Teacher</th>
                        <th>Username</th>
                        <th>Assigned Trades</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($teachers)): ?>
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted">No teachers found</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($teachers as $teacher): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <div class="profile-avatar bg-primary text-white d-flex align-items-center justify-content-center rounded-circle" style="width: 40px; height: 40px;">
                                    <?= strtoupper(substr($teacher['name'], 0, 1)) ?>
                                </div>
                                <div>
                                    <div class="fw-bold"><?= htmlspecialchars($teacher['name']) ?></div>
                                    <div class="text-muted small"><?= htmlspecialchars($teacher['email']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($teacher['username']) ?></td>
                        <td>
                            <?php if ($teacher['assigned_trades']): ?>
                                <span class="badge bg-info text-dark"><?= htmlspecialchars($teacher['assigned_trades']) ?></span>
                            <?php else: ?>
                                <span class="text-muted small">None</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($teacher['status']): ?>
                                <span class="badge bg-success bg-opacity-10 text-success border border-success">Active</span>
                            <?php else: ?>
                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <div class="d-flex justify-content-end gap-2">
                                <a href="edit.php?id=<?= $teacher['id'] ?>" class="btn btn-icon secondary btn-sm" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form action="delete.php" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this teacher?');">
                                    <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                                    <input type="hidden" name="id" value="<?= $teacher['id'] ?>">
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
