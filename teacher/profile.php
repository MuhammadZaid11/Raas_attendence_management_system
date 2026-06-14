<?php
$base_path = dirname(__DIR__);
require_once $base_path . '/includes/auth_check.php';
require_once $base_path . '/config/database.php';
require_once $base_path . '/includes/functions.php';

require_role('teacher');

$teacher_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Get teacher info
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'teacher'");
$stmt->execute([$teacher_id]);
$teacher = $stmt->fetch();

if (!$teacher) {
    redirect('dashboard.php');
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $name = clean_input($_POST['name'] ?? '');
    $email = clean_input($_POST['email'] ?? '');
    $phone = clean_input($_POST['phone'] ?? '');

    // Validate
    if (empty($name)) {
        $error = 'Name is required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address';
    } else {
        try {
            $update_stmt = $pdo->prepare("
                UPDATE users 
                SET name = ?, email = ?, phone = ?
                WHERE id = ? AND role = 'teacher'
            ");
            $update_stmt->execute([$name, $email, $phone, $teacher_id]);
            
            // Log activity
            $activity_stmt = $pdo->prepare("
                INSERT INTO activity_logs (user_id, action, description, created_at)
                VALUES (?, 'profile_updated', 'Updated profile information', NOW())
            ");
            $activity_stmt->execute([$teacher_id]);
            
            $message = 'Profile updated successfully';
            
            // Refresh teacher data
            $stmt->execute([$teacher_id]);
            $teacher = $stmt->fetch();
        } catch (PDOException $e) {
            $error = 'Error updating profile: ' . $e->getMessage();
            error_log($e->getMessage());
        }
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validate
    if (empty($current_password)) {
        $error = 'Current password is required';
    } elseif (empty($new_password)) {
        $error = 'New password is required';
    } elseif (strlen($new_password) < 6) {
        $error = 'Password must be at least 6 characters';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif (!password_verify($current_password, $teacher['password'])) {
        $error = 'Current password is incorrect';
    } else {
        try {
            $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
            $update_stmt = $pdo->prepare("
                UPDATE users 
                SET password = ?
                WHERE id = ? AND role = 'teacher'
            ");
            $update_stmt->execute([$hashed_password, $teacher_id]);
            
            // Log activity
            $activity_stmt = $pdo->prepare("
                INSERT INTO activity_logs (user_id, action, description, created_at)
                VALUES (?, 'password_changed', 'Changed password', NOW())
            ");
            $activity_stmt->execute([$teacher_id]);
            
            $message = 'Password changed successfully';
        } catch (PDOException $e) {
            $error = 'Error changing password: ' . $e->getMessage();
            error_log($e->getMessage());
        }
    }
}

$pageTitle = 'Teacher Profile';
require_once $base_path . '/includes/modern-layout-start.php';
?>

<div class="page-header">
    <h1 class="page-title"><i class="bi bi-person-circle"></i> Teacher Profile</h1>
    <p class="page-subtitle">View and manage your profile</p>
</div>

            <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle"></i> <?= htmlspecialchars($message) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="row">
                <!-- Profile Information -->
                <div class="col-md-6">
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-light">
                            <h5 class="mb-0"><i class="fas fa-user"></i> Profile Information</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="action" value="update_profile">

                                <div class="mb-3">
                                    <label class="form-label"><strong>Username</strong></label>
                                    <input type="text" class="form-control" value="<?= htmlspecialchars($teacher['username']) ?>" disabled>
                                    <small class="text-muted">Cannot be changed</small>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label"><strong>Full Name</strong></label>
                                    <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($teacher['name']) ?>" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label"><strong>Email</strong></label>
                                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($teacher['email']) ?>" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label"><strong>Phone</strong></label>
                                    <input type="tel" name="phone" class="form-control" value="<?= htmlspecialchars($teacher['phone'] ?? '') ?>">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label"><strong>Role</strong></label>
                                    <input type="text" class="form-control" value="Teacher" disabled>
                                    <small class="text-muted">Cannot be changed</small>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label"><strong>Status</strong></label>
                                    <input type="text" class="form-control" 
                                           value="<?= $teacher['status'] ? 'Active' : 'Inactive' ?>" disabled>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label"><strong>Member Since</strong></label>
                                    <input type="text" class="form-control" 
                                           value="<?= date('M d, Y', strtotime($teacher['created_at'] ?? 'now')) ?>" disabled>
                                </div>

                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Save Changes
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Change Password -->
                <div class="col-md-6">
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-light">
                            <h5 class="mb-0"><i class="fas fa-lock"></i> Change Password</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="action" value="change_password">

                                <div class="mb-3">
                                    <label class="form-label"><strong>Current Password</strong></label>
                                    <input type="password" name="current_password" class="form-control" required 
                                           placeholder="Enter your current password">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label"><strong>New Password</strong></label>
                                    <input type="password" name="new_password" class="form-control" required 
                                           placeholder="Enter new password (min 6 characters)">
                                    <small class="text-muted">Password must be at least 6 characters long</small>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label"><strong>Confirm New Password</strong></label>
                                    <input type="password" name="confirm_password" class="form-control" required 
                                           placeholder="Re-enter new password">
                                </div>

                                <button type="submit" class="btn btn-warning">
                                    <i class="fas fa-key"></i> Change Password
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="row">
                <div class="col-md-12">
                    <div class="card shadow-sm">
                        <div class="card-header bg-light">
                            <h5 class="mb-0"><i class="fas fa-link"></i> Quick Links</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3">
                                    <a href="dashboard.php" class="btn btn-outline-primary w-100">
                                        <i class="fas fa-home"></i> Dashboard
                                    </a>
                                </div>
                                <div class="col-md-3">
                                    <a href="students/index.php" class="btn btn-outline-primary w-100">
                                        <i class="fas fa-graduation-cap"></i> Students
                                    </a>
                                </div>
                                <div class="col-md-3">
                                    <a href="attendance/mark.php" class="btn btn-outline-primary w-100">
                                        <i class="fas fa-clipboard-check"></i> Mark Attendance
                                    </a>
                                </div>
                                <div class="col-md-3">
                                    <a href="reports/index.php" class="btn btn-outline-primary w-100">
                                        <i class="fas fa-file-chart-bar"></i> Reports
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

<?php require_once $base_path . '/includes/modern-layout-end.php'; ?>
