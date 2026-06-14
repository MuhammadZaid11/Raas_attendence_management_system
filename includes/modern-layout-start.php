<?php
/**
 * Modern Dashboard Layout Wrapper
 * Include this file at the beginning of dashboard pages
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Security check
if (!isset($_SESSION['user_id'])) {
    header('Location: /system/modern-login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' - Hunar AMS' : 'Hunar AMS' ?></title>
    
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    
    <!-- Design System CSS -->
    <link rel="stylesheet" href="/system/assets/css/design-system.css">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    
    <!-- Custom Page Styles -->
    <?php if (isset($customStyles)): ?>
        <style><?= $customStyles ?></style>
    <?php endif; ?>
</head>
<body>
    <div class="d-flex w-100 min-vh-100">
        <!-- Sidebar -->
        <?php require_once __DIR__ . '/modern-sidebar.php'; ?>
        
        <!-- Main Wrapper -->
        <div class="main-wrapper">
            <!-- Header -->
            <?php require_once __DIR__ . '/modern-header.php'; ?>
            
            <!-- Main Content -->
            <main class="main-content">
                <?php
                // Page content will be inserted here
                // Each page should include this file and set content after
                ?>
