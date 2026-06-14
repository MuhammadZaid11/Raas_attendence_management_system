<?php
/**
 * Modern Header Component
 * Includes search, notifications, user profile dropdown, and date
 */
?>
<header class="header">
  <div class="header-wrapper">
    <!-- Left Side: Search Bar -->
    <div class="header-left">
      <div class="header-search">
        <i class="bi bi-search header-search-icon"></i>
        <input type="text" class="header-search-input" id="globalSearch" placeholder="Search students, teachers, trades...">
      </div>
    </div>

    <!-- Right Side: Notifications, Date, Theme Toggle, Profile -->
    <div class="header-right">
      <div class="header-date" id="headerDate">
        <i class="bi bi-calendar3"></i>
        <span id="currentDate"></span>
      </div>

      <!-- Theme Toggle Button -->
      <button class="btn btn-icon secondary" id="themeToggle" title="Toggle Dark Mode">
        <i class="bi bi-moon-stars"></i>
      </button>

      <!-- Notifications -->
      <div class="notification-badge">
        <button class="btn btn-icon secondary" id="notificationBell" title="Notifications">
          <i class="bi bi-bell"></i>
          <span class="notification-count" id="notificationCount" style="display: none;">0</span>
        </button>
      </div>

      <!-- Profile Dropdown -->
      <div class="profile-dropdown">
        <div class="profile-avatar" id="profileToggle" title="Profile">
          <?php echo strtoupper(substr($_SESSION['name'] ?? 'U', 0, 1)); ?>
        </div>
        <div class="dropdown-menu" id="profileMenu">
          <a href="#" class="dropdown-item">
            <i class="bi bi-person"></i>
            <span>My Profile</span>
          </a>
          <a href="#" class="dropdown-item">
            <i class="bi bi-gear"></i>
            <span>Settings</span>
          </a>
          <div class="dropdown-divider"></div>
          <a href="/system/auth/logout.php" class="dropdown-item" style="color: var(--danger);">
            <i class="bi bi-box-arrow-right"></i>
            <span>Logout</span>
          </a>
        </div>
      </div>
    </div>
  </div>
</header>

<script>
// Update current date
function updateDate() {
  const options = { year: 'numeric', month: 'short', day: 'numeric', weekday: 'short' };
  const today = new Date().toLocaleDateString('en-US', options);
  document.getElementById('currentDate').textContent = today;
}
updateDate();

// Theme Toggle
const themeToggle = document.getElementById('themeToggle');
const htmlElement = document.documentElement;

// Load saved theme preference
const savedTheme = localStorage.getItem('theme') || 'light';
htmlElement.setAttribute('data-theme', savedTheme);
updateThemeIcon();

themeToggle.addEventListener('click', function() {
  const currentTheme = htmlElement.getAttribute('data-theme');
  const newTheme = currentTheme === 'light' ? 'dark' : 'light';
  htmlElement.setAttribute('data-theme', newTheme);
  localStorage.setItem('theme', newTheme);
  updateThemeIcon();
});

function updateThemeIcon() {
  const theme = htmlElement.getAttribute('data-theme');
  const icon = themeToggle.querySelector('i');
  if (theme === 'dark') {
    icon.classList.remove('bi-moon-stars');
    icon.classList.add('bi-sun');
  } else {
    icon.classList.remove('bi-sun');
    icon.classList.add('bi-moon-stars');
  }
}

// Profile Dropdown Toggle
const profileToggle = document.getElementById('profileToggle');
const profileMenu = document.getElementById('profileMenu');

profileToggle.addEventListener('click', function(e) {
  e.stopPropagation();
  profileMenu.classList.toggle('active');
});

document.addEventListener('click', function() {
  profileMenu.classList.remove('active');
});

// Global Search (can be enhanced with AJAX)
const globalSearch = document.getElementById('globalSearch');
globalSearch.addEventListener('keyup', function(e) {
  if (e.key === 'Enter') {
    console.log('Search:', this.value);
    // Implement global search functionality
  }
});

// Notification Bell Click
const notificationBell = document.getElementById('notificationBell');
notificationBell.addEventListener('click', function() {
  console.log('Notifications clicked');
  // Implement notification panel
});
</script>

<style>
.header-search-input {
  background: var(--bg-tertiary);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-md);
  padding: 8px 12px 8px 36px;
  width: 100%;
  font-size: var(--text-sm);
  color: var(--text-primary);
  transition: all var(--transition-base);
}

.header-search-input:focus {
  outline: none;
  border-color: var(--primary-500);
  box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
}

.header-search-input::placeholder {
  color: var(--text-tertiary);
}
</style>
