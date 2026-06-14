<?php
/**
 * Teacher Sidebar Navigation
 * Used in all teacher pages
 */
?>
<aside class="sidebar bg-dark text-light">
    <div class="sidebar-header p-4 border-bottom border-secondary">
        <h4 class="mb-0"><i class="fas fa-chalkboard-user"></i> Teacher Portal</h4>
        <small class="text-muted">Welcome, <?= htmlspecialchars($_SESSION['name'] ?? 'Teacher') ?></small>
    </div>

    <nav class="nav flex-column p-3">
        <a href="/system/teacher/dashboard.php" class="nav-link text-light mb-2 <?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active bg-primary' : '' ?>">
            <i class="fas fa-home"></i> Dashboard
        </a>

        <a href="/system/teacher/students/index.php" class="nav-link text-light mb-2 <?= basename($_SERVER['REQUEST_URI']) === '/system/teacher/students/' || basename($_SERVER['REQUEST_URI']) === '/system/teacher/students/index.php' ? 'active bg-primary' : '' ?>">
            <i class="fas fa-graduation-cap"></i> Students
        </a>

        <a href="/system/teacher/attendance/mark.php" class="nav-link text-light mb-2 <?= basename($_SERVER['PHP_SELF']) === 'mark.php' ? 'active bg-primary' : '' ?>">
            <i class="fas fa-clipboard-list"></i> Mark Attendance
        </a>

        <a href="/system/teacher/attendance/history.php" class="nav-link text-light mb-2 <?= basename($_SERVER['PHP_SELF']) === 'history.php' ? 'active bg-primary' : '' ?>">
            <i class="fas fa-history"></i> Attendance History
        </a>

        <a href="/system/teacher/reports/index.php" class="nav-link text-light mb-2 <?= basename($_SERVER['REQUEST_URI']) === '/system/teacher/reports/' || basename($_SERVER['REQUEST_URI']) === '/system/teacher/reports/index.php' ? 'active bg-primary' : '' ?>">
            <i class="fas fa-bar-chart"></i> Reports
        </a>

        <a href="/system/teacher/profile.php" class="nav-link text-light mb-2 <?= basename($_SERVER['PHP_SELF']) === 'profile.php' ? 'active bg-primary' : '' ?>">
            <i class="fas fa-user-circle"></i> Profile
        </a>

        <hr class="border-secondary">

        <a href="/system/auth/logout.php" class="nav-link text-light text-danger">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </nav>

    <div class="sidebar-footer p-3 border-top border-secondary position-absolute bottom-0 w-100">
        <small class="text-muted d-block">Attendance Management System</small>
        <small class="text-muted"><?= date('d M Y') ?></small>
    </div>
</aside>

<style>
.sidebar {
    min-height: 100vh;
    position: fixed;
    left: 0;
    top: 0;
    width: 250px;
    overflow-y: auto;
    z-index: 100;
    padding-bottom: 100px;
}

.sidebar .nav-link {
    transition: all 0.3s ease;
    border-radius: 5px;
    padding: 10px 15px;
}

.sidebar .nav-link:hover {
    background-color: #495057;
    transform: translateX(5px);
}

.sidebar .nav-link.active {
    background-color: #0d6efd !important;
}

.sidebar-footer {
    bottom: 0;
    background-color: #0a0e27;
}

body {
    margin-left: 250px;
}

@media (max-width: 768px) {
    .sidebar {
        width: 200px;
        padding-bottom: 80px;
    }
    body {
        margin-left: 200px;
    }
}
</style>
