<?php
$base_path = dirname(dirname(__DIR__));
require_once $base_path . '/includes/auth_check.php';
require_role('admin');
require_once $base_path . '/config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token($_POST['csrf_token'] ?? '');
    
    $id = $_POST['id'] ?? null;
    
    if ($id) {
        try {
            // Because of FOREIGN KEY ... ON DELETE RESTRICT, 
            // if students or teacher_trades are linked, it will throw PDOException Code 23000
            $stmt = $pdo->prepare("DELETE FROM trades WHERE id = ?");
            $stmt->execute([$id]);
            log_activity($pdo, $_SESSION['user_id'], 'Delete Trade', "Deleted trade ID: $id");
            set_flash_message('success', 'Trade deleted successfully.');
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                set_flash_message('danger', 'Cannot delete trade because it is assigned to students or teachers.');
            } else {
                error_log($e->getMessage());
                set_flash_message('danger', 'An error occurred while deleting.');
            }
        }
    }
}

redirect('index.php');
?>
