<?php
$base_path = dirname(dirname(__DIR__));
require_once $base_path . '/includes/auth_check.php';
require_role('admin');
require_once $base_path . '/config/database.php';

// Trade Attendance % overall
$stmt = $pdo->query("
    SELECT 
        t.trade_name,
        COUNT(a.id) as total_attendance,
        SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_count
    FROM trades t
    LEFT JOIN attendance a ON t.id = a.trade_id
    GROUP BY t.id
");
$trades_report = $stmt->fetchAll();

// Monthly Trends (Last 6 months)
$stmt_monthly = $pdo->query("
    SELECT 
        DATE_FORMAT(attendance_date, '%Y-%m') as month_year,
        COUNT(id) as total,
        SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present
    FROM attendance
    WHERE attendance_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY month_year
    ORDER BY month_year ASC
");
$monthly_trends = $stmt_monthly->fetchAll();

$months = [];
$attendance_percentages = [];
foreach ($monthly_trends as $row) {
    $months[] = date('M Y', strtotime($row['month_year'] . '-01'));
    $percentage = $row['total'] > 0 ? round(($row['present'] / $row['total']) * 100, 2) : 0;
    $attendance_percentages[] = $percentage;
}

require_once $base_path . '/includes/header.php';
?>
<!-- DataTables Export CSS -->
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.3.6/css/buttons.bootstrap5.min.css">
<?php
require_once $base_path . '/includes/sidebar.php';
require_once $base_path . '/includes/navbar.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <h2 class="mb-4">Trade Attendance Report</h2>

        <div class="row">
            <div class="col-md-7">
                <div class="card mb-4">
                    <div class="card-body">
                        <table id="tradeReportTable" class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>Trade Name</th>
                                    <th>Total Attendance Records</th>
                                    <th>Overall Attendance %</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($trades_report as $row): 
                                    $total = $row['total_attendance'];
                                    $present = $row['present_count'] ?? 0;
                                    $percentage = $total > 0 ? round(($present / $total) * 100, 2) : 0;
                                ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['trade_name']) ?></td>
                                    <td><?= $total ?></td>
                                    <td>
                                        <div class="progress">
                                            <div class="progress-bar <?= $percentage >= 75 ? 'bg-success' : ($percentage >= 50 ? 'bg-warning' : 'bg-danger') ?>" role="progressbar" style="width: <?= $percentage ?>%;" aria-valuenow="<?= $percentage ?>" aria-valuemin="0" aria-valuemax="100"><?= $percentage ?>%</div>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-md-5">
                <div class="card mb-4">
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0">Monthly Attendance Trend</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="trendChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<?php require_once $base_path . '/includes/footer.php'; ?>

<!-- DataTables Export Plugins -->
<script src="https://cdn.datatables.net/buttons/2.3.6/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.bootstrap5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.print.min.js"></script>

<script>
$(document).ready(function() {
    $('#tradeReportTable').DataTable({
        dom: 'Bfrtip',
        buttons: ['copy', 'csv', 'excel', 'pdf', 'print'],
        paging: false,
        searching: false
    });
});

document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('trendChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($months) ?>,
            datasets: [{
                label: 'Overall Attendance %',
                data: <?= json_encode($attendance_percentages) ?>,
                borderColor: '#0d6efd',
                backgroundColor: 'rgba(13, 110, 253, 0.1)',
                borderWidth: 2,
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            scales: {
                y: {
                    beginAtZero: true,
                    max: 100
                }
            }
        }
    });
});
</script>
