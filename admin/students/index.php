<?php
/**
 * Modern Students Management - Index Page
 */

$pageTitle = 'Students';

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

// Verify user is admin
if ($_SESSION['role'] !== 'admin') {
    header('Location: /system/teacher/dashboard.php');
    exit;
}

// Handle delete
$success = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    try {
        $student_id = clean_input($_POST['student_id']);
        $stmt = $pdo->prepare('UPDATE students SET status = 0 WHERE id = ?');
        $stmt->execute([$student_id]);
        $success = 'Student deactivated successfully';
    } catch (Exception $e) {
        $error = 'Failed to deactivate student';
    }
}

// Get statistics
try {
    $stmt = $pdo->query('SELECT COUNT(*) as count FROM students WHERE status = 1');
    $total_students = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
    $stmt = $pdo->query('SELECT COUNT(*) as count FROM students WHERE status = 1 AND id IN (SELECT DISTINCT student_id FROM attendance)');
    $active_students = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    
    $inactive_students = $total_students - $active_students;
} catch (Exception $e) {
    $total_students = $active_students = $inactive_students = 0;
}

// Get students data with pagination
$search = clean_input($_GET['search'] ?? '');
$trade_filter = clean_input($_GET['trade'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 15;
$offset = ($page - 1) * $limit;

try {
    // Get total count
    $count_query = 'SELECT COUNT(*) as count FROM students WHERE status = 1';
    $params = [];
    
    if ($search) {
        $count_query .= " AND (name LIKE ? OR email LIKE ? OR student_code LIKE ?)";
        $search_term = "%$search%";
        $params = [$search_term, $search_term, $search_term];
    }
    if ($trade_filter) {
        $count_query .= " AND trade_id = ?";
        $params[] = $trade_filter;
    }
    
    $stmt = $pdo->prepare($count_query);
    $stmt->execute($params);
    $total = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
    $pages = ceil($total / $limit);

    // Get students
    $query = 'SELECT s.*, t.trade_name FROM students s 
              LEFT JOIN trades t ON s.trade_id = t.id 
              WHERE s.status = 1';
    
    $params = [];
    if ($search) {
        $query .= " AND (s.name LIKE ? OR s.email LIKE ? OR s.student_code LIKE ?)";
        $search_term = "%$search%";
        $params = [$search_term, $search_term, $search_term];
    }
    if ($trade_filter) {
        $query .= " AND s.trade_id = ?";
        $params[] = $trade_filter;
    }
    
    $query .= " ORDER BY s.created_at DESC LIMIT $limit OFFSET $offset";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get trades for filter dropdown
    $trades_stmt = $pdo->query('SELECT id, trade_name FROM trades WHERE status = 1 ORDER BY trade_name');
    $trades = $trades_stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    error_log($e->getMessage());
    $students = [];
    $trades = [];
}

?>
<?php require_once __DIR__ . '/../../includes/modern-layout-start.php'; ?>

<style>
    .page-header-actions {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: var(--spacing-2xl);
        flex-wrap: wrap;
        gap: var(--spacing-lg);
    }

    .search-filter {
        display: flex;
        gap: var(--spacing-md);
        flex: 1;
        max-width: 500px;
    }

    .search-filter input,
    .search-filter select {
        padding: var(--spacing-md);
        border: 1px solid var(--border-color);
        border-radius: var(--radius-md);
        background: var(--bg-primary);
        color: var(--text-primary);
        font-size: var(--text-sm);
    }

    .stat-cards {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: var(--spacing-lg);
        margin-bottom: var(--spacing-2xl);
    }

    .stat-card {
        background: var(--bg-secondary);
        border: 1px solid var(--border-color);
        border-radius: var(--radius-lg);
        padding: var(--spacing-lg);
        text-align: center;
    }

    .stat-value {
        font-size: 2rem;
        font-weight: 700;
        color: var(--primary);
        margin-bottom: var(--spacing-sm);
    }

    .stat-label {
        color: var(--text-tertiary);
        font-size: var(--text-sm);
    }

    .table-container {
        background: var(--bg-secondary);
        border: 1px solid var(--border-color);
        border-radius: var(--radius-lg);
        overflow: hidden;
    }

    .table {
        width: 100%;
        border-collapse: collapse;
    }

    .table thead {
        background: var(--bg-tertiary);
    }

    .table th {
        padding: var(--spacing-md) var(--spacing-lg);
        text-align: left;
        font-weight: 600;
        color: var(--text-primary);
        font-size: var(--text-sm);
        border-bottom: 2px solid var(--border-color);
    }

    .table td {
        padding: var(--spacing-md) var(--spacing-lg);
        border-bottom: 1px solid var(--border-color);
        color: var(--text-secondary);
    }

    .table tbody tr:hover {
        background: var(--bg-tertiary);
    }

    .badge {
        display: inline-block;
        padding: 0.25rem 0.75rem;
        border-radius: 9999px;
        font-size: var(--text-xs);
        font-weight: 600;
    }

    .badge-success {
        background: rgba(34, 197, 94, 0.2);
        color: var(--success);
    }

    .badge-warning {
        background: rgba(245, 158, 11, 0.2);
        color: var(--warning);
    }

    .action-buttons {
        display: flex;
        gap: var(--spacing-sm);
    }

    .action-btn {
        width: 32px;
        height: 32px;
        border: none;
        border-radius: var(--radius-sm);
        background: var(--bg-tertiary);
        color: var(--text-primary);
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.9rem;
        transition: all 0.3s ease;
    }

    .action-btn:hover {
        background: var(--primary);
        color: white;
    }

    .pagination {
        display: flex;
        justify-content: center;
        gap: var(--spacing-sm);
        margin-top: var(--spacing-2xl);
        padding: var(--spacing-lg) 0;
    }

    .pagination a, .pagination span {
        padding: 0.5rem 0.75rem;
        border: 1px solid var(--border-color);
        border-radius: var(--radius-sm);
        text-decoration: none;
        color: var(--text-primary);
    }

    .pagination a:hover {
        background: var(--primary);
        color: white;
        border-color: var(--primary);
    }

    .pagination .active {
        background: var(--primary);
        color: white;
        border-color: var(--primary);
    }

    .alert {
        padding: var(--spacing-lg);
        border-radius: var(--radius-lg);
        margin-bottom: var(--spacing-lg);
    }

    .alert-success {
        background: rgba(34, 197, 94, 0.1);
        border: 1px solid var(--success);
        color: var(--success);
    }

    .alert-error {
        background: rgba(239, 68, 68, 0.1);
        border: 1px solid var(--danger);
        color: var(--danger);
    }
</style>

<!-- Page Header -->
<div class="page-header mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1 class="page-title"><i class="bi bi-people"></i> Students Management</h1>
            <p class="page-subtitle">Manage all students in the system</p>
        </div>
        <div class="page-actions">
            <a href="add.php" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> Add Student
            </a>
        </div>
    </div>
</div>

<!-- Alerts -->
<?php if ($success): ?>
    <div class="alert alert-success">
        <i class="bi bi-check-circle"></i> <?= htmlspecialchars($success) ?>
    </div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-error">
        <i class="bi bi-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<!-- Statistics -->
<div class="kpi-grid mb-4">
    <div class="kpi-card">
        <div class="kpi-label">Total Students</div>
        <div class="kpi-value"><?= $total_students ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Active Students</div>
        <div class="kpi-value" style="color: var(--success);"><?= $active_students ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Inactive Students</div>
        <div class="kpi-value" style="color: var(--danger);"><?= $inactive_students ?></div>
    </div>
</div>

<!-- Search & Filter -->
<form method="GET" class="card mb-4">
    <div class="card-body d-flex flex-wrap gap-3 align-items-end">
        <div class="form-group mb-0 flex-grow-1" style="min-width: 250px;">
            <label class="form-label">Search Students</label>
            <input type="text" name="search" class="form-control" placeholder="Search by name, email, or student code..." value="<?= htmlspecialchars($search) ?>">
        </div>
        <div class="form-group mb-0" style="min-width: 200px;">
            <label class="form-label">Filter by Trade</label>
            <select name="trade" class="form-control">
                <option value="">All Trades</option>
                <?php foreach ($trades as $trade): ?>
                    <option value="<?= $trade['id'] ?>" <?= $trade_filter == $trade['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($trade['trade_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group mb-0 d-flex gap-2">
            <button type="submit" class="btn btn-primary h-100">
                <i class="bi bi-search"></i> Search
            </button>
            <?php if (!empty($search) || !empty($trade_filter)): ?>
            <a href="index.php" class="btn btn-secondary h-100">Clear</a>
            <?php endif; ?>
        </div>
    </div>
</form>

<!-- Students Table -->
<div class="table-container">
    <table class="table">
        <thead>
            <tr>
                <th>Student Code</th>
                <th>Name</th>
                <th>Email</th>
                <th>Trade</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($students)): ?>
                <?php foreach ($students as $student): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($student['student_code']) ?></strong></td>
                    <td><?= htmlspecialchars($student['name']) ?></td>
                    <td><?= htmlspecialchars($student['email']) ?></td>
                    <td><span class="badge badge-success"><?= htmlspecialchars($student['trade_name'] ?? 'N/A') ?></span></td>
                    <td><?= $student['status'] == 1 ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-warning">Inactive</span>' ?></td>
                    <td>
                        <div class="action-buttons">
                            <button class="action-btn" title="View" onclick="alert('View Student')">
                                <i class="bi bi-eye"></i>
                            </button>
                            <button class="action-btn" title="Edit" onclick="alert('Edit Student')">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="student_id" value="<?= $student['id'] ?>">
                                <button type="submit" class="action-btn" title="Delete" style="background: rgba(239, 68, 68, 0.1); color: var(--danger);">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" style="text-align: center; padding: var(--spacing-2xl);">
                        <i class="bi bi-inbox" style="font-size: 2rem; margin-right: var(--spacing-md);"></i>
                        <p>No students found</p>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- Pagination -->
    <?php if ($pages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
            <a href="?page=1&search=<?= $search ?>&trade=<?= $trade_filter ?>" class="pagination-link">First</a>
            <a href="?page=<?= $page - 1 ?>&search=<?= $search ?>&trade=<?= $trade_filter ?>" class="pagination-link">Previous</a>
        <?php endif; ?>

        <?php for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++): ?>
            <?php if ($i === $page): ?>
                <span class="active"><?= $i ?></span>
            <?php else: ?>
                <a href="?page=<?= $i ?>&search=<?= $search ?>&trade=<?= $trade_filter ?>" class="pagination-link"><?= $i ?></a>
            <?php endif; ?>
        <?php endfor; ?>

        <?php if ($page < $pages): ?>
            <a href="?page=<?= $page + 1 ?>&search=<?= $search ?>&trade=<?= $trade_filter ?>" class="pagination-link">Next</a>
            <a href="?page=<?= $pages ?>&search=<?= $search ?>&trade=<?= $trade_filter ?>" class="pagination-link">Last</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/modern-layout-end.php'; ?>
