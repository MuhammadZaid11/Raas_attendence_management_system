<?php
/**
 * Teacher Role Access Control
 * Redirects non-authorized users and enforces role validation
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header("Location: /system/index.php");
    exit;
}

// Check if user is a teacher
if ($_SESSION['role'] !== 'teacher') {
    if ($_SESSION['role'] === 'admin') {
        header("Location: /system/admin/dashboard.php");
    } else {
        header("Location: /system/index.php");
    }
    exit;
}

// Store teacher_id
$_SESSION['teacher_id'] = $_SESSION['user_id'];
?>
