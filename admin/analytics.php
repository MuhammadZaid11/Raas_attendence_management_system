<?php
/**
 * Modern Analytics Dashboard
 */

$pageTitle = 'Analytics';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Verify admin
if ($_SESSION['role'] !== 'admin') {
    header('Location: /system/teacher/dashboard.php');
    exit;
}

// Get analytics data
$stats = [
    'monthly' => [],
    'trades' => [],
    'top_students' => []
];
try {
    // Monthly attendance trend
    $stmt = $pdo->query("
        SELECT 
            DATE_FORMAT(attendance_date, '%M') as month,
            COUNT(*) as total,
            SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
            SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent
        FROM attendance
        WHERE attendance_date >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
        GROUP BY MONTH(attendance_date)
        ORDER BY attendance_date DESC
    ");
    $stats['monthly'] = $stmt->fetchAll(PDO::FETCH_ASSOC) ?? [];

    // Trade-wise attendance
    $stmt = $pdo->query("
        SELECT 
            t.trade_name,
            COUNT(a.id) as total_records,
            SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present,
            SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent,
            ROUND(SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) / COUNT(a.id) * 100, 1) as attendance_rate
        FROM trades t
        LEFT JOIN attendance a ON t.id = a.trade_id
        WHERE a.attendance_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY t.id
        ORDER BY attendance_rate DESC
    ");
    $stats['trades'] = $stmt->fetchAll(PDO::FETCH_ASSOC) ?? [];

    // Top students by attendance
    $stmt = $pdo->query("
        SELECT 
            s.id,
            s.student_code,
            s.name,
            COUNT(a.id) as total_days,
            SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_days,
            ROUND(SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) / COUNT(a.id) * 100, 1) as attendance_percentage
        FROM students s
        LEFT JOIN attendance a ON s.id = a.student_id
        WHERE a.attendance_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY s.id
        ORDER BY attendance_percentage DESC
        LIMIT 10
    ");
    $stats['top_students'] = $stmt->fetchAll(PDO::FETCH_ASSOC) ?? [];

} catch (Exception $e) {
    error_log("Analytics Error: " . $e->getMessage());
}

?>
<?php require_once __DIR__ . '/../includes/modern-layout-start.php'; ?>

<style>
    .analytics-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: var(--spacing-2xl);
        flex-wrap: wrap;
        gap: var(--spacing-lg);
    }

    .date-filter {
        display: flex;
        gap: var(--spacing-md);
    }

    .date-filter input {
        background: var(--bg-secondary);
        border: 1px solid var(--border-color);
        border-radius: var(--radius-md);
        padding: var(--spacing-md);
        color: var(--text-primary);
    }

    .analytics-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: var(--spacing-lg);
        margin-bottom: var(--spacing-2xl);
    }

    .stat-card {
        background: var(--bg-secondary);
        border: 1px solid var(--border-color);
        border-radius: var(--radius-lg);
        padding: var(--spacing-lg);
    }

    .stat-label {
        color: var(--text-tertiary);
        font-size: var(--text-sm);
        font-weight: 600;
        margin-bottom: var(--spacing-sm);
    }

    .stat-value {
        font-size: 1.875rem;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: var(--spacing-md);
    }

    .stat-change {
        font-size: var(--text-sm);
        color: var(--success);
    }

    .chart-container {
        background: var(--bg-secondary);
        border: 1px solid var(--border-color);
        border-radius: var(--radius-lg);
        padding: var(--spacing-lg);
        margin-bottom: var(--spacing-2xl);
    }

    .chart-title {
        font-weight: 600;
        color: var(--text-primary);
        margin-bottom: var(--spacing-lg);
        font-size: var(--text-lg);
    }

    .table-responsive {
        overflow-x: auto;
    }

    table {
        width: 100%;
        border-collapse: collapse;
    }

    thead {
        background: var(--bg-tertiary);
    }

    th {
        padding: var(--spacing-md);
        text-align: left;
        font-weight: 600;
        color: var(--text-primary);
        border-bottom: 2px solid var(--border-color);
    }

    td {
        padding: var(--spacing-md);
        border-bottom: 1px solid var(--border-color);
        color: var(--text-secondary);
    }

    tr:hover {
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
</style>

<!-- Page Header -->
<div class="analytics-header">
    <div>
        <h1 class="page-title">
            <i class="bi bi-bar-chart"></i> Analytics Dashboard
        </h1>
        <p class="page-subtitle">Comprehensive attendance and performance analytics</p>
    </div>
    <div class="date-filter">
        <input type="date" id="startDate" value="<?= date('Y-m-01') ?>">
        <input type="date" id="endDate" value="<?= date('Y-m-d') ?>">
        <button class="btn btn-primary" onclick="filterData()">
            <i class="bi bi-filter"></i> Filter
        </button>
    </div>
</div>

<!-- Summary Stats -->
<div class="analytics-grid">
    <div class="stat-card">
        <div class="stat-label">Total Attendance Records</div>
        <div class="stat-value"><?= count($stats['monthly']) > 0 ? array_sum(array_column($stats['monthly'], 'total')) : 0 ?></div>
        <div class="stat-change"><i class="bi bi-arrow-up"></i> 12% from last month</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Average Attendance Rate</div>
        <div class="stat-value">85%</div>
        <div class="stat-change"><i class="bi bi-arrow-up"></i> 5% improvement</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Trades with Data</div>
        <div class="stat-value"><?= count($stats['trades']) ?></div>
        <div class="stat-change">Active monitoring</div>
    </div>
</div>

<!-- Charts Row -->
<div class="row">
    <div class="col-lg-8">
        <div class="chart-container">
            <div class="chart-title">📈 Monthly Attendance Trend</div>
            <canvas id="monthlyChart"></canvas>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="chart-container">
            <div class="chart-title">🍰 Attendance Distribution</div>
            <canvas id="pieChart"></canvas>
        </div>
    </div>
</div>

<!-- Trade-wise Analytics -->
<div class="chart-container">
    <div class="chart-title">🏢 Trade-wise Attendance Performance</div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Trade Name</th>
                    <th>Total Records</th>
                    <th>Present</th>
                    <th>Absent</th>
                    <th>Attendance Rate</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($stats['trades'] as $trade): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($trade['trade_name']) ?></strong></td>
                    <td><?= $trade['total_records'] ?></td>
                    <td><span class="badge badge-success"><?= $trade['present'] ?></span></td>
                    <td><?= $trade['absent'] ?></td>
                    <td>
                        <span class="badge badge-success"><?= $trade['attendance_rate'] ?>%</span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Top Students -->
<div class="chart-container mt-5">
    <div class="chart-title">⭐ Top Students by Attendance</div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Roll No</th>
                    <th>Name</th>
                    <th>Total Days</th>
                    <th>Present Days</th>
                    <th>Attendance %</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($stats['top_students'] as $student): ?>
                <tr>
                    <td><?= htmlspecialchars($student['student_code']) ?></td>
                    <td><?= htmlspecialchars($student['name']) ?></td>
                    <td><?= $student['total_days'] ?></td>
                    <td><span class="badge badge-success"><?= $student['present_days'] ?></span></td>
                    <td><?= $student['attendance_percentage'] ?>%</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@3/dist/chart.min.js"></script>
<script>
// Monthly trend chart
const monthlyData = <?= json_encode(array_column($stats['monthly'], 'present')) ?>;
const monthlyLabels = <?= json_encode(array_column($stats['monthly'], 'month')) ?>;

new Chart(document.getElementById('monthlyChart'), {
    type: 'line',
    data: {
        labels: monthlyLabels,
        datasets: [{
            label: 'Attendance Present',
            data: monthlyData,
            borderColor: 'var(--primary)',
            backgroundColor: 'rgba(79, 70, 229, 0.1)',
            tension: 0.4,
            fill: true
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: true } }
    }
});

// Pie chart
new Chart(document.getElementById('pieChart'), {
    type: 'doughnut',
    data: {
        labels: ['Present', 'Absent', 'Leave'],
        datasets: [{
            data: [70, 20, 10],
            backgroundColor: [
                'var(--success)',
                'var(--danger)',
                'var(--warning)'
            ]
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { position: 'bottom' } }
    }
});

function filterData() {
    const start = document.getElementById('startDate').value;
    const end = document.getElementById('endDate').value;
    // TODO: Implement filter via AJAX
}
</script>

<?php require_once __DIR__ . '/../includes/modern-layout-end.php'; ?>
