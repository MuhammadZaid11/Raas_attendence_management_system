<?php
$base_path = dirname(dirname(__DIR__));
require_once $base_path . '/includes/teacher_auth_check.php';
require_once $base_path . '/config/database.php';
require_once $base_path . '/includes/functions.php';

$teacher_id = $_SESSION['user_id'];

// Get assigned trades
$trades_stmt = $pdo->prepare("
    SELECT t.id, t.trade_name 
    FROM trades t
    JOIN teacher_trades tt ON t.id = tt.trade_id
    WHERE tt.teacher_id = ?
    ORDER BY t.trade_name
");
$trades_stmt->execute([$teacher_id]);
$trades = $trades_stmt->fetchAll();
$trade_ids = array_column($trades, 'id');

// Pagination
$per_page = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $per_page;

// Search filter
$search = isset($_GET['search']) ? clean_input($_GET['search']) : '';
$trade_filter = isset($_GET['trade']) ? (int)$_GET['trade'] : null;

// Build query
$where_clauses = [];
$params = [];

if (!empty($trade_ids)) {
    $placeholders = implode(',', array_fill(0, count($trade_ids), '?'));
    $where_clauses[] = "s.trade_id IN ($placeholders)";
    $params = array_merge($params, $trade_ids);
} else {
    // If teacher has no assigned trades, they shouldn't see any students
    $where_clauses[] = "1 = 0";
}

if ($search) {
    $where_clauses[] = "(s.student_code LIKE ? OR s.name LIKE ? OR s.email LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
}

if ($trade_filter && in_array($trade_filter, $trade_ids)) {
    $where_clauses[] = "s.trade_id = ?";
    $params[] = $trade_filter;
}

$where = "WHERE " . implode(" AND ", $where_clauses);

// Get total count
$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM students s $where");
$count_stmt->execute($params);
$total = $count_stmt->fetchColumn();
$pages = ceil($total / $per_page);

// Get students
$limit_params = array_merge($params, [$offset, $per_page]);
$stmt = $pdo->prepare("
    SELECT s.*, t.trade_name 
    FROM students s
    JOIN trades t ON s.trade_id = t.id
    $where
    ORDER BY s.name
    LIMIT ? OFFSET ?
");
$stmt->execute($limit_params);
$students = $stmt->fetchAll();

$pageTitle = 'Assigned Students';
require_once $base_path . '/includes/modern-layout-start.php';
?>

<div class="page-header">
    <h1 class="page-title"><i class="bi bi-people"></i> Assigned Students</h1>
    <p class="page-subtitle">Total: <?= $total ?> students</p>
</div>

            <?php display_flash_message(); ?>

            <!-- Filters -->
            <div class="chart-container mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <input type="text" name="search" class="form-control" placeholder="Search by code, name, or email" 
                                   value="<?= htmlspecialchars($search) ?>">
                        </div>

                        <div class="col-md-3">
                            <select name="trade" class="form-select">
                                <option value="">All Trades</option>
                                <?php foreach ($trades as $trade): ?>
                                    <option value="<?= $trade['id'] ?>" <?= $trade_filter === $trade['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($trade['trade_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search"></i> Search
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Students Table -->
            <div class="chart-container">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Student Code</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Trade</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($students)): ?>
                                <?php foreach ($students as $student): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($student['student_code']) ?></strong></td>
                                        <td><?= htmlspecialchars($student['name']) ?></td>
                                        <td><?= htmlspecialchars($student['email'] ?? 'N/A') ?></td>
                                        <td><?= htmlspecialchars($student['phone'] ?? 'N/A') ?></td>
                                        <td><?= htmlspecialchars($student['trade_name']) ?></td>
                                        <td>
                                            <?php if ($student['status']): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">
                                        No students found
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination -->
            <?php if ($pages > 1): ?>
                <nav class="mt-4">
                    <ul class="pagination">
                        <?php for ($i = 1; $i <= $pages; $i++): ?>
                            <li class="page-item <?= $page === $i ? 'active' : '' ?>">
                                <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&trade=<?= $trade_filter ?? '' ?>">
                                    <?= $i ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
            <?php endif; ?>

<?php require_once $base_path . '/includes/modern-layout-end.php'; ?>
