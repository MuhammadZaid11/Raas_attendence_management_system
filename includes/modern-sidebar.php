<?php
/**
 * Modern Sidebar Component
 * Professional navigation with icons and active state tracking
 */

$current_page = basename($_SERVER['PHP_SELF']);
$current_section = isset($_GET['section']) ? $_GET['section'] : '';
?>

<aside class="sidebar" id="sidebar">
  <!-- Brand Section -->
  <div class="sidebar-brand">
    <div class="sidebar-brand-icon">🎓</div>
    <p class="sidebar-brand-name">Hunar AMS</p>
    <p class="sidebar-brand-subtitle">Attendance Management System</p>
  </div>

  <!-- Navigation Menu -->
  <nav class="sidebar-nav">
    <!-- Admin Section -->
    <?php if ($_SESSION['role'] === 'admin'): ?>
      <a href="/system/admin/dashboard.php" class="sidebar-nav-item <?= $current_page === 'dashboard.php' && strpos($_SERVER['REQUEST_URI'], '/admin/') !== false ? 'active' : '' ?>">
        <i class="bi bi-speedometer2 sidebar-nav-icon"></i>
        <span class="sidebar-nav-label">Dashboard</span>
      </a>

      <a href="/system/admin/students/index.php" class="sidebar-nav-item <?= strpos($_SERVER['REQUEST_URI'], '/students/') !== false ? 'active' : '' ?>">
        <i class="bi bi-people sidebar-nav-icon"></i>
        <span class="sidebar-nav-label">Students</span>
      </a>

      <a href="/system/admin/teachers/index.php" class="sidebar-nav-item <?= strpos($_SERVER['REQUEST_URI'], '/teachers/') !== false ? 'active' : '' ?>">
        <i class="bi bi-person-check sidebar-nav-icon"></i>
        <span class="sidebar-nav-label">Teachers</span>
      </a>

      <a href="/system/admin/trades/index.php" class="sidebar-nav-item <?= strpos($_SERVER['REQUEST_URI'], '/trades/') !== false ? 'active' : '' ?>">
        <i class="bi bi-briefcase sidebar-nav-icon"></i>
        <span class="sidebar-nav-label">Trades</span>
      </a>

      <a href="/system/admin/attendance/index.php" class="sidebar-nav-item <?= strpos($_SERVER['REQUEST_URI'], '/attendance/') !== false ? 'active' : '' ?>">
        <i class="bi bi-clipboard-check sidebar-nav-icon"></i>
        <span class="sidebar-nav-label">Attendance</span>
      </a>

      <a href="/system/admin/bulk-upload.php" class="sidebar-nav-item <?= $current_page === 'bulk-upload.php' ? 'active' : '' ?>">
        <i class="bi bi-cloud-upload sidebar-nav-icon"></i>
        <span class="sidebar-nav-label">Bulk Upload</span>
      </a>

      <a href="/system/admin/reports.php" class="sidebar-nav-item <?= $current_page === 'reports.php' ? 'active' : '' ?>">
        <i class="bi bi-file-earmark-text sidebar-nav-icon"></i>
        <span class="sidebar-nav-label">Reports</span>
      </a>

      <a href="/system/admin/analytics.php" class="sidebar-nav-item <?= $current_page === 'analytics.php' ? 'active' : '' ?>">
        <i class="bi bi-bar-chart sidebar-nav-icon"></i>
        <span class="sidebar-nav-label">Analytics</span>
      </a>

      <a href="/system/admin/settings.php" class="sidebar-nav-item <?= $current_page === 'settings.php' ? 'active' : '' ?>">
        <i class="bi bi-gear sidebar-nav-icon"></i>
        <span class="sidebar-nav-label">Settings</span>
      </a>
    <?php endif; ?>

    <!-- Teacher Section -->
    <?php if ($_SESSION['role'] === 'teacher'): ?>
      <a href="/system/teacher/dashboard.php" class="sidebar-nav-item <?= $current_page === 'dashboard.php' && strpos($_SERVER['REQUEST_URI'], '/teacher/') !== false ? 'active' : '' ?>">
        <i class="bi bi-speedometer2 sidebar-nav-icon"></i>
        <span class="sidebar-nav-label">Dashboard</span>
      </a>

      <a href="/system/teacher/students/index.php" class="sidebar-nav-item <?= strpos($_SERVER['REQUEST_URI'], '/students/') !== false ? 'active' : '' ?>">
        <i class="bi bi-people sidebar-nav-icon"></i>
        <span class="sidebar-nav-label">Students</span>
      </a>

      <a href="/system/teacher/attendance/mark.php" class="sidebar-nav-item <?= strpos($_SERVER['REQUEST_URI'], '/attendance/mark') !== false ? 'active' : '' ?>">
        <i class="bi bi-pencil-square sidebar-nav-icon"></i>
        <span class="sidebar-nav-label">Mark Attendance</span>
      </a>

      <a href="/system/teacher/attendance/history.php" class="sidebar-nav-item <?= strpos($_SERVER['REQUEST_URI'], '/attendance/history') !== false ? 'active' : '' ?>">
        <i class="bi bi-clock-history sidebar-nav-icon"></i>
        <span class="sidebar-nav-label">History</span>
      </a>

      <a href="/system/teacher/reports/index.php" class="sidebar-nav-item <?= strpos($_SERVER['REQUEST_URI'], '/reports/') !== false ? 'active' : '' ?>">
        <i class="bi bi-file-earmark-text sidebar-nav-icon"></i>
        <span class="sidebar-nav-label">Reports</span>
      </a>

      <a href="/system/teacher/profile.php" class="sidebar-nav-item <?= $current_page === 'profile.php' ? 'active' : '' ?>">
        <i class="bi bi-person sidebar-nav-icon"></i>
        <span class="sidebar-nav-label">Profile</span>
      </a>
    <?php endif; ?>
  </nav>

  <!-- Logout Section -->
  <div class="sidebar-footer">
    <a href="/system/auth/logout.php" class="sidebar-nav-item" style="border-left: none; color: var(--danger);">
      <i class="bi bi-box-arrow-right sidebar-nav-icon"></i>
      <span class="sidebar-nav-label">Logout</span>
    </a>
  </div>
</aside>

<script>
// Sidebar Toggle (for mobile)
const sidebar = document.getElementById('sidebar');
const sidebarToggle = document.getElementById('sidebarToggle');

if (sidebarToggle) {
  sidebarToggle.addEventListener('click', function() {
    sidebar.classList.toggle('active');
  });
}

// Close sidebar when clicking on a nav item (mobile)
document.querySelectorAll('.sidebar-nav-item').forEach(item => {
  item.addEventListener('click', function() {
    if (window.innerWidth <= 768) {
      sidebar.classList.remove('active');
    }
  });
});
</script>

<style>
.sidebar {
  position: fixed;
  left: 0;
  top: 0;
  width: 280px;
  height: 100vh;
  background: var(--bg-secondary);
  border-right: 1px solid var(--border-color);
  z-index: 1030;
  display: flex;
  flex-direction: column;
}

.sidebar-nav {
  flex: 1;
  overflow-y: auto;
  overflow-x: hidden;
}

.sidebar-footer {
  flex-shrink: 0;
  margin-top: auto;
}

.sidebar::-webkit-scrollbar {
  width: 6px;
}

.sidebar::-webkit-scrollbar-track {
  background: transparent;
}

.sidebar::-webkit-scrollbar-thumb {
  background: var(--border-color);
  border-radius: 3px;
}

.sidebar::-webkit-scrollbar-thumb:hover {
  background: var(--secondary-400);
}

@media (max-width: 768px) {
  .sidebar {
    transform: translateX(-100%);
    transition: transform var(--transition-base);
  }

  .sidebar.active {
    transform: translateX(0);
  }
}
</style>
