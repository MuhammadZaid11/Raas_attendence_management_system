<?php
/**
 * Modern Students Management Page
 */

$pageTitle = 'Students';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Verify user is admin
if ($_SESSION['role'] !== 'admin') {
    header('Location: /system/teacher/dashboard.php');
    exit;
}

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $student_id = clean_input($_POST['student_id']);
    try {
        $stmt = $pdo->prepare('UPDATE students SET status = 0 WHERE id = ?');
        $stmt->execute([$student_id]);
        $success = 'Student deleted successfully';
    } catch (Exception $e) {
        $error = 'Failed to delete student';
    }
}

// Get students data
$search = clean_input($_GET['search'] ?? '');
$trade_filter = clean_input($_GET['trade'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

try {
    // Get total count
    $count_query = 'SELECT COUNT(*) as count FROM students WHERE status = 1';
    if ($search) $count_query .= " AND (name LIKE '%$search%' OR email LIKE '%$search%' OR student_code LIKE '%$search%')";
    if ($trade_filter) $count_query .= " AND trade_id = $trade_filter";
    $stmt = $pdo->query($count_query);
    $total = $stmt->fetch()['count'] ?? 0;
    $pages = ceil($total / $limit);

    // Get students
    $query = 'SELECT s.*, t.name as trade_name FROM students s 
              LEFT JOIN trades t ON s.trade_id = t.id 
              WHERE s.status = 1';
    if ($search) $query .= " AND (s.name LIKE '%$search%' OR s.email LIKE '%$search%' OR s.student_code LIKE '%$search%')";
    if ($trade_filter) $query .= " AND s.trade_id = $trade_filter";
    $query .= ' ORDER BY s.name ASC LIMIT ' . $limit . ' OFFSET ' . $offset;
    
    $stmt = $pdo->query($query);
    $students = $stmt->fetchAll();

    // Get trades for filter
    $trades_stmt = $pdo->query('SELECT id, name FROM trades WHERE status = 1 ORDER BY name');
    $trades = $trades_stmt->fetchAll();

    // Get statistics
    $stats_stmt = $pdo->query('
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as active,
            SUM(CASE WHEN status = 0 THEN 1 ELSE 0 END) as inactive
        FROM students
    ');
    $stats = $stats_stmt->fetch();

} catch (Exception $e) {
    error_log($e->getMessage());
    $students = [];
    $trades = [];
    $stats = ['total' => 0, 'active' => 0, 'inactive' => 0];
}

?>
<?php require_once __DIR__ . '/../includes/modern-layout-start.php'; ?>

<style>
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: var(--spacing-2xl);
        flex-wrap: wrap;
        gap: var(--spacing-lg);
    }

    .page-title-group h1 {
        font-size: var(--text-3xl);
        font-weight: 700;
        color: var(--text-primary);
        margin: 0 0 var(--spacing-xs) 0;
    }

    .page-title-group p {
        font-size: var(--text-sm);
        color: var(--text-tertiary);
        margin: 0;
    }

    .page-actions {
        display: flex;
        gap: var(--spacing-md);
    }

    .btn {
        padding: 10px 16px;
        border-radius: var(--radius-md);
        font-size: var(--text-sm);
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all var(--transition-base);
        border: none;
        text-decoration: none;
    }

    .btn-primary {
        background: linear-gradient(135deg, var(--primary-600) 0%, var(--primary-500) 100%);
        color: white;
        box-shadow: 0 4px 12px rgba(79, 70, 229, 0.3);
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(79, 70, 229, 0.4);
    }

    .btn-secondary {
        background: var(--bg-tertiary);
        color: var(--text-primary);
        border: 1px solid var(--border-color);
    }

    .btn-secondary:hover {
        background: var(--bg-secondary);
        border-color: var(--primary-500);
    }

    .btn-icon {
        width: 40px;
        height: 40px;
        padding: 0;
        justify-content: center;
        background: var(--bg-tertiary);
        color: var(--text-secondary);
    }

    .btn-icon:hover {
        background: var(--bg-secondary);
        color: var(--primary-600);
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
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
        font-size: var(--text-2xl);
        font-weight: 700;
        color: var(--primary-600);
        margin-bottom: var(--spacing-xs);
    }

    .stat-label {
        font-size: var(--text-sm);
        color: var(--text-tertiary);
    }

    .filters-container {
        background: var(--bg-secondary);
        border: 1px solid var(--border-color);
        border-radius: var(--radius-lg);
        padding: var(--spacing-lg);
        margin-bottom: var(--spacing-lg);
        display: flex;
        gap: var(--spacing-md);
        flex-wrap: wrap;
        align-items: center;
    }

    .form-group {
        display: flex;
        flex-direction: column;
        gap: var(--spacing-sm);
        flex: 1;
        min-width: 200px;
    }

    .form-label {
        font-size: var(--text-sm);
        font-weight: 600;
        color: var(--text-primary);
    }

    .form-control {
        padding: 10px 12px;
        background: var(--bg-tertiary);
        border: 1px solid var(--border-color);
        border-radius: var(--radius-md);
        font-size: var(--text-sm);
        color: var(--text-primary);
        transition: all var(--transition-base);
    }

    .form-control:focus {
        outline: none;
        border-color: var(--primary-500);
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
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
        border-bottom: 1px solid var(--border-color);
        position: sticky;
        top: 0;
    }

    .table th {
        padding: var(--spacing-md);
        text-align: left;
        font-size: var(--text-sm);
        font-weight: 600;
        color: var(--text-secondary);
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .table td {
        padding: var(--spacing-md);
        border-bottom: 1px solid var(--border-color);
        font-size: var(--text-sm);
        color: var(--text-primary);
    }

    .table tbody tr {
        transition: all var(--transition-base);
    }

    .table tbody tr:hover {
        background: var(--bg-tertiary);
    }

    .student-info {
        display: flex;
        align-items: center;
        gap: var(--spacing-sm);
    }

    .student-avatar {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--primary-600), var(--primary-400));
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 600;
        font-size: var(--text-sm);
    }

    .badge {
        display: inline-block;
        padding: 4px 12px;
        border-radius: 12px;
        font-size: var(--text-xs);
        font-weight: 600;
    }

    .badge-success {
        background: rgba(34, 197, 94, 0.1);
        color: var(--success);
    }

    .badge-danger {
        background: rgba(239, 68, 68, 0.1);
        color: var(--danger);
    }

    .table-actions {
        display: flex;
        gap: var(--spacing-sm);
        justify-content: flex-end;
    }

    .pagination {
        display: flex;
        gap: var(--spacing-sm);
        justify-content: center;
        padding: var(--spacing-lg);
        border-top: 1px solid var(--border-color);
    }

    .pagination-btn {
        padding: 8px 12px;
        background: var(--bg-tertiary);
        border: 1px solid var(--border-color);
        border-radius: var(--radius-md);
        color: var(--text-primary);
        font-size: var(--text-sm);
        cursor: pointer;
        transition: all var(--transition-base);
    }

    .pagination-btn:hover {
        background: var(--primary-600);
        border-color: var(--primary-600);
        color: white;
    }

    .pagination-btn.active {
        background: var(--primary-600);
        border-color: var(--primary-600);
        color: white;
    }

    .no-data {
        padding: var(--spacing-2xl);
        text-align: center;
        color: var(--text-tertiary);
    }

    .alert {
        padding: var(--spacing-md) var(--spacing-lg);
        border-radius: var(--radius-md);
        margin-bottom: var(--spacing-lg);
        display: flex;
        align-items: center;
        gap: var(--spacing-md);
        animation: slideInUp var(--transition-base);
    }

    .alert-success {
        background: rgba(34, 197, 94, 0.1);
        border: 1px solid rgba(34, 197, 94, 0.2);
        color: var(--success);
    }

    .alert-error {
        background: rgba(239, 68, 68, 0.1);
        border: 1px solid rgba(239, 68, 68, 0.2);
        color: var(--danger);
    }

    @media (max-width: 768px) {
        .page-header {
            flex-direction: column;
            align-items: flex-start;
        }

        .filters-container {
            flex-direction: column;
        }

        .form-group {
            min-width: 100%;
        }

        .table-actions {
            justify-content: flex-start;
        }

        .table th, .table td {
            padding: var(--spacing-sm);
            font-size: var(--text-xs);
        }
    }
</style>

<!-- Success/Error Messages -->
<?php if (!empty($success)): ?>
    <div class="alert alert-success">
        <i class="bi bi-check-circle"></i>
        <span><?= htmlspecialchars($success) ?></span>
    </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="alert alert-error">
        <i class="bi bi-exclamation-circle"></i>
        <span><?= htmlspecialchars($error) ?></span>
    </div>
<?php endif; ?>

<!-- Page Header -->
<div class="page-header">
    <div class="page-title-group">
        <h1><i class="bi bi-people"></i> Students</h1>
        <p>Manage and track all students in the system</p>
    </div>
    <div class="page-actions">
        <a href="/system/admin/add-student.php" class="btn btn-primary">
            <i class="bi bi-plus-lg"></i> Add Student
        </a>
        <button class="btn btn-secondary" onclick="window.print()">
            <i class="bi bi-printer"></i> Print
        </button>
    </div>
</div>

<!-- Statistics -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-value"><?= number_format($stats['total'] ?? 0) ?></div>
        <div class="stat-label">Total Students</div>
    </div>
    <div class="stat-card">
        <div class="stat-value" style="color: var(--success);"><?= number_format($stats['active'] ?? 0) ?></div>
        <div class="stat-label">Active</div>
    </div>
    <div class="stat-card">
        <div class="stat-value" style="color: var(--danger);"><?= number_format($stats['inactive'] ?? 0) ?></div>
        <div class="stat-label">Inactive</div>
    </div>
</div>

<!-- Filters -->
<form method="GET" class="filters-container">
    <div class="form-group" style="flex: 2;">
        <label class="form-label">Search Students</label>
        <input type="text" name="search" class="form-control" placeholder="Search by name, email, or roll number..." value="<?= htmlspecialchars($search) ?>">
    </div>
    <div class="form-group">
        <label class="form-label">Filter by Trade</label>
        <select name="trade" class="form-control">
            <option value="">All Trades</option>
            <?php foreach ($trades as $trade): ?>
                <option value="<?= $trade['id'] ?>" <?= $trade_filter == $trade['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($trade['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group" style="justify-content: flex-end; margin-top: auto;">
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-search"></i> Search
        </button>
    </div>
</form>

<!-- Students Table -->
<div class="table-container">
    <?php if (!empty($students)): ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Roll Number</th>
                    <th>Trade</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($students as $student): ?>
                    <tr>
                        <td>
                            <div class="student-info">
                                <div class="student-avatar"><?= strtoupper(substr($student['name'], 0, 1)) ?></div>
                                <div>
                                    <div style="font-weight: 500;"><?= htmlspecialchars($student['name']) ?></div>
                                    <div style="font-size: var(--text-xs); color: var(--text-tertiary);"><?= htmlspecialchars($student['id']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($student['student_code'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($student['trade_name'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($student['email'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($student['phone'] ?? 'N/A') ?></td>
                        <td>
                            <span class="badge badge-success">Active</span>
                        </td>
                        <td>
                            <div class="table-actions">
                                <a href="/system/admin/view-student.php?id=<?= $student['id'] ?>" class="btn btn-icon" title="View">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <a href="/system/admin/edit-student.php?id=<?= $student['id'] ?>" class="btn btn-icon" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this student?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="student_id" value="<?= $student['id'] ?>">
                                    <button type="submit" class="btn btn-icon" title="Delete" style="color: var(--danger);">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Pagination -->
        <?php if ($pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=1<?= $search ? '&search=' . urlencode($search) : '' ?><?= $trade_filter ? '&trade=' . $trade_filter : '' ?>" class="pagination-btn">
                        <i class="bi bi-chevron-double-left"></i> First
                    </a>
                    <a href="?page=<?= $page - 1 ?><?= $search ? '&search=' . urlencode($search) : '' ?><?= $trade_filter ? '&trade=' . $trade_filter : '' ?>" class="pagination-btn">
                        <i class="bi bi-chevron-left"></i> Previous
                    </a>
                <?php endif; ?>

                <?php for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++): ?>
                    <a href="?page=<?= $i ?><?= $search ? '&search=' . urlencode($search) : '' ?><?= $trade_filter ? '&trade=' . $trade_filter : '' ?>" class="pagination-btn <?= $i === $page ? 'active' : '' ?>">
                        <?= $i ?>
                    </a>
                <?php endfor; ?>

                <?php if ($page < $pages): ?>
                    <a href="?page=<?= $page + 1 ?><?= $search ? '&search=' . urlencode($search) : '' ?><?= $trade_filter ? '&trade=' . $trade_filter : '' ?>" class="pagination-btn">
                        Next <i class="bi bi-chevron-right"></i>
                    </a>
                    <a href="?page=<?= $pages ?><?= $search ? '&search=' . urlencode($search) : '' ?><?= $trade_filter ? '&trade=' . $trade_filter : '' ?>" class="pagination-btn">
                        Last <i class="bi bi-chevron-double-right"></i>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="no-data">
            <i class="bi bi-inbox" style="font-size: 48px; opacity: 0.3;"></i>
            <p style="margin-top: var(--spacing-md);">No students found</p>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/modern-layout-end.php'; ?>
