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
    WHERE tt.teacher_id = ? AND t.status = 1
");
$trades_stmt->execute([$teacher_id]);
$trades = $trades_stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token($_POST['csrf_token'] ?? '');
    
    $trade_id = $_POST['trade_id'] ?? null;
    $date = clean_input($_POST['date'] ?? '');
    $attendance_data = $_POST['attendance'] ?? []; // student_id => status

    if (empty($trade_id) || empty($date)) {
        set_flash_message('danger', 'Trade and Date are required.');
    } else {
        try {
            $pdo->beginTransaction();
            
            // We use INSERT ... ON DUPLICATE KEY UPDATE to handle both saving and editing
            $stmt = $pdo->prepare("
                INSERT INTO attendance (student_id, trade_id, teacher_id, attendance_date, status) 
                VALUES (?, ?, ?, ?, ?) 
                ON DUPLICATE KEY UPDATE status = VALUES(status)
            ");
            
            $marked = 0;
            foreach ($attendance_data as $student_id => $status) {
                if (in_array($status, ['present', 'absent', 'leave'])) {
                    $stmt->execute([$student_id, $trade_id, $teacher_id, $date, $status]);
                    $marked++;
                }
            }
            
            log_activity($pdo, $teacher_id, 'Mark Attendance', "Marked attendance for trade $trade_id on $date ($marked records)");
            $pdo->commit();
            
            set_flash_message('success', 'Attendance saved successfully.');
            redirect('mark.php');
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log($e->getMessage());
            set_flash_message('danger', 'An error occurred while saving attendance.');
        }
    }
}

$pageTitle = 'Mark Attendance';
require_once $base_path . '/includes/modern-layout-start.php';
?>

<div class="page-header">
    <h1 class="page-title"><i class="bi bi-pencil-square"></i> Mark Attendance</h1>
</div>
        <?php display_flash_message(); ?>

        <div class="chart-container mb-4">
            <div class="card-body">
                <form id="filterForm">
                    <div class="row">
                        <div class="col-md-4">
                            <label class="form-label">Date</label>
                            <input type="date" id="attendance_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Trade</label>
                            <select id="trade_id" class="form-select" required>
                                <option value="">Select Trade</option>
                                <?php foreach ($trades as $trade): ?>
                                    <option value="<?= $trade['id'] ?>"><?= htmlspecialchars($trade['trade_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <button type="button" id="loadBtn" class="btn btn-primary"><i class="fas fa-search"></i> Load Students</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <form action="" method="POST" id="attendanceForm" style="display: none;">
            <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
            <input type="hidden" name="date" id="form_date">
            <input type="hidden" name="trade_id" id="form_trade_id">
            
            <div class="alert alert-info" id="statusMsg" style="display: none;"></div>

            <div class="chart-container">
                <div class="card-body">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Student Code</th>
                                <th>Name</th>
                                <th>Present</th>
                                <th>Absent</th>
                                <th>Leave</th>
                            </tr>
                        </thead>
                        <tbody id="studentsList">
                            <!-- Populated via AJAX -->
                        </tbody>
                    </table>
                    <div class="mt-3">
                        <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Save Attendance</button>
                    </div>
                </div>
            </div>
        </form>

<?php require_once $base_path . '/includes/modern-layout-end.php'; ?>

<script>
document.getElementById('loadBtn').addEventListener('click', function() {
    const trade_id = document.getElementById('trade_id').value;
    const date = document.getElementById('attendance_date').value;
    
    if (!trade_id || !date) {
        alert('Please select both Date and Trade.');
        return;
    }
    
    document.getElementById('form_date').value = date;
    document.getElementById('form_trade_id').value = trade_id;
    
    fetch(`/system/api/get_students.php?trade_id=${trade_id}&date=${date}`)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                alert(data.error);
                return;
            }
            
            const tbody = document.getElementById('studentsList');
            tbody.innerHTML = '';
            
            if (data.students.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" class="text-center">No students found for this trade.</td></tr>';
                document.getElementById('attendanceForm').style.display = 'block';
                return;
            }
            
            if (data.is_marked) {
                document.getElementById('statusMsg').innerText = 'Attendance already marked for this date. You can edit it below.';
                document.getElementById('statusMsg').style.display = 'block';
            } else {
                document.getElementById('statusMsg').style.display = 'none';
            }
            
            data.students.forEach(student => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${student.student_code}</td>
                    <td>${student.name}</td>
                    <td>
                        <input class="form-check-input" type="radio" name="attendance[${student.id}]" value="present" ${student.status === 'present' ? 'checked' : ''} required>
                    </td>
                    <td>
                        <input class="form-check-input" type="radio" name="attendance[${student.id}]" value="absent" ${student.status === 'absent' ? 'checked' : ''} required>
                    </td>
                    <td>
                        <input class="form-check-input" type="radio" name="attendance[${student.id}]" value="leave" ${student.status === 'leave' ? 'checked' : ''} required>
                    </td>
                `;
                tbody.appendChild(tr);
            });
            
            document.getElementById('attendanceForm').style.display = 'block';
        })
        .catch(err => {
            console.error(err);
            alert('An error occurred while fetching students.');
        });
});
</script>
