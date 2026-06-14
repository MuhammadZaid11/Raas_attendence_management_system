<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$role = $_SESSION['role'] ?? '';
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));
?>
<div class="sidebar bg-dark text-white p-3 vh-100 position-fixed" style="width: 250px; overflow-y: auto;">
    <h4 class="text-center mb-4"><i class="fas fa-graduation-cap"></i> AMS</h4>
    <ul class="nav flex-column">
        <?php if ($role === 'admin'): ?>
            <li class="nav-item mb-2">
                <a class="nav-link text-white <?= ($current_page == 'dashboard.php' && $current_dir == 'admin') ? 'active bg-primary rounded' : '' ?>" href="/system/admin/dashboard.php">
                    <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                </a>
            </li>
            <li class="nav-item mb-2">
                <a class="nav-link text-white <?= ($current_dir == 'trades') ? 'active bg-primary rounded' : '' ?>" href="/system/admin/trades/index.php">
                    <i class="fas fa-cogs me-2"></i> Trades
                </a>
            </li>
            <li class="nav-item mb-2">
                <a class="nav-link text-white <?= ($current_dir == 'teachers') ? 'active bg-primary rounded' : '' ?>" href="/system/admin/teachers/index.php">
                    <i class="fas fa-chalkboard-teacher me-2"></i> Teachers
                </a>
            </li>
            <li class="nav-item mb-2">
                <a class="nav-link text-white <?= ($current_dir == 'students') ? 'active bg-primary rounded' : '' ?>" href="/system/admin/students/index.php">
                    <i class="fas fa-user-graduate me-2"></i> Students
                </a>
            </li>
            <li class="nav-item mb-2">
                <a href="#reportsSubmenu" data-bs-toggle="collapse" aria-expanded="false" class="nav-link text-white dropdown-toggle">
                    <i class="fas fa-chart-bar me-2"></i> Reports
                </a>
                <ul class="collapse list-unstyled ms-3 <?= ($current_dir == 'reports') ? 'show' : '' ?>" id="reportsSubmenu">
                    <li>
                        <a class="nav-link text-white <?= ($current_page == 'student_report.php') ? 'text-primary' : '' ?>" href="/system/admin/reports/student_report.php">Student Report</a>
                    </li>
                    <li>
                        <a class="nav-link text-white <?= ($current_page == 'trade_report.php') ? 'text-primary' : '' ?>" href="/system/admin/reports/trade_report.php">Trade Report</a>
                    </li>
                    <li>
                        <a class="nav-link text-white <?= ($current_page == 'institute_report.php') ? 'text-primary' : '' ?>" href="/system/admin/reports/institute_report.php">Institute Report</a>
                    </li>
                </ul>
            </li>
        <?php elseif ($role === 'teacher'): ?>
            <li class="nav-item mb-2">
                <a class="nav-link text-white <?= ($current_page == 'dashboard.php' && $current_dir == 'teacher') ? 'active bg-primary rounded' : '' ?>" href="/system/teacher/dashboard.php">
                    <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                </a>
            </li>
            <li class="nav-item mb-2">
                <a class="nav-link text-white <?= ($current_dir == 'attendance') ? 'active bg-primary rounded' : '' ?>" href="/system/teacher/attendance/mark.php">
                    <i class="fas fa-check-square me-2"></i> Mark Attendance
                </a>
            </li>
        <?php endif; ?>
    </ul>
</div>
