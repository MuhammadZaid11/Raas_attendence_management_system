<?php
$base_path = dirname(dirname(__DIR__));
require_once $base_path . '/includes/auth_check.php';
require_role('admin');
require_once $base_path . '/config/database.php';

$id = $_GET['id'] ?? null;
if (!$id) {
    redirect('index.php');
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'teacher'");
$stmt->execute([$id]);
$teacher = $stmt->fetch();

if (!$teacher) {
    set_flash_message('danger', 'Teacher not found.');
    redirect('index.php');
}

// Fetch current assigned trades
$assigned_stmt = $pdo->prepare("SELECT trade_id FROM teacher_trades WHERE teacher_id = ?");
$assigned_stmt->execute([$id]);
$current_trades = $assigned_stmt->fetchAll(PDO::FETCH_COLUMN);

// Fetch all active trades
$trades = $pdo->query("SELECT id, trade_name FROM trades WHERE status = 1 ORDER BY trade_name ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token($_POST['csrf_token'] ?? '');
    
    $name = clean_input($_POST['name']);
    $email = clean_input($_POST['email']);
    $phone = clean_input($_POST['phone']);
    $username = clean_input($_POST['username']);
    $status = isset($_POST['status']) ? 1 : 0;
    $assigned_trades = $_POST['trades'] ?? [];

    if (empty($name) || empty($email) || empty($username)) {
        set_flash_message('danger', 'Please fill in all required fields.');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        set_flash_message('danger', 'Invalid email format.');
    } else {
        try {
            $pdo->beginTransaction();
            
            if (!empty($_POST['password'])) {
                $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, phone = ?, username = ?, password = ?, status = ? WHERE id = ? AND role = 'teacher'");
                $stmt->execute([$name, $email, $phone, $username, $hashed_password, $status, $id]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, phone = ?, username = ?, status = ? WHERE id = ? AND role = 'teacher'");
                $stmt->execute([$name, $email, $phone, $username, $status, $id]);
            }
            
            // Update trades
            $pdo->prepare("DELETE FROM teacher_trades WHERE teacher_id = ?")->execute([$id]);
            if (!empty($assigned_trades)) {
                $trade_stmt = $pdo->prepare("INSERT INTO teacher_trades (teacher_id, trade_id) VALUES (?, ?)");
                foreach ($assigned_trades as $trade_id) {
                    $trade_stmt->execute([$id, $trade_id]);
                }
            }
            
            log_activity($pdo, $_SESSION['user_id'], 'Edit Teacher', "Updated teacher ID: $id");
            $pdo->commit();
            set_flash_message('success', 'Teacher updated successfully.');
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

require_once $base_path . '/includes/header.php';
require_once $base_path . '/includes/sidebar.php';
require_once $base_path . '/includes/navbar.php';
?>

<div class="main-content">
    <div class="container-fluid">
        <h2 class="mb-4">Edit Teacher</h2>
        <?php display_flash_message(); ?>
        
        <div class="card w-75">
            <div class="card-body">
                <form action="" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($teacher['name']) ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($teacher['email']) ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Username <span class="text-danger">*</span></label>
                            <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($teacher['username']) ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control">
                            <small class="text-muted">Leave blank to keep current password</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($teacher['phone'] ?? '') ?>">
                        </div>
                        <div class="col-md-6 mb-3 form-check mt-4 ms-2">
                            <input type="checkbox" class="form-check-input" name="status" id="status" <?= $teacher['status'] ? 'checked' : '' ?>>
                            <label class="form-check-label" for="status">Active</label>
                        </div>
                    </div>
                    
                    <h5 class="mt-3">Assign Trades</h5>
                    <div class="row mb-3">
                        <?php foreach ($trades as $trade): ?>
                        <div class="col-md-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="trades[]" value="<?= $trade['id'] ?>" id="trade_<?= $trade['id'] ?>" <?= in_array($trade['id'], $current_trades) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="trade_<?= $trade['id'] ?>">
                                    <?= htmlspecialchars($trade['trade_name']) ?>
                                </label>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <button type="submit" class="btn btn-primary">Update Teacher</button>
                    <a href="index.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once $base_path . '/includes/footer.php'; ?>
