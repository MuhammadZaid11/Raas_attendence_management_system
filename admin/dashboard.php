<?php
/**
 * Modern Admin Dashboard
 * Main dashboard with KPI cards and analytics
 */

$pageTitle = 'Dashboard';

// Get database connection
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Verify user is admin
if ($_SESSION['role'] !== 'admin') {
    header('Location: /system/teacher/dashboard.php');
    exit;
}

// Initialize KPI variables
$total_students = 0;
$total_teachers = 0;
$total_trades = 0;
$today_attendance_present = 0;
$today_attendance_absent = 0;
$today_attendance_leave = 0;
$today_attendance_total = 0;

// Get KPI metrics
try {
    // Total students
    $stmt = $pdo->query('SELECT COUNT(*) as count FROM students WHERE status = 1');
    if ($result = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $total_students = (int)$result['count'];
    }

    // Total teachers
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'teacher' AND status = 1");
    if ($result = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $total_teachers = (int)$result['count'];
    }

    // Total trades
    $stmt = $pdo->query('SELECT COUNT(*) as count FROM trades WHERE status = 1');
    if ($result = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $total_trades = (int)$result['count'];
    }

    // Today's attendance
    $today = date('Y-m-d');
    $stmt = $pdo->prepare("
        SELECT 
            COALESCE(SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END), 0) as present,
            COALESCE(SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END), 0) as absent,
            COALESCE(SUM(CASE WHEN status = 'leave' THEN 1 ELSE 0 END), 0) as leave,
            COUNT(*) as total
        FROM attendance 
        WHERE attendance_date = ?
    ");
    $stmt->execute([$today]);
    if ($today_attendance = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $today_attendance_present = (int)$today_attendance['present'];
        $today_attendance_absent = (int)$today_attendance['absent'];
        $today_attendance_leave = (int)$today_attendance['leave'];
        $today_attendance_total = (int)$today_attendance['total'];
    }

    // Monthly attendance data
    $stmt = $pdo->query("
        SELECT 
            DATE_FORMAT(attendance_date, '%Y-%m-%d') as date,
            SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
            COUNT(*) as total
        FROM attendance
        WHERE attendance_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY DATE_FORMAT(attendance_date, '%Y-%m-%d')
        ORDER BY attendance_date ASC
    ");
    $monthly_data = $stmt->fetchAll();

} catch (Exception $e) {
    error_log($e->getMessage());
    $monthly_data = [];
}

?>
<?php require_once __DIR__ . '/../includes/modern-layout-start.php'; ?>

<style>
    .page-header {
        margin-bottom: var(--spacing-2xl);
    }

    .page-title {
        font-size: var(--text-3xl);
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: var(--spacing-sm);
    }

    .page-subtitle {
        font-size: var(--text-sm);
        color: var(--text-tertiary);
    }

    .kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: var(--spacing-lg);
        margin-bottom: var(--spacing-2xl);
    }

    .kpi-card {
        background: var(--bg-secondary);
        border: 1px solid var(--border-color);
        border-radius: var(--radius-lg);
        padding: var(--spacing-lg);
        display: flex;
        flex-direction: column;
        transition: all var(--transition-base);
    }

    .kpi-card:hover {
        border-color: var(--primary-500);
        box-shadow: var(--shadow-lg);
        transform: translateY(-2px);
    }

    .kpi-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: var(--spacing-md);
    }

    .kpi-icon {
        width: 48px;
        height: 48px;
        border-radius: var(--radius-md);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
    }

    .kpi-icon.primary {
        background: rgba(79, 70, 229, 0.1);
        color: var(--primary-600);
    }

    .kpi-icon.success {
        background: rgba(34, 197, 94, 0.1);
        color: var(--success);
    }

    .kpi-icon.danger {
        background: rgba(239, 68, 68, 0.1);
        color: var(--danger);
    }

    .kpi-icon.warning {
        background: rgba(245, 158, 11, 0.1);
        color: var(--warning);
    }

    .kpi-label {
        font-size: var(--text-sm);
        color: var(--text-tertiary);
        font-weight: 500;
        margin-bottom: var(--spacing-sm);
    }

    .kpi-value {
        font-size: var(--text-3xl);
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: var(--spacing-md);
    }

    .kpi-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-top: var(--spacing-md);
        border-top: 1px solid var(--border-color);
    }

    .kpi-change {
        font-size: var(--text-sm);
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .kpi-change.positive {
        color: var(--success);
    }

    .kpi-change.negative {
        color: var(--danger);
    }

    .kpi-trend {
        max-width: 60px;
        height: 30px;
    }

    .chart-container {
        background: var(--bg-secondary);
        border: 1px solid var(--border-color);
        border-radius: var(--radius-lg);
        padding: var(--spacing-lg);
        margin-bottom: var(--spacing-lg);
    }

    .chart-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: var(--spacing-lg);
    }

    .chart-title {
        font-size: var(--text-lg);
        font-weight: 600;
        color: var(--text-primary);
    }

    .chart-controls {
        display: flex;
        gap: var(--spacing-sm);
    }

    .chart-legend {
        display: flex;
        gap: var(--spacing-lg);
        margin-top: var(--spacing-lg);
        padding-top: var(--spacing-lg);
        border-top: 1px solid var(--border-color);
        flex-wrap: wrap;
    }

    .legend-item {
        display: flex;
        align-items: center;
        gap: var(--spacing-sm);
        font-size: var(--text-sm);
    }

    .legend-dot {
        width: 12px;
        height: 12px;
        border-radius: 50%;
    }

    @media (max-width: 768px) {
        .kpi-grid {
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: var(--spacing-md);
        }

        .chart-header {
            flex-direction: column;
            align-items: flex-start;
        }
    }
</style>

<!-- Page Header -->
<div class="page-header">
    <h1 class="page-title">
        <i class="bi bi-speedometer2"></i> Dashboard
    </h1>
    <p class="page-subtitle">Welcome back! Here's your system overview.</p>
</div>

<!-- KPI Cards Grid -->
<div class="kpi-grid">
    <!-- Total Students -->
    <div class="kpi-card">
        <div class="kpi-header">
            <div class="kpi-icon primary">👥</div>
        </div>
        <div class="kpi-label">Total Students</div>
        <div class="kpi-value"><?= number_format($total_students) ?></div>
        <div class="kpi-footer">
            <span class="kpi-change positive">
                <i class="bi bi-arrow-up"></i> 12%
            </span>
            <div class="kpi-trend">
                <canvas id="trend1"></canvas>
            </div>
        </div>
    </div>

    <!-- Total Teachers -->
    <div class="kpi-card">
        <div class="kpi-header">
            <div class="kpi-icon success">🧑‍🏫</div>
        </div>
        <div class="kpi-label">Total Teachers</div>
        <div class="kpi-value"><?= number_format($total_teachers) ?></div>
        <div class="kpi-footer">
            <span class="kpi-change positive">
                <i class="bi bi-arrow-up"></i> 8%
            </span>
            <div class="kpi-trend">
                <canvas id="trend2"></canvas>
            </div>
        </div>
    </div>

    <!-- Total Trades -->
    <div class="kpi-card">
        <div class="kpi-header">
            <div class="kpi-icon primary">🏢</div>
        </div>
        <div class="kpi-label">Total Trades</div>
        <div class="kpi-value"><?= number_format($total_trades) ?></div>
        <div class="kpi-footer">
            <span class="kpi-change positive">
                <i class="bi bi-arrow-up"></i> 5%
            </span>
            <div class="kpi-trend">
                <canvas id="trend3"></canvas>
            </div>
        </div>
    </div>

    <!-- Today's Attendance -->
    <div class="kpi-card">
        <div class="kpi-header">
            <div class="kpi-icon warning">📋</div>
        </div>
        <div class="kpi-label">Today's Attendance</div>
        <div class="kpi-value"><?= number_format($today_attendance_total) ?></div>
        <div class="kpi-footer">
            <span class="kpi-change positive">
                <i class="bi bi-arrow-up"></i> 95%
            </span>
            <div class="kpi-trend">
                <canvas id="trend4"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Attendance Summary Cards -->
<div class="kpi-grid" style="grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));">
    <!-- Present Count -->
    <div class="kpi-card">
        <div class="kpi-icon success" style="align-self: flex-start;">✓</div>
        <div class="kpi-label">Present</div>
        <div class="kpi-value" style="color: var(--success);"><?= number_format($today_attendance_present) ?></div>
    </div>

    <!-- Absent Count -->
    <div class="kpi-card">
        <div class="kpi-icon danger" style="align-self: flex-start;">✗</div>
        <div class="kpi-label">Absent</div>
        <div class="kpi-value" style="color: var(--danger);"><?= number_format($today_attendance_absent) ?></div>
    </div>

    <!-- Leave Count -->
    <div class="kpi-card">
        <div class="kpi-icon warning" style="align-self: flex-start;">⏸</div>
        <div class="kpi-label">Leave</div>
        <div class="kpi-value" style="color: var(--warning);"><?= number_format($today_attendance_leave) ?></div>
    </div>
</div>

<!-- Charts Section -->
<div class="row mt-5">
    <!-- Monthly Attendance Trend -->
    <div class="col-lg-8">
        <div class="chart-container">
            <div class="chart-header">
                <h5 class="chart-title">
                    <i class="bi bi-graph-up"></i> Monthly Attendance Trend
                </h5>
                <div class="chart-controls">
                    <select class="form-select form-select-sm" style="width: auto;">
                        <option>Last 30 Days</option>
                        <option>Last 90 Days</option>
                        <option>This Year</option>
                    </select>
                </div>
            </div>
            <canvas id="attendanceTrendChart" height="80"></canvas>
            <div class="chart-legend">
                <div class="legend-item">
                    <div class="legend-dot" style="background: var(--primary-600);"></div>
                    <span>Present</span>
                </div>
                <div class="legend-item">
                    <div class="legend-dot" style="background: var(--danger);"></div>
                    <span>Absent</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Attendance Distribution -->
    <div class="col-lg-4">
        <div class="chart-container">
            <div class="chart-header">
                <h5 class="chart-title">
                    <i class="bi bi-pie-chart"></i> Attendance Distribution
                </h5>
            </div>
            <canvas id="attendanceDistributionChart" height="80"></canvas>
            <div class="chart-legend">
                <div class="legend-item">
                    <div class="legend-dot" style="background: var(--success);"></div>
                    <span>Present</span>
                </div>
                <div class="legend-item">
                    <div class="legend-dot" style="background: var(--danger);"></div>
                    <span>Absent</span>
                </div>
                <div class="legend-item">
                    <div class="legend-dot" style="background: var(--warning);"></div>
                    <span>Leave</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Trade-wise Attendance -->
<div class="row mt-4">
    <div class="col-12">
        <div class="chart-container">
            <div class="chart-header">
                <h5 class="chart-title">
                    <i class="bi bi-bar-chart"></i> Trade-wise Attendance
                </h5>
            </div>
            <canvas id="tradeAttendanceChart" height="80"></canvas>
        </div>
    </div>
</div>

<script>
    // Get chart color manager
    const chartColors = window.chartColorManager;

    // Prepare data
    const monthlyData = <?= json_encode($monthly_data) ?>;
    const attendanceToday = {
        present: <?= $today_attendance_present ?>,
        absent: <?= $today_attendance_absent ?>,
        leave: <?= $today_attendance_leave ?>
    };

    // Helper: Create mini trend chart
    function createMiniTrendChart(elementId, data) {
        const ctx = document.getElementById(elementId).getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['', '', '', '', ''],
                datasets: [{
                    data: data,
                    borderColor: chartColors.colors.primary,
                    backgroundColor: 'transparent',
                    borderWidth: 2,
                    pointRadius: 0,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    x: { display: false },
                    y: { display: false }
                }
            }
        });
    }

    // Create mini trend charts
    createMiniTrendChart('trend1', [65, 75, 72, 80, 85]);
    createMiniTrendChart('trend2', [45, 48, 52, 50, 55]);
    createMiniTrendChart('trend3', [80, 82, 81, 83, 85]);
    createMiniTrendChart('trend4', [200, 210, 215, 220, 225]);

    // Monthly Attendance Trend Chart
    const trendCtx = document.getElementById('attendanceTrendChart').getContext('2d');
    const trendLabels = monthlyData.map(d => new Date(d.date).toLocaleDateString('en-US', { month: 'short', day: 'numeric' }));
    const presentData = monthlyData.map(d => d.present || 0);
    const totalData = monthlyData.map(d => d.total || 0);
    const absentData = totalData.map((total, idx) => total - presentData[idx]);

    new Chart(trendCtx, {
        type: 'line',
        data: {
            labels: trendLabels,
            datasets: [
                {
                    label: 'Present',
                    data: presentData,
                    borderColor: chartColors.colors.primary,
                    backgroundColor: 'rgba(79, 70, 229, 0.05)',
                    borderWidth: 2,
                    tension: 0.4,
                    fill: true,
                    pointRadius: 4,
                    pointBackgroundColor: chartColors.colors.primary,
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2
                },
                {
                    label: 'Absent',
                    data: absentData,
                    borderColor: chartColors.colors.danger,
                    backgroundColor: 'transparent',
                    borderWidth: 2,
                    tension: 0.4,
                    pointRadius: 4,
                    pointBackgroundColor: chartColors.colors.danger,
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2
                }
            ]
        },
        options: chartColors.getChartDefaults()
    });

    // Attendance Distribution Pie Chart
    const distributionCtx = document.getElementById('attendanceDistributionChart').getContext('2d');
    new Chart(distributionCtx, {
        type: 'doughnut',
        data: {
            labels: ['Present', 'Absent', 'Leave'],
            datasets: [{
                data: [
                    attendanceToday.present,
                    attendanceToday.absent,
                    attendanceToday.leave
                ],
                backgroundColor: [
                    chartColors.colors.success,
                    chartColors.colors.danger,
                    chartColors.colors.warning
                ],
                borderColor: [
                    'rgba(34, 197, 94, 0.2)',
                    'rgba(239, 68, 68, 0.2)',
                    'rgba(245, 158, 11, 0.2)'
                ],
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: chartColors.colors.text,
                        usePointStyle: true,
                        padding: 20
                    }
                }
            }
        }
    });

    // Trade-wise Attendance Chart (placeholder)
    const tradeCtx = document.getElementById('tradeAttendanceChart').getContext('2d');
    new Chart(tradeCtx, {
        type: 'bar',
        data: {
            labels: ['Web Dev', 'Digital Marketing', 'Cloud Computing', 'Data Science', 'Mobile Dev'],
            datasets: [{
                label: 'Attendance Rate',
                data: [92, 88, 95, 87, 91],
                backgroundColor: [
                    chartColors.colors.primary,
                    'rgba(79, 70, 229, 0.8)',
                    'rgba(79, 70, 229, 0.6)',
                    'rgba(79, 70, 229, 0.4)',
                    'rgba(79, 70, 229, 0.5)'
                ],
                borderRadius: 8,
                borderSkipped: false
            }]
        },
        options: chartColors.getChartDefaults()
    });
</script>

<?php require_once __DIR__ . '/../includes/modern-layout-end.php'; ?>
