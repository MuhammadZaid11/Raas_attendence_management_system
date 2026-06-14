<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    verify_csrf_token($token);

    $username = clean_input($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        set_flash_message('danger', 'Please enter both username and password.');
        redirect('/system/index.php');
    }

    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND status = 1 LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        // Debug logging
        error_log("Login attempt - Username: $username");
        if (!$user) {
            error_log("Login failed - User not found: $username");
        } else {
            error_log("Login attempt - User found: " . $user['username']);
            $pwd_verify_result = password_verify($password, $user['password']);
            error_log("Login attempt - Password verify result: " . ($pwd_verify_result ? 'TRUE' : 'FALSE'));
            error_log("Login attempt - Stored hash: " . substr($user['password'], 0, 30) . "...");
        }

        if ($user && password_verify($password, $user['password'])) {
            // Login successful
            session_regenerate_id(true); // Prevent session fixation
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['username'] = $user['username'];

            log_activity($pdo, $user['id'], 'Login', 'User logged in successfully.');

            if ($user['role'] === 'admin') {
                redirect('/system/admin/dashboard.php');
            } else {
                redirect('/system/teacher/dashboard.php');
            }
        } else {
            // Login failed
            log_activity($pdo, null, 'Failed Login Attempt', "Attempt for username: $username");
            set_flash_message('danger', 'Invalid username or password.');
            redirect('/system/index.php');
        }
    } catch (PDOException $e) {
        error_log("Login error: " . $e->getMessage());
        set_flash_message('danger', 'An error occurred during login. Please try again.');
        redirect('/system/index.php');
    }
} else {
    redirect('/system/index.php');
}
?>
