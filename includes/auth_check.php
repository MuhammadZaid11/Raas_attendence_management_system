<?php
// includes/auth_check.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    redirect('/system/index.php');
}

// Optional: specific role check
function require_role($role) {
    if ($_SESSION['role'] !== $role) {
        // Log unauthorized access attempt
        global $pdo;
        if (isset($pdo)) {
            log_activity($pdo, $_SESSION['user_id'], 'Unauthorized Access Attempt', 'Attempted to access ' . $_SERVER['REQUEST_URI']);
        }
        
        // Redirect based on role
        if ($_SESSION['role'] === 'admin') {
            redirect('/system/admin/dashboard.php');
        } else {
            redirect('/system/teacher/dashboard.php');
        }
    }
}
?>
