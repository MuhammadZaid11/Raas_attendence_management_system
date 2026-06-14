<?php
$base_path = dirname(__DIR__);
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

// Initialize stats
$total_students = 0;
$today_present = 0;
$today_absent = 0;
$today_leave = 0;
$total_attendance_records = 0;

if (!empty($trade_ids)) {
    $placeholders = implode(',', array_fill(0, count($trade_ids), '?'));
    
    // Total students in assigned trades
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE trade_id IN ($placeholders)");
    $stmt->execute($trade_ids);
    $total_students = $stmt->fetchColumn();
    
    // Today's attendance
    $today = date('Y-m-d');
    
    $stmt_present = $pdo->prepare("
        SELECT COUNT(*) FROM attendance 
        WHERE trade_id IN ($placeholders) AND attendance_date = ? AND status = 'present'
    ");
    $params = $trade_ids;
    $params[] = $today;
    $stmt_present->execute($params);
    $today_present = $stmt_present->fetchColumn();
    
    $stmt_absent = $pdo->prepare("
        SELECT COUNT(*) FROM attendance 
        WHERE trade_id IN ($placeholders) AND attendance_date = ? AND status = 'absent'
    ");
    $stmt_absent->execute($params);
    $today_absent = $stmt_absent->fetchColumn();
    
    $stmt_leave = $pdo->prepare("
        SELECT COUNT(*) FROM attendance 
        WHERE trade_id IN ($placeholders) AND attendance_date = ? AND status = 'leave'
    ");
    $stmt_leave->execute($params);
    $today_leave = $stmt_leave->fetchColumn();
    
    // Total attendance records
    $stmt_total = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE trade_id IN ($placeholders)");
    $stmt_total->execute($trade_ids);
    $total_attendance_records = $stmt_total->fetchColumn();
}

// Calculate attendance percentage
$today_marked = $today_present + $today_absent + $today_leave;
$attendance_percentage = $today_marked > 0 ? round(($today_present / $today_marked) * 100, 2) : 0;

// Get monthly attendance trend data (last 30 days)
$monthly_data = [];
if (!empty($trade_ids)) {
    $placeholders = implode(',', array_fill(0, count($trade_ids), '?'));
    $stmt_monthly = $pdo->prepare("
        SELECT 
            attendance_date,
            COUNT(*) as total,
            SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
            SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent,
            SUM(CASE WHEN status = 'leave' THEN 1 ELSE 0 END) as on_leave
        FROM attendance
        WHERE trade_id IN ($placeholders) 
        AND attendance_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        GROUP BY attendance_date
        ORDER BY attendance_date
    ");
    $stmt_monthly->execute($trade_ids);
    $monthly_data = $stmt_monthly->fetchAll(PDO::FETCH_ASSOC);
}

require_once $base_path . '/includes/header.php';
?>

<div class="d-flex">
    <?php require_once $base_path . '/includes/teacher_sidebar.php'; ?>
    
    <div class="main-content flex-grow-1 p-4">
        <div class="container-fluid">
            <div class="row mb-4">
                <div class="col-md-12">
                    <h2 class="mb-1">
                        <i class="fas fa-chart-line"></i> Teacher Dashboard
                    </h2>
                    <p class="text-muted">Welcome back, <?= htmlspecialchars($_SESSION['name'] ?? 'Teacher') ?>!</p>
                </div>
            </div>

            <?php display_flash_message(); ?>

            <!-- Summary Cards -->
            <div class="row mb-4">
                <div class="col-md-2">
                    <div class="card bg-primary text-white text-center p-3 shadow-sm">
                        <h5><?= $total_students ?></h5>
                        <p class="mb-0">Total Students</p>
                        <small><i class="fas fa-graduation-cap"></i></small>
                    </div>
                </div>

                <div class="col-md-2">
                    <div class="card bg-success text-white text-center p-3 shadow-sm">
                        <h5><?= $today_present ?></h5>
                        <p class="mb-0">Present Today</p>
                        <small><i class="fas fa-check-circle"></i></small>
                    </div>
                </div>

                <div class="col-md-2">
                    <div class="card bg-danger text-white text-center p-3 shadow-sm">
                        <h5><?= $today_absent ?></h5>
                        <p class="mb-0">Absent Today</p>
                        <small><i class="fas fa-times-circle"></i></small>
                    </div>
                </div>

                <div class="col-md-2">
                    <div class="card bg-warning text-dark text-center p-3 shadow-sm">
                        <h5><?= $today_leave ?></h5>
                        <p class="mb-0">Leave Today</p>
                        <small><i class="fas fa-calendar-times"></i></small>
                    </div>
                </div>

                <div class="col-md-2">
                    <div class="card bg-info text-white text-center p-3 shadow-sm">
                        <h5><?= $attendance_percentage ?>%</h5>
                        <p class="mb-0">Present %</p>
                        <small><i class="fas fa-percentage"></i></small>
                    </div>
                </div>

                <div class="col-md-2">
                    <div class="card bg-secondary text-white text-center p-3 shadow-sm">
                        <h5><?= count($trades) ?></h5>
                        <p class="mb-0">Assigned Trade(s)</p>
                        <small><i class="fas fa-industry"></i></small>
                    </div>
                </div>
            </div>

            <!-- Charts Section -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="card shadow-sm">
                        <div class="card-header bg-light">
                            <h5 class="card-title mb-0">Monthly Attendance Trend</h5>
                        </div>
                        <div class="card-body">
                            <canvas id="monthlyChart"></canvas>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card shadow-sm">
                        <div class="card-header bg-light">
                            <h5 class="card-title mb-0">Today's Attendance Distribution</h5>
                        </div>
                        <div class="card-body">
                            <canvas id="todayChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="row">
                <div class="col-md-12">
                    <div class="card shadow-sm">
                        <div class="card-header bg-light">
                            <h5 class="card-title mb-0">Quick Actions</h5>
                        </div>
                        <div class="card-body">
                            <a href="/system/teacher/attendance/mark.php" class="btn btn-primary btn-sm me-2">
                                <i class="fas fa-clipboard-check"></i> Mark Attendance
                            </a>
                            <a href="/system/teacher/students/index.php" class="btn btn-info btn-sm me-2">
                                <i class="fas fa-list"></i> View Students
                            </a>
                            <a href="/system/teacher/reports/index.php" class="btn btn-warning btn-sm">
                                <i class="fas fa-file-pdf"></i> View Reports
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once $base_path . '/includes/footer.php'; ?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Today's Attendance Pie Chart
    const todayCtx = document.getElementById('todayChart').getContext('2d');
    new Chart(todayCtx, {
        type: 'doughnut',
        data: {
            labels: ['Present', 'Absent', 'Leave'],
            datasets: [{
                data: [<?= $today_present ?>, <?= $today_absent ?>, <?= $today_leave ?>],
                backgroundColor: ['#198754', '#dc3545', '#ffc107'],
                borderColor: ['#155724', '#a02622', '#c8a600'],
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });

    // Monthly Trend Line Chart
    const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
    const monthlyData = <?= json_encode($monthly_data) ?>;
    
    const dates = monthlyData.map(d => d.attendance_date);
    const presentCounts = monthlyData.map(d => d.present);
    const absentCounts = monthlyData.map(d => d.absent);
    
    new Chart(monthlyCtx, {
        type: 'line',
        data: {
            labels: dates,
            datasets: [
                {
                    label: 'Present',
                    data: presentCounts,
                    borderColor: '#198754',
                    backgroundColor: 'rgba(25, 135, 84, 0.1)',
                    tension: 0.3
                },
                {
                    label: 'Absent',
                    data: absentCounts,
                    borderColor: '#dc3545',
                    backgroundColor: 'rgba(220, 53, 69, 0.1)',
                    tension: 0.3
                }
            ]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            }
        }
    });
});
</script>

