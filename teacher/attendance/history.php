<?php
$base_path = dirname(dirname(__DIR__));
require_once $base_path . '/includes/auth_check.php';
require_once $base_path . '/config/database.php';
require_once $base_path . '/includes/functions.php';

require_role('teacher');

$teacher_id = $_SESSION['user_id'];

// Get assigned trades
$trades_stmt = $pdo->prepare("
    SELECT t.id, t.trade_name 
    FROM trades t
    JOIN teacher_trades tt ON t.id = tt.trade_id
    WHERE tt.teacher_id = ? AND t.status = 1
    ORDER BY t.trade_name
");
$trades_stmt->execute([$teacher_id]);
$trades = $trades_stmt->fetchAll();
$trade_ids = array_column($trades, 'id');

// Filters
$trade_filter = isset($_GET['trade']) ? (int)$_GET['trade'] : null;
$student_filter = isset($_GET['student']) ? clean_input($_GET['student']) : '';
$from_date = isset($_GET['from_date']) ? clean_input($_GET['from_date']) : date('Y-m-d', strtotime('-30 days'));
$to_date = isset($_GET['to_date']) ? clean_input($_GET['to_date']) : date('Y-m-d');

// Pagination
$per_page = 20;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $per_page;

// Build query
$where_clauses = ["a.attendance_date BETWEEN ? AND ?"];
$params = [$from_date, $to_date];

if ($trade_filter && in_array($trade_filter, $trade_ids)) {
    $where_clauses[] = "a.trade_id = ?";
    $params[] = $trade_filter;
} elseif (!empty($trade_ids)) {
    $placeholders = implode(',', array_fill(0, count($trade_ids), '?'));
    $where_clauses[] = "a.trade_id IN ($placeholders)";
    $params = array_merge($params, $trade_ids);
} else {
    $where_clauses[] = "1 = 0";
}

if ($student_filter) {
    $where_clauses[] = "(s.student_code LIKE ? OR s.name LIKE ?)";
    $search_param = "%$student_filter%";
    $params = array_merge($params, [$search_param, $search_param]);
}

$where = implode(" AND ", $where_clauses);

// Get total count
$count_stmt = $pdo->prepare("
    SELECT COUNT(*) FROM attendance a
    JOIN students s ON a.student_id = s.id
    WHERE $where
");
$count_stmt->execute($params);
$total = $count_stmt->fetchColumn();
$pages = ceil($total / $per_page);

// Get attendance records
$stmt = $pdo->prepare("
    SELECT a.*, s.student_code, s.name, t.trade_name
    FROM attendance a
    JOIN students s ON a.student_id = s.id
    JOIN trades t ON a.trade_id = t.id
    WHERE $where
    ORDER BY a.attendance_date DESC, s.name ASC
    LIMIT $per_page OFFSET $offset
");
$stmt->execute($params);
$records = $stmt->fetchAll();

// Get statistics
$stats_stmt = $pdo->prepare("
    SELECT 
        a.status,
        COUNT(*) as count
    FROM attendance a
    JOIN students s ON a.student_id = s.id
    WHERE $where AND a.status IN ('present', 'absent', 'leave')
    GROUP BY a.status
");
$stats_stmt->execute($params);
$stats_rows = $stats_stmt->fetchAll();
$stats = array_fill_keys(['present', 'absent', 'leave'], 0);
foreach ($stats_rows as $row) {
    $stats[$row['status']] = $row['count'];
}

$pageTitle = 'Attendance History';
require_once $base_path . '/includes/modern-layout-start.php';
?>

<div class="page-header">
    <h1 class="page-title"><i class="bi bi-clock-history"></i> Attendance History</h1>
    <p class="page-subtitle">View and analyze attendance records</p>
</div>

            <?php display_flash_message(); ?>

            <!-- Statistics Cards -->
            <div class="kpi-grid mb-4" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: var(--spacing-lg);">
                <div class="kpi-card">
                    <div class="kpi-header">
                        <div class="kpi-icon success"><i class="bi bi-check-circle"></i></div>
                    </div>
                    <div class="kpi-label">Total Present</div>
                    <div class="kpi-value" style="color: var(--success);"><?= $stats['present'] ?></div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-header">
                        <div class="kpi-icon danger"><i class="bi bi-x-circle"></i></div>
                    </div>
                    <div class="kpi-label">Total Absent</div>
                    <div class="kpi-value" style="color: var(--danger);"><?= $stats['absent'] ?></div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-header">
                        <div class="kpi-icon warning"><i class="bi bi-pause-circle"></i></div>
                    </div>
                    <div class="kpi-label">Total Leave</div>
                    <div class="kpi-value" style="color: var(--warning);"><?= $stats['leave'] ?></div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-header">
                        <div class="kpi-icon primary"><i class="bi bi-file-earmark-text"></i></div>
                    </div>
                    <div class="kpi-label">Total Records</div>
                    <div class="kpi-value" style="color: var(--primary-600);"><?= $total ?></div>
                </div>
            </div>

            <!-- Filters -->
            <div class="chart-container mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0">Filters</h5>
                </div>
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-2">
                            <label class="form-label">From Date</label>
                            <input type="date" name="from_date" class="form-control" value="<?= $from_date ?>">
                        </div>

                        <div class="col-md-2">
                            <label class="form-label">To Date</label>
                            <input type="date" name="to_date" class="form-control" value="<?= $to_date ?>">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Trade</label>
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
                            <label class="form-label">Student</label>
                            <input type="text" name="student" class="form-control" placeholder="Search by code or name"
                                   value="<?= htmlspecialchars($student_filter) ?>">
                        </div>

                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search"></i> Filter
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Records Table -->
            <div class="chart-container">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Student Code</th>
                                <th>Student Name</th>
                                <th>Trade</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($records)): ?>
                                <?php foreach ($records as $record): ?>
                                    <tr>
                                        <td><strong><?= date('M d, Y', strtotime($record['attendance_date'])) ?></strong></td>
                                        <td><?= htmlspecialchars($record['student_code']) ?></td>
                                        <td><?= htmlspecialchars($record['name']) ?></td>
                                        <td><?= htmlspecialchars($record['trade_name']) ?></td>
                                        <td>
                                            <?php if ($record['status'] === 'present'): ?>
                                                <span class="badge bg-success"><i class="fas fa-check"></i> Present</span>
                                            <?php elseif ($record['status'] === 'absent'): ?>
                                                <span class="badge bg-danger"><i class="fas fa-times"></i> Absent</span>
                                            <?php elseif ($record['status'] === 'leave'): ?>
                                                <span class="badge bg-warning"><i class="fas fa-plane"></i> Leave</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">
                                        No records found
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
                        <?php for ($i = 1; $i <= min($pages, 10); $i++): ?>
                            <li class="page-item <?= $page === $i ? 'active' : '' ?>">
                                <a class="page-link" href="?page=<?= $i ?>&from_date=<?= urlencode($from_date) ?>&to_date=<?= urlencode($to_date) ?>&trade=<?= $trade_filter ?? '' ?>&student=<?= urlencode($student_filter) ?>">
                                    <?= $i ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
            <?php endif; ?>

<?php require_once $base_path . '/includes/modern-layout-end.php'; ?>
