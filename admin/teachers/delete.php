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
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'teacher'");
            $stmt->execute([$id]);
            log_activity($pdo, $_SESSION['user_id'], 'Delete Teacher', "Deleted teacher ID: $id");
            set_flash_message('success', 'Teacher deleted successfully.');
        } catch (PDOException $e) {
            // Because ON DELETE CASCADE is set on attendance and teacher_trades, this should generally succeed
            // unless there is some other restriction.
            error_log($e->getMessage());
            set_flash_message('danger', 'An error occurred while deleting the teacher.');
        }
    }
}

redirect('index.php');
?>
