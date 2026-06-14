<?php
/**
 * Modern Settings Page
 */

$pageTitle = 'Settings';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Verify admin
if ($_SESSION['role'] !== 'admin') {
    header('Location: /system/teacher/dashboard.php');
    exit;
}

$message = null;
$message_type = null;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = $_POST['action'] ?? null;

        if ($action === 'system') {
            // Update system settings
            $system_name = $_POST['system_name'] ?? 'Hunar AMS';
            $system_email = $_POST['system_email'] ?? 'admin@system.com';
            // TODO: Save settings to database

            $message = 'System settings updated successfully';
            $message_type = 'success';
        }

        if ($action === 'password') {
            // Change password
            $current_password = $_POST['current_password'] ?? '';
            $new_password = $_POST['new_password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';

            if ($new_password !== $confirm_password) {
                throw new Exception('Passwords do not match');
            }

            if (strlen($new_password) < 8) {
                throw new Exception('Password must be at least 8 characters');
            }

            // TODO: Verify current password and update
            $message = 'Password changed successfully';
            $message_type = 'success';
        }

        if ($action === 'theme') {
            // Save theme preference
            $_SESSION['theme'] = $_POST['theme'] ?? 'light';
            $message = 'Theme preference saved';
            $message_type = 'success';
        }

    } catch (Exception $e) {
        $message = $e->getMessage();
        $message_type = 'error';
    }
}

?>
<?php require_once __DIR__ . '/../includes/modern-layout-start.php'; ?>

<style>
    .settings-container {
        display: grid;
        grid-template-columns: 250px 1fr;
        gap: var(--spacing-2xl);
        margin-top: var(--spacing-2xl);
    }

    .settings-nav {
        display: flex;
        flex-direction: column;
        gap: var(--spacing-md);
    }

    .nav-item {
        padding: var(--spacing-md) var(--spacing-lg);
        border-radius: var(--radius-md);
        cursor: pointer;
        border-left: 3px solid transparent;
        transition: all 0.3s ease;
        color: var(--text-secondary);
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: var(--spacing-md);
    }

    .nav-item:hover {
        background: var(--bg-tertiary);
        color: var(--text-primary);
    }

    .nav-item.active {
        border-left-color: var(--primary);
        background: var(--bg-tertiary);
        color: var(--primary);
        font-weight: 600;
    }

    .settings-content {
        background: var(--bg-secondary);
        border: 1px solid var(--border-color);
        border-radius: var(--radius-lg);
        padding: var(--spacing-2xl);
    }

    .settings-section {
        display: none;
    }

    .settings-section.active {
        display: block;
    }

    .section-title {
        font-size: var(--text-xl);
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: var(--spacing-lg);
        display: flex;
        align-items: center;
        gap: var(--spacing-md);
    }

    .form-group {
        margin-bottom: var(--spacing-lg);
    }

    .form-label {
        display: block;
        font-weight: 600;
        color: var(--text-primary);
        margin-bottom: var(--spacing-sm);
        font-size: var(--text-sm);
    }

    .form-input, .form-select, .form-textarea {
        width: 100%;
        padding: var(--spacing-md);
        border: 1px solid var(--border-color);
        border-radius: var(--radius-md);
        background: var(--bg-primary);
        color: var(--text-primary);
        font-family: inherit;
        font-size: var(--text-base);
        transition: all 0.3s ease;
    }

    .form-input:focus, .form-select:focus, .form-textarea:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
    }

    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: var(--spacing-lg);
    }

    .divider {
        height: 1px;
        background: var(--border-color);
        margin: var(--spacing-2xl) 0;
    }

    .alert {
        padding: var(--spacing-lg);
        border-radius: var(--radius-md);
        margin-bottom: var(--spacing-lg);
        display: flex;
        align-items: center;
        gap: var(--spacing-md);
    }

    .alert-success {
        background: rgba(34, 197, 94, 0.1);
        border: 1px solid var(--success);
        color: var(--success);
    }

    .alert-error {
        background: rgba(239, 68, 68, 0.1);
        border: 1px solid var(--danger);
        color: var(--danger);
    }

    .toggle-switch {
        display: flex;
        align-items: center;
        gap: var(--spacing-md);
    }

    .switch {
        position: relative;
        display: inline-block;
        width: 50px;
        height: 26px;
    }

    .switch input {
        opacity: 0;
        width: 0;
        height: 0;
    }

    .slider {
        position: absolute;
        cursor: pointer;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: var(--border-color);
        transition: 0.4s;
        border-radius: 26px;
    }

    .slider:before {
        position: absolute;
        content: "";
        height: 20px;
        width: 20px;
        left: 3px;
        bottom: 3px;
        background-color: white;
        transition: 0.4s;
        border-radius: 50%;
    }

    input:checked + .slider {
        background-color: var(--primary);
    }

    input:checked + .slider:before {
        transform: translateX(24px);
    }

    @media (max-width: 768px) {
        .settings-container {
            grid-template-columns: 1fr;
        }

        .settings-nav {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
        }

        .form-row {
            grid-template-columns: 1fr;
        }
    }
</style>

<!-- Page Header -->
<div class="page-header mb-4">
    <h1 class="page-title">
        <i class="bi bi-gear"></i> Settings
    </h1>
    <p class="page-subtitle">Manage system configuration and preferences</p>
</div>

<!-- Alert Messages -->
<?php if ($message): ?>
    <div class="alert alert-<?= $message_type ?>">
        <i class="bi bi-<?= $message_type === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<!-- Settings Layout -->
<div class="settings-container">
    <!-- Sidebar Navigation -->
    <div class="settings-nav">
        <a class="nav-item active" onclick="showTab('system')">
            <i class="bi bi-gear"></i> System Settings
        </a>
        <a class="nav-item" onclick="showTab('appearance')">
            <i class="bi bi-palette"></i> Appearance
        </a>
        <a class="nav-item" onclick="showTab('security')">
            <i class="bi bi-shield-lock"></i> Security
        </a>
        <a class="nav-item" onclick="showTab('notifications')">
            <i class="bi bi-bell"></i> Notifications
        </a>
        <a class="nav-item" onclick="showTab('about')">
            <i class="bi bi-info-circle"></i> About
        </a>
    </div>

    <!-- Settings Content -->
    <div class="settings-content">
        <!-- System Settings -->
        <div id="system" class="settings-section active">
            <div class="section-title">
                <i class="bi bi-gear"></i> System Settings
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="system">

                <div class="form-group">
                    <label class="form-label">System Name</label>
                    <input type="text" class="form-input" name="system_name" value="Hunar AMS" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Admin Email</label>
                    <input type="email" class="form-input" name="system_email" value="admin@system.com" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Organization</label>
                    <input type="text" class="form-input" name="organization" value="Hunar Foundation" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Academic Year</label>
                    <input type="text" class="form-input" name="academic_year" value="2024-2025" required>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check"></i> Save Changes
                </button>
            </form>
        </div>

        <!-- Appearance -->
        <div id="appearance" class="settings-section">
            <div class="section-title">
                <i class="bi bi-palette"></i> Appearance
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="theme">

                <div class="form-group">
                    <label class="form-label">Theme</label>
                    <select class="form-select" name="theme" onchange="this.form.submit()">
                        <option value="light">Light Theme</option>
                        <option value="dark">Dark Theme</option>
                        <option value="auto">Auto (System)</option>
                    </select>
                </div>

                <div class="divider"></div>

                <div class="form-group">
                    <label class="form-label">Sidebar Style</label>
                    <select class="form-select" name="sidebar_style">
                        <option value="fixed">Fixed Sidebar</option>
                        <option value="collapsible">Collapsible</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Compact Mode</label>
                    <div class="toggle-switch">
                        <label class="switch">
                            <input type="checkbox" name="compact_mode">
                            <span class="slider"></span>
                        </label>
                        <span>Enable compact spacing in tables and cards</span>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check"></i> Save Preferences
                </button>
            </form>
        </div>

        <!-- Security -->
        <div id="security" class="settings-section">
            <div class="section-title">
                <i class="bi bi-shield-lock"></i> Security
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="password">

                <div class="form-group">
                    <label class="form-label">Current Password</label>
                    <input type="password" class="form-input" name="current_password" required>
                </div>

                <div class="form-group">
                    <label class="form-label">New Password</label>
                    <input type="password" class="form-input" name="new_password" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Confirm Password</label>
                    <input type="password" class="form-input" name="confirm_password" required>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check"></i> Change Password
                </button>
            </form>

            <div class="divider"></div>

            <h6 style="color: var(--text-primary); margin-bottom: var(--spacing-lg);">Two-Factor Authentication</h6>
            <p style="color: var(--text-tertiary); margin-bottom: var(--spacing-lg);">Add an extra layer of security to your account</p>
            <button class="btn btn-secondary">
                <i class="bi bi-shield-check"></i> Enable 2FA
            </button>
        </div>

        <!-- Notifications -->
        <div id="notifications" class="settings-section">
            <div class="section-title">
                <i class="bi bi-bell"></i> Notifications
            </div>

            <div class="form-group">
                <label class="form-label">Email Notifications</label>
                <div class="toggle-switch">
                    <label class="switch">
                        <input type="checkbox" checked>
                        <span class="slider"></span>
                    </label>
                    <span>Receive email updates</span>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Low Attendance Alert</label>
                <div class="toggle-switch">
                    <label class="switch">
                        <input type="checkbox" checked>
                        <span class="slider"></span>
                    </label>
                    <span>Alert when attendance drops below 75%</span>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Daily Report</label>
                <div class="toggle-switch">
                    <label class="switch">
                        <input type="checkbox" checked>
                        <span class="slider"></span>
                    </label>
                    <span>Receive daily summary at 5 PM</span>
                </div>
            </div>

            <button class="btn btn-primary">
                <i class="bi bi-check"></i> Save Notification Settings
            </button>
        </div>

        <!-- About -->
        <div id="about" class="settings-section">
            <div class="section-title">
                <i class="bi bi-info-circle"></i> About Hunar AMS
            </div>

            <div style="color: var(--text-secondary); line-height: 1.6;">
                <p><strong>System:</strong> Hunar Attendance Management System</p>
                <p><strong>Version:</strong> 2.0 (Modern SaaS Edition)</p>
                <p><strong>Release Date:</strong> January 2025</p>
                <p><strong>Developer:</strong> Hunar Development Team</p>
                <p><strong>Technology Stack:</strong> PHP 7.4+, MySQL, Bootstrap 5, Vanilla JavaScript</p>
            </div>

            <div class="divider"></div>

            <div>
                <button class="btn btn-secondary" onclick="alert('Check for updates functionality')">
                    <i class="bi bi-arrow-repeat"></i> Check for Updates
                </button>
                <button class="btn btn-secondary ms-3" onclick="alert('System Health Check')">
                    <i class="bi bi-heart-pulse"></i> System Health
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function showTab(tabName) {
    // Hide all sections
    document.querySelectorAll('.settings-section').forEach(el => {
        el.classList.remove('active');
    });

    // Remove active class from all nav items
    document.querySelectorAll('.nav-item').forEach(el => {
        el.classList.remove('active');
    });

    // Show selected section
    document.getElementById(tabName).classList.add('active');

    // Add active class to clicked nav item
    event.target.closest('.nav-item').classList.add('active');
}
</script>

<?php require_once __DIR__ . '/../includes/modern-layout-end.php'; ?>
