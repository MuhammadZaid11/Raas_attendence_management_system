<?php
$base_path = dirname(__DIR__);
require_once $base_path . '/includes/auth_check.php';
require_role('admin');
require_once $base_path . '/config/database.php';

// Fetch summary stats
$total_students = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$total_teachers = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'teacher'")->fetchColumn();
$total_trades = $pdo->query("SELECT COUNT(*) FROM trades")->fetchColumn();

// Today's attendance stats
$today = date('Y-m-d');
$today_stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_marked,
        SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_count,
        SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_count,
        SUM(CASE WHEN status = 'leave' THEN 1 ELSE 0 END) as leave_count
    FROM attendance 
    WHERE attendance_date = ?
");
$today_stmt->execute([$today]);
$today_stats = $today_stmt->fetch();

$present = $today_stats['present_count'] ?? 0;
$absent = $today_stats['absent_count'] ?? 0;
$leave = $today_stats['leave_count'] ?? 0;
$total_marked = $today_stats['total_marked'] ?? 0;

require_once $base_path . '/includes/header.php';
require_once $base_path . '/includes/sidebar.php';
require_once $base_path . '/includes/navbar.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <h2 class="mb-4">Admin Dashboard</h2>
        
        <?php display_flash_message(); ?>

        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card bg-primary text-white text-center p-3">
                    <h3><?= $total_students ?></h3>
                    <p class="mb-0">Total Students</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white text-center p-3">
                    <h3><?= $total_teachers ?></h3>
                    <p class="mb-0">Total Teachers</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-info text-white text-center p-3">
                    <h3><?= $total_trades ?></h3>
                    <p class="mb-0">Total Trades</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-secondary text-white text-center p-3">
                    <h3><?= $total_marked ?></h3>
                    <p class="mb-0">Today's Attendance</p>
                </div>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card bg-success text-white text-center p-3">
                    <h4><?= $present ?></h4>
                    <p class="mb-0">Present Today</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-danger text-white text-center p-3">
                    <h4><?= $absent ?></h4>
                    <p class="mb-0">Absent Today</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-warning text-dark text-center p-3">
                    <h4><?= $leave ?></h4>
                    <p class="mb-0">Leave Today</p>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0">Today's Attendance Overview</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="todayChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once $base_path . '/includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('todayChart').getContext('2d');
    new Chart(ctx, {
        type: 'pie',
        data: {
            labels: ['Present', 'Absent', 'Leave'],
            datasets: [{
                data: [<?= $present ?>, <?= $absent ?>, <?= $leave ?>],
                backgroundColor: ['#198754', '#dc3545', '#ffc107']
            }]
        }
    });
});
</script>
