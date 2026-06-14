<?php
$base_path = dirname(dirname(__DIR__));
require_once $base_path . '/includes/auth_check.php';
require_role('admin');
require_once $base_path . '/config/database.php';

$id = $_GET['id'] ?? null;
if (!$id) {
    redirect('index.php');
}

$stmt = $pdo->prepare("SELECT * FROM trades WHERE id = ?");
$stmt->execute([$id]);
$trade = $stmt->fetch();

if (!$trade) {
    set_flash_message('danger', 'Trade not found.');
    redirect('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token($_POST['csrf_token'] ?? '');
    
    $trade_name = clean_input($_POST['trade_name']);
    $description = clean_input($_POST['description']);
    $status = isset($_POST['status']) ? 1 : 0;

    if (empty($trade_name)) {
        set_flash_message('danger', 'Trade name is required.');
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE trades SET trade_name = ?, description = ?, status = ? WHERE id = ?");
            $stmt->execute([$trade_name, $description, $status, $id]);
            log_activity($pdo, $_SESSION['user_id'], 'Edit Trade', "Updated trade ID: $id");
            set_flash_message('success', 'Trade updated successfully.');
            redirect('index.php');
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                set_flash_message('danger', 'Trade name already exists.');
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
        <h2 class="mb-4">Edit Trade</h2>
        <?php display_flash_message(); ?>
        
        <div class="card w-50">
            <div class="card-body">
                <form action="" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                    <div class="mb-3">
                        <label class="form-label">Trade Name <span class="text-danger">*</span></label>
                        <input type="text" name="trade_name" class="form-control" value="<?= htmlspecialchars($trade['trade_name']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3"><?= htmlspecialchars($trade['description']) ?></textarea>
                    </div>
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" name="status" id="status" <?= $trade['status'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="status">Active</label>
                    </div>
                    <button type="submit" class="btn btn-primary">Update Trade</button>
                    <a href="index.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once $base_path . '/includes/footer.php'; ?>
