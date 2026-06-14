<?php
$base_path = dirname(dirname(__DIR__));
require_once $base_path . '/includes/auth_check.php';
require_role('admin');
require_once $base_path . '/config/database.php';

// Overall Attendance
$stmt = $pdo->query("
    SELECT 
        COUNT(id) as total,
        SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
        SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent,
        SUM(CASE WHEN status = 'leave' THEN 1 ELSE 0 END) as leave_count
    FROM attendance
");
$overall = $stmt->fetch();
$overall_percentage = $overall['total'] > 0 ? round(($overall['present'] / $overall['total']) * 100, 2) : 0;

// Best Performing Trade
$stmt_best_trade = $pdo->query("
    SELECT 
        t.trade_name,
        COUNT(a.id) as total,
        SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present
    FROM trades t
    JOIN attendance a ON t.id = a.trade_id
    GROUP BY t.id
    HAVING total > 0
    ORDER BY (present / total) DESC
    LIMIT 1
");
$best_trade = $stmt_best_trade->fetch();
$best_trade_name = $best_trade ? $best_trade['trade_name'] : 'N/A';
$best_trade_percentage = $best_trade ? round(($best_trade['present'] / $best_trade['total']) * 100, 2) : 0;

// Low Attendance Students (< 50%)
$stmt_low_students = $pdo->query("
    SELECT 
        s.student_code, 
        s.name, 
        t.trade_name,
        COUNT(a.id) as total_classes,
        SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_count
    FROM students s
    JOIN trades t ON s.trade_id = t.id
    JOIN attendance a ON s.id = a.student_id
    GROUP BY s.id
    HAVING total_classes > 0 AND (present_count / total_classes) < 0.50
    ORDER BY (present_count / total_classes) ASC
");
$low_students = $stmt_low_students->fetchAll();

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
        <h2 class="mb-4">Institute Report</h2>
        
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card bg-primary text-white text-center p-4">
                    <h3><?= $overall_percentage ?>%</h3>
                    <p class="mb-0">Overall Institute Attendance</p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card bg-success text-white text-center p-4">
                    <h3><?= htmlspecialchars($best_trade_name) ?> (<?= $best_trade_percentage ?>%)</h3>
                    <p class="mb-0">Best Performing Trade</p>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-white">
                <h5 class="card-title mb-0">Low Attendance Students (Below 50%)</h5>
            </div>
            <div class="card-body">
                <table id="instituteReportTable" class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>Student Code</th>
                            <th>Name</th>
                            <th>Trade</th>
                            <th>Total Classes</th>
                            <th>Present</th>
                            <th>Attendance %</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($low_students as $row): 
                            $total = $row['total_classes'];
                            $present = $row['present_count'];
                            $percentage = round(($present / $total) * 100, 2);
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($row['student_code']) ?></td>
                            <td><?= htmlspecialchars($row['name']) ?></td>
                            <td><?= htmlspecialchars($row['trade_name']) ?></td>
                            <td><?= $total ?></td>
                            <td><?= $present ?></td>
                            <td>
                                <span class="text-danger fw-bold"><?= $percentage ?>%</span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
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
    $('#instituteReportTable').DataTable({
        dom: 'Bfrtip',
        buttons: ['copy', 'csv', 'excel', 'pdf', 'print'],
        pageLength: 25
    });
});
</script>
