<?php
$base_path = dirname(dirname(__DIR__));
require_once $base_path . '/includes/auth_check.php';
require_role('admin');
require_once $base_path . '/config/database.php';

$trades = $pdo->query("SELECT id, trade_name FROM trades WHERE status = 1 ORDER BY trade_name ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token($_POST['csrf_token'] ?? '');
    
    $student_code = clean_input($_POST['student_code']);
    $name = clean_input($_POST['name']);
    $email = clean_input($_POST['email']);
    $phone = clean_input($_POST['phone']);
    $trade_id = $_POST['trade_id'];
    $status = isset($_POST['status']) ? 1 : 0;

    if (empty($student_code) || empty($name) || empty($trade_id)) {
        set_flash_message('danger', 'Student Code, Name, and Trade are required.');
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO students (student_code, name, email, phone, trade_id, status) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$student_code, $name, $email, $phone, $trade_id, $status]);
            log_activity($pdo, $_SESSION['user_id'], 'Add Student', "Added student: $student_code");
            set_flash_message('success', 'Student added successfully.');
            redirect('index.php');
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                set_flash_message('danger', 'Student Code already exists.');
            } else {
                error_log($e->getMessage());
                set_flash_message('danger', 'An error occurred.');
            }
        }
    }
}

$pageTitle = 'Add Student';
require_once $base_path . '/includes/modern-layout-start.php';
?>

<div class="page-header mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1 class="page-title"><i class="bi bi-person-plus"></i> Add Student</h1>
            <p class="page-subtitle">Add a new student to the system</p>
        </div>
        <div class="page-actions">
            <a href="index.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back to Students
            </a>
        </div>
    </div>
</div>

<?php display_flash_message(); ?>

<div class="chart-container w-75">
    <div class="card-body">
                <form action="" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Student Code <span class="text-danger">*</span></label>
                            <input type="text" name="student_code" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Trade <span class="text-danger">*</span></label>
                            <select name="trade_id" class="form-select" required>
                                <option value="">Select Trade</option>
                                <?php foreach ($trades as $trade): ?>
                                    <option value="<?= $trade['id'] ?>"><?= htmlspecialchars($trade['trade_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3 form-check mt-4 ms-2">
                            <input type="checkbox" class="form-check-input" name="status" id="status" checked>
                            <label class="form-check-label" for="status">Active</label>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">Save Student</button>
                    <a href="index.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
</div>

<?php require_once $base_path . '/includes/modern-layout-end.php'; ?>
