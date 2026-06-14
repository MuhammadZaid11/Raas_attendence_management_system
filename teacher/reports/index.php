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

// Report type and filters
$report_type = $_GET['type'] ?? 'student';
$trade_filter = isset($_GET['trade']) ? (int)$_GET['trade'] : (count($trades) > 0 ? $trades[0]['id'] : null);
$from_date = isset($_GET['from_date']) ? clean_input($_GET['from_date']) : date('Y-m-d', strtotime('-30 days'));
$to_date = isset($_GET['to_date']) ? clean_input($_GET['to_date']) : date('Y-m-d');

// Validate trade access
if ($trade_filter && !in_array($trade_filter, $trade_ids)) {
    $trade_filter = count($trade_ids) > 0 ? $trade_ids[0] : null;
}

$report_data = [];

// Generate report based on type
if ($trade_filter) {
    if ($report_type === 'student') {
        // Student Attendance Report
        $stmt = $pdo->prepare("
            SELECT 
                s.id,
                s.student_code,
                s.name,
                s.email,
                COUNT(CASE WHEN a.status = 'present' THEN 1 END) as present,
                COUNT(CASE WHEN a.status = 'absent' THEN 1 END) as absent,
                COUNT(CASE WHEN a.status = 'leave' THEN 1 END) as `leave`,
                COUNT(a.id) as total,
                ROUND(COUNT(CASE WHEN a.status = 'present' THEN 1 END) * 100.0 / NULLIF(COUNT(a.id), 0), 2) as percentage
            FROM students s
            LEFT JOIN attendance a ON s.id = a.student_id AND a.attendance_date BETWEEN ? AND ?
            WHERE s.trade_id = ? AND s.status = 1
            GROUP BY s.id, s.student_code, s.name, s.email
            ORDER BY percentage DESC, s.name ASC
        ");
        $stmt->execute([$from_date, $to_date, $trade_filter]);
        $report_data = $stmt->fetchAll();

    } elseif ($report_type === 'trade') {
        // Trade Summary Report
        $stmt = $pdo->prepare("
            SELECT 
                t.id,
                t.trade_name,
                COUNT(DISTINCT s.id) as total_students,
                COUNT(CASE WHEN a.status = 'present' THEN 1 END) as present,
                COUNT(CASE WHEN a.status = 'absent' THEN 1 END) as absent,
                COUNT(CASE WHEN a.status = 'leave' THEN 1 END) as `leave`,
                COUNT(a.id) as total_records,
                ROUND(COUNT(CASE WHEN a.status = 'present' THEN 1 END) * 100.0 / NULLIF(COUNT(a.id), 0), 2) as percentage
            FROM trades t
            LEFT JOIN students s ON t.id = s.trade_id AND s.status = 1
            LEFT JOIN attendance a ON s.id = a.student_id AND a.attendance_date BETWEEN ? AND ?
            WHERE t.id = ?
            GROUP BY t.id, t.trade_name
        ");
        $stmt->execute([$from_date, $to_date, $trade_filter]);
        $report_data = $stmt->fetchAll();

    } elseif ($report_type === 'low') {
        // Low Attendance Report (below 75%)
        $stmt = $pdo->prepare("
            SELECT 
                s.id,
                s.student_code,
                s.name,
                s.email,
                COUNT(CASE WHEN a.status = 'present' THEN 1 END) as present,
                COUNT(CASE WHEN a.status = 'absent' THEN 1 END) as absent,
                COUNT(CASE WHEN a.status = 'leave' THEN 1 END) as `leave`,
                COUNT(a.id) as total,
                ROUND(COUNT(CASE WHEN a.status = 'present' THEN 1 END) * 100.0 / NULLIF(COUNT(a.id), 0), 2) as percentage
            FROM students s
            LEFT JOIN attendance a ON s.id = a.student_id AND a.attendance_date BETWEEN ? AND ?
            WHERE s.trade_id = ? AND s.status = 1
            GROUP BY s.id, s.student_code, s.name, s.email
            HAVING percentage < 75 OR percentage IS NULL
            ORDER BY percentage ASC, s.name ASC
        ");
        $stmt->execute([$from_date, $to_date, $trade_filter]);
        $report_data = $stmt->fetchAll();
    }
}

$pageTitle = 'Reports';
require_once $base_path . '/includes/modern-layout-start.php';
?>

<div class="page-header">
    <h1 class="page-title"><i class="bi bi-file-earmark-text"></i> Reports</h1>
    <p class="page-subtitle">Generate and view attendance reports</p>
</div>

            <?php display_flash_message(); ?>

            <!-- Report Type Selector -->
            <div class="chart-container mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0">Report Type</h5>
                </div>
                <div class="card-body">
                    <div class="btn-group w-100" role="group">
                        <input type="radio" class="btn-check" name="report-type" id="student-report" 
                               value="student" <?= $report_type === 'student' ? 'checked' : '' ?>
                               onchange="location.href='?type=student&trade=<?= $trade_filter ?>&from_date=<?= $from_date ?>&to_date=<?= $to_date ?>'">
                        <label class="btn btn-outline-primary" for="student-report">
                            <i class="fas fa-user"></i> Student Report
                        </label>

                        <input type="radio" class="btn-check" name="report-type" id="trade-report" 
                               value="trade" <?= $report_type === 'trade' ? 'checked' : '' ?>
                               onchange="location.href='?type=trade&trade=<?= $trade_filter ?>&from_date=<?= $from_date ?>&to_date=<?= $to_date ?>'">
                        <label class="btn btn-outline-primary" for="trade-report">
                            <i class="fas fa-briefcase"></i> Trade Report
                        </label>

                        <input type="radio" class="btn-check" name="report-type" id="low-report" 
                               value="low" <?= $report_type === 'low' ? 'checked' : '' ?>
                               onchange="location.href='?type=low&trade=<?= $trade_filter ?>&from_date=<?= $from_date ?>&to_date=<?= $to_date ?>'">
                        <label class="btn btn-outline-primary" for="low-report">
                            <i class="fas fa-exclamation-triangle"></i> Low Attendance
                        </label>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="chart-container mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <input type="hidden" name="type" value="<?= $report_type ?>">

                        <div class="col-md-3">
                            <label class="form-label">Trade</label>
                            <select name="trade" class="form-select" onchange="this.form.submit()">
                                <?php foreach ($trades as $trade): ?>
                                    <option value="<?= $trade['id'] ?>" <?= $trade_filter === $trade['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($trade['trade_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">From Date</label>
                            <input type="date" name="from_date" class="form-control" value="<?= $from_date ?>">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">To Date</label>
                            <input type="date" name="to_date" class="form-control" value="<?= $to_date ?>">
                        </div>

                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search"></i> Generate
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Report Table -->
            <div class="chart-container">
                <div class="card-header bg-light">
                    <h5 class="mb-0">
                        <?php
                        if ($report_type === 'student') {
                            echo '<i class="fas fa-user-circle"></i> Student Attendance Report';
                        } elseif ($report_type === 'trade') {
                            echo '<i class="fas fa-building"></i> Trade Summary Report';
                        } else {
                            echo '<i class="fas fa-exclamation-circle"></i> Low Attendance Report (Below 75%)';
                        }
                        ?>
                    </h5>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <?php if ($report_type === 'student'): ?>
                                    <th>Student Code</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th class="text-center">Present</th>
                                    <th class="text-center">Absent</th>
                                    <th class="text-center">Leave</th>
                                    <th class="text-center">Total</th>
                                    <th class="text-center">Percentage</th>
                                <?php elseif ($report_type === 'trade'): ?>
                                    <th>Trade Name</th>
                                    <th class="text-center">Total Students</th>
                                    <th class="text-center">Present</th>
                                    <th class="text-center">Absent</th>
                                    <th class="text-center">Leave</th>
                                    <th class="text-center">Total Records</th>
                                    <th class="text-center">Percentage</th>
                                <?php else: ?>
                                    <th>Student Code</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th class="text-center">Present</th>
                                    <th class="text-center">Absent</th>
                                    <th class="text-center">Leave</th>
                                    <th class="text-center">Total</th>
                                    <th class="text-center">Percentage</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($report_data)): ?>
                                <?php foreach ($report_data as $row): ?>
                                    <tr>
                                        <?php if ($report_type === 'student'): ?>
                                            <td><?= htmlspecialchars($row['student_code']) ?></td>
                                            <td><?= htmlspecialchars($row['name']) ?></td>
                                            <td><?= htmlspecialchars($row['email'] ?? 'N/A') ?></td>
                                            <td class="text-center"><span class="badge bg-success"><?= $row['present'] ?></span></td>
                                            <td class="text-center"><span class="badge bg-danger"><?= $row['absent'] ?></span></td>
                                            <td class="text-center"><span class="badge bg-warning"><?= $row['leave'] ?></span></td>
                                            <td class="text-center"><strong><?= $row['total'] ?></strong></td>
                                            <td class="text-center">
                                                <strong><?= $row['percentage'] ?? '0' ?>%</strong>
                                                <?php if ($row['percentage'] !== null && $row['percentage'] < 75): ?>
                                                    <br><span class="badge bg-danger">Low</span>
                                                <?php endif; ?>
                                            </td>
                                        <?php elseif ($report_type === 'trade'): ?>
                                            <td><?= htmlspecialchars($row['trade_name']) ?></td>
                                            <td class="text-center"><?= $row['total_students'] ?></td>
                                            <td class="text-center"><span class="badge bg-success"><?= $row['present'] ?></span></td>
                                            <td class="text-center"><span class="badge bg-danger"><?= $row['absent'] ?></span></td>
                                            <td class="text-center"><span class="badge bg-warning"><?= $row['leave'] ?></span></td>
                                            <td class="text-center"><strong><?= $row['total_records'] ?></strong></td>
                                            <td class="text-center"><strong><?= $row['percentage'] ?? '0' ?>%</strong></td>
                                        <?php else: ?>
                                            <td><?= htmlspecialchars($row['student_code']) ?></td>
                                            <td><?= htmlspecialchars($row['name']) ?></td>
                                            <td><?= htmlspecialchars($row['email'] ?? 'N/A') ?></td>
                                            <td class="text-center"><span class="badge bg-success"><?= $row['present'] ?></span></td>
                                            <td class="text-center"><span class="badge bg-danger"><?= $row['absent'] ?></span></td>
                                            <td class="text-center"><span class="badge bg-warning"><?= $row['leave'] ?></span></td>
                                            <td class="text-center"><strong><?= $row['total'] ?></strong></td>
                                            <td class="text-center">
                                                <strong class="text-danger"><?= $row['percentage'] ?? '0' ?>%</strong>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-muted">
                                        No data available for the selected filters
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Export Button -->
            <div class="mt-4">
                <a href="#" class="btn btn-secondary" onclick="exportToCSV()">
                    <i class="fas fa-download"></i> Export to CSV
                </a>
                <a href="#" class="btn btn-secondary" onclick="window.print()">
                    <i class="fas fa-print"></i> Print
                </a>
            </div>

<script>
function exportToCSV() {
    const table = document.querySelector('table');
    if (!table) {
        alert('No data to export');
        return;
    }

    let csv = [];
    let rows = table.querySelectorAll('tr');
    
    rows.forEach(row => {
        let cols = row.querySelectorAll('td, th');
        let csvRow = [];
        cols.forEach(col => {
            csvRow.push('"' + col.innerText.replace(/"/g, '""') + '"');
        });
        csv.push(csvRow.join(','));
    });

    const csvContent = csv.join('\n');
    const link = document.createElement('a');
    link.setAttribute('href', 'data:text/csv;charset=utf-8,' + encodeURIComponent(csvContent));
    link.setAttribute('download', 'report_<?= date('Y-m-d') ?>.csv');
    link.click();
}
</script>

<?php require_once $base_path . '/includes/modern-layout-end.php'; ?>
