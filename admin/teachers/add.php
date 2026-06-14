<?php
$base_path = dirname(dirname(__DIR__));
require_once $base_path . '/includes/auth_check.php';
require_role('admin');
require_once $base_path . '/config/database.php';

// Fetch all active trades for the dropdown/checkboxes
$trades = $pdo->query("SELECT id, trade_name FROM trades WHERE status = 1 ORDER BY trade_name ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token($_POST['csrf_token'] ?? '');
    
    $name = clean_input($_POST['name']);
    $email = clean_input($_POST['email']);
    $phone = clean_input($_POST['phone']);
    $username = clean_input($_POST['username']);
    $password = $_POST['password'];
    $status = isset($_POST['status']) ? 1 : 0;
    $assigned_trades = $_POST['trades'] ?? [];

    if (empty($name) || empty($email) || empty($username) || empty($password)) {
        set_flash_message('danger', 'Please fill in all required fields.');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        set_flash_message('danger', 'Invalid email format.');
    } else {
        try {
            $pdo->beginTransaction();
            
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, username, password, role, status) VALUES (?, ?, ?, ?, ?, 'teacher', ?)");
            $stmt->execute([$name, $email, $phone, $username, $hashed_password, $status]);
            
            $teacher_id = $pdo->lastInsertId();
            
            if (!empty($assigned_trades)) {
                $trade_stmt = $pdo->prepare("INSERT INTO teacher_trades (teacher_id, trade_id) VALUES (?, ?)");
                foreach ($assigned_trades as $trade_id) {
                    $trade_stmt->execute([$teacher_id, $trade_id]);
                }
            }
            
            log_activity($pdo, $_SESSION['user_id'], 'Add Teacher', "Added teacher: $username");
            $pdo->commit();
            set_flash_message('success', 'Teacher added successfully.');
            redirect('index.php');
        } catch (PDOException $e) {
            $pdo->rollBack();
            if ($e->getCode() == 23000) {
                set_flash_message('danger', 'Email or Username already exists.');
            } else {
                error_log($e->getMessage());
                set_flash_message('danger', 'An error occurred.');
            }
        }
    }
}

$pageTitle = 'Add Teacher';
require_once $base_path . '/includes/modern-layout-start.php';
?>

<div class="page-header mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1 class="page-title"><i class="bi bi-person-plus"></i> Add Teacher</h1>
            <p class="page-subtitle">Add a new teacher to the system</p>
        </div>
        <div class="page-actions">
            <a href="index.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back to Teachers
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
                            <label class="form-label">Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Username <span class="text-danger">*</span></label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Password <span class="text-danger">*</span></label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control">
                        </div>
                        <div class="col-md-6 mb-3 form-check mt-4 ms-2">
                            <input type="checkbox" class="form-check-input" name="status" id="status" checked>
                            <label class="form-check-label" for="status">Active</label>
                        </div>
                    </div>
                    
                    <h5 class="mt-3">Assign Trades</h5>
                    <div class="row mb-3">
                        <?php foreach ($trades as $trade): ?>
                        <div class="col-md-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="trades[]" value="<?= $trade['id'] ?>" id="trade_<?= $trade['id'] ?>">
                                <label class="form-check-label" for="trade_<?= $trade['id'] ?>">
                                    <?= htmlspecialchars($trade['trade_name']) ?>
                                </label>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <button type="submit" class="btn btn-primary">Save Teacher</button>
                    <a href="index.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
</div>

<?php require_once $base_path . '/includes/modern-layout-end.php'; ?>
