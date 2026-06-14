<?php
$base_path = dirname(dirname(__DIR__));
require_once $base_path . '/includes/auth_check.php';
require_role('admin');
require_once $base_path . '/config/database.php';

// Fetch students and aggregate their attendance
$stmt = $pdo->query("
    SELECT 
        s.student_code, 
        s.name, 
        t.trade_name,
        COUNT(a.id) as total_classes,
        SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_count,
        SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent_count,
        SUM(CASE WHEN a.status = 'leave' THEN 1 ELSE 0 END) as leave_count
    FROM students s
    JOIN trades t ON s.trade_id = t.id
    LEFT JOIN attendance a ON s.id = a.student_id
    GROUP BY s.id
");
$reports = $stmt->fetchAll();

require_once $base_path . '/includes/header.php';
?>
<!-- DataTables Export CSS & JS -->
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.3.6/css/buttons.bootstrap5.min.css">

<?php
require_once $base_path . '/includes/sidebar.php';
require_once $base_path . '/includes/navbar.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <h2 class="mb-4">Student Attendance Report</h2>

        <div class="card">
            <div class="card-body">
                <table id="studentReportTable" class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>Student Code</th>
                            <th>Name</th>
                            <th>Trade</th>
                            <th>Total Classes</th>
                            <th>Present</th>
                            <th>Absent</th>
                            <th>Leave</th>
                            <th>Attendance %</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reports as $row): 
                            $total = $row['total_classes'];
                            $present = $row['present_count'] ?? 0;
                            $percentage = $total > 0 ? round(($present / $total) * 100, 2) : 0;
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($row['student_code']) ?></td>
                            <td><?= htmlspecialchars($row['name']) ?></td>
                            <td><?= htmlspecialchars($row['trade_name']) ?></td>
                            <td><?= $total ?></td>
                            <td><?= $present ?></td>
                            <td><?= $row['absent_count'] ?? 0 ?></td>
                            <td><?= $row['leave_count'] ?? 0 ?></td>
                            <td>
                                <?php if ($percentage >= 75): ?>
                                    <span class="text-success fw-bold"><?= $percentage ?>%</span>
                                <?php elseif ($percentage >= 50): ?>
                                    <span class="text-warning fw-bold"><?= $percentage ?>%</span>
                                <?php else: ?>
                                    <span class="text-danger fw-bold"><?= $percentage ?>%</span>
                                <?php endif; ?>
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
    $('#studentReportTable').DataTable({
        dom: 'Bfrtip',
        buttons: [
            'copy', 'csv', 'excel', 'pdf', 'print'
        ],
        pageLength: 25
    });
});
</script>
