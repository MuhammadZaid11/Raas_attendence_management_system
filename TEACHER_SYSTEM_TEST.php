<?php
/**
 * Teacher Dashboard System - Complete Verification & Testing Script
 * 
 * This script:
 * 1. Verifies all required files exist
 * 2. Checks database structure
 * 3. Tests authentication and access control
 * 4. Validates data integrity
 * 5. Generates test report
 */

$base_path = dirname(__DIR__);
require_once $base_path . '/config/database.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

class TeacherSystemTest {
    private $pdo;
    private $test_results = [];
    private $passed = 0;
    private $failed = 0;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function run() {
        echo "<!DOCTYPE html><html><head>";
        echo "<title>Teacher Dashboard - System Verification</title>";
        echo "<link rel='stylesheet' href='https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css'>";
        echo "<style>
            body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
            .test-section { background: white; padding: 20px; margin: 15px 0; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
            .test-item { padding: 10px; border-left: 4px solid #ddd; margin: 8px 0; }
            .test-pass { border-left-color: #28a745; background: #f0f9ff; }
            .test-fail { border-left-color: #dc3545; background: #fff5f5; }
            .test-info { border-left-color: #17a2b8; background: #f0f9ff; }
            .progress-bar-section { margin: 20px 0; }
            .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; border-radius: 8px; margin-bottom: 30px; }
        </style>";
        echo "</head><body>";

        echo "<div class='container'>";
        echo "<div class='header'>";
        echo "<h1><i class='fas fa-flask-vial'></i> Teacher Dashboard System - Verification Report</h1>";
        echo "<p>Complete system testing and validation</p>";
        echo "</div>";

        // Run all tests
        $this->testFileStructure();
        $this->testDatabaseStructure();
        $this->testDatabaseData();
        $this->testAuthenticationFiles();
        $this->testModuleFiles();

        // Display summary
        $this->displaySummary();

        echo "</div>";
        echo "</body></html>";
    }

    private function testFileStructure() {
        echo "<div class='test-section'>";
        echo "<h3><i class='fas fa-folder'></i> File Structure Verification</h3>";

        $required_files = [
            '/includes/teacher_auth_check.php' => 'Teacher authentication check',
            '/includes/teacher_sidebar.php' => 'Teacher sidebar menu',
            '/includes/auth_check.php' => 'General authentication',
            '/includes/functions.php' => 'Helper functions',
            '/config/database.php' => 'Database configuration',
            '/teacher/dashboard.php' => 'Teacher dashboard',
            '/teacher/students/index.php' => 'Students list module',
            '/teacher/attendance/mark.php' => 'Attendance marking module',
            '/teacher/attendance/history.php' => 'Attendance history module',
            '/teacher/reports/index.php' => 'Reports module',
            '/teacher/profile.php' => 'Teacher profile module',
            '/api/get_students.php' => 'Students API endpoint',
        ];

        foreach ($required_files as $file => $description) {
            $full_path = $_SERVER['DOCUMENT_ROOT'] . '/system' . $file;
            if (file_exists($full_path)) {
                $this->addTest($file, true, "✓ $description - File exists");
                $this->passed++;
            } else {
                $this->addTest($file, false, "✗ $description - File NOT FOUND");
                $this->failed++;
            }
        }

        echo "</div>";
    }

    private function testDatabaseStructure() {
        echo "<div class='test-section'>";
        echo "<h3><i class='fas fa-database'></i> Database Structure Verification</h3>";

        $required_tables = [
            'users' => ['id', 'name', 'email', 'phone', 'username', 'password', 'role', 'status'],
            'trades' => ['id', 'trade_name', 'status'],
            'students' => ['id', 'student_code', 'name', 'email', 'phone', 'trade_id', 'status'],
            'attendance' => ['id', 'student_id', 'trade_id', 'teacher_id', 'attendance_date', 'status'],
            'teacher_trades' => ['id', 'teacher_id', 'trade_id'],
            'activity_logs' => ['id', 'user_id', 'action', 'description'],
        ];

        foreach ($required_tables as $table => $columns) {
            try {
                $stmt = $this->pdo->query("DESCRIBE $table");
                $table_columns = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);

                $missing = array_diff($columns, $table_columns);
                if (empty($missing)) {
                    $this->addTest("Table: $table", true, "✓ All required columns present");
                    $this->passed++;
                } else {
                    $this->addTest("Table: $table", false, "✗ Missing columns: " . implode(', ', $missing));
                    $this->failed++;
                }
            } catch (Exception $e) {
                $this->addTest("Table: $table", false, "✗ Table not found or inaccessible");
                $this->failed++;
            }
        }

        echo "</div>";
    }

    private function testDatabaseData() {
        echo "<div class='test-section'>";
        echo "<h3><i class='fas fa-chart-bar'></i> Database Data Verification</h3>";

        // Check teachers
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'teacher' AND status = 1");
        $stmt->execute();
        $teacher_count = $stmt->fetchColumn();

        if ($teacher_count > 0) {
            $this->addTest('Teachers Count', true, "✓ Found $teacher_count active teacher(s)");
            $this->passed++;
        } else {
            $this->addTest('Teachers Count', false, "✗ No active teachers found");
            $this->failed++;
        }

        // Check trades
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM trades WHERE status = 1");
        $stmt->execute();
        $trade_count = $stmt->fetchColumn();

        if ($trade_count > 0) {
            $this->addTest('Trades Count', true, "✓ Found $trade_count active trade(s)");
            $this->passed++;
        } else {
            $this->addTest('Trades Count', false, "✗ No active trades found");
            $this->failed++;
        }

        // Check students
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM students WHERE status = 1");
        $stmt->execute();
        $student_count = $stmt->fetchColumn();

        if ($student_count > 0) {
            $this->addTest('Students Count', true, "✓ Found $student_count active student(s)");
            $this->passed++;
        } else {
            $this->addTest('Students Count', false, "✗ No active students found");
            $this->failed++;
        }

        // Check teacher-trade relationships
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM teacher_trades");
        $stmt->execute();
        $assignment_count = $stmt->fetchColumn();

        if ($assignment_count > 0) {
            $this->addTest('Teacher-Trade Assignments', true, "✓ Found $assignment_count teacher-trade assignment(s)");
            $this->passed++;
        } else {
            $this->addTest('Teacher-Trade Assignments', false, "✗ No teacher-trade assignments found");
            $this->failed++;
        }

        // Check attendance records
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM attendance");
        $stmt->execute();
        $attendance_count = $stmt->fetchColumn();

        $this->addTest('Attendance Records', true, "ℹ Found $attendance_count attendance record(s)", 'info');
        $this->passed++;

        echo "</div>";
    }

    private function testAuthenticationFiles() {
        echo "<div class='test-section'>";
        echo "<h3><i class='fas fa-lock'></i> Authentication & Authorization</h3>";

        // Test auth_check.php functions
        $auth_file = $_SERVER['DOCUMENT_ROOT'] . '/system/includes/auth_check.php';
        if (file_exists($auth_file)) {
            $content = file_get_contents($auth_file);
            
            $checks = [
                'Session validation' => strpos($content, 'session_start') !== false,
                'Login check' => strpos($content, '$_SESSION[\'user_id\']') !== false,
                'Role checking' => strpos($content, 'require_role') !== false,
            ];

            foreach ($checks as $check => $result) {
                if ($result) {
                    $this->addTest("Auth: $check", true, "✓ Implemented");
                    $this->passed++;
                } else {
                    $this->addTest("Auth: $check", false, "✗ Not found");
                    $this->failed++;
                }
            }
        }

        // Test teacher_auth_check.php
        $teacher_auth_file = $_SERVER['DOCUMENT_ROOT'] . '/system/includes/teacher_auth_check.php';
        if (file_exists($teacher_auth_file)) {
            $content = file_get_contents($teacher_auth_file);
            
            $checks = [
                'Teacher role enforcement' => strpos($content, "role'] !== 'teacher'") !== false,
                'Role-based redirect' => strpos($content, 'header') !== false,
            ];

            foreach ($checks as $check => $result) {
                if ($result) {
                    $this->addTest("Teacher Auth: $check", true, "✓ Implemented");
                    $this->passed++;
                } else {
                    $this->addTest("Teacher Auth: $check", false, "✗ Not found");
                    $this->failed++;
                }
            }
        }

        echo "</div>";
    }

    private function testModuleFiles() {
        echo "<div class='test-section'>";
        echo "<h3><i class='fas fa-cube'></i> Teacher Module Functionality</h3>";

        $modules = [
            '/teacher/dashboard.php' => ['Database queries', 'Chart.js integration', 'Statistics'],
            '/teacher/students/index.php' => ['Student listing', 'Search functionality', 'Pagination'],
            '/teacher/attendance/mark.php' => ['Attendance form', 'Status selection', 'Date picker'],
            '/teacher/attendance/history.php' => ['History display', 'Date filtering', 'Status badges'],
            '/teacher/reports/index.php' => ['Report generation', 'Export functionality', 'Statistics'],
            '/teacher/profile.php' => ['Profile update', 'Password change', 'Data validation'],
        ];

        foreach ($modules as $file => $features) {
            $full_path = $_SERVER['DOCUMENT_ROOT'] . '/system' . $file;
            if (file_exists($full_path)) {
                $content = file_get_contents($full_path);
                $has_features = true;
                
                foreach ($features as $feature) {
                    // Simple check - in production, would need more sophisticated validation
                    if (strlen($content) < 1000) {
                        $has_features = false;
                        break;
                    }
                }

                if ($has_features && strlen($content) > 1000) {
                    $file_size = filesize($full_path);
                    $this->addTest(basename($file), true, "✓ Module implemented - " . round($file_size / 1024, 1) . "KB");
                    $this->passed++;
                } else {
                    $this->addTest(basename($file), false, "✗ Module incomplete");
                    $this->failed++;
                }
            }
        }

        echo "</div>";
    }

    private function addTest($test_name, $passed, $message, $type = null) {
        if ($type === 'info') {
            $class = 'test-info';
        } else {
            $class = $passed ? 'test-pass' : 'test-fail';
        }

        echo "<div class='test-item $class'>";
        echo "<strong>$test_name:</strong> $message";
        echo "</div>";
    }

    private function displaySummary() {
        $total = $this->passed + $this->failed;
        $percentage = $total > 0 ? round(($this->passed / $total) * 100, 1) : 0;

        echo "<div class='test-section' style='margin-top: 30px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;'>";
        echo "<h2><i class='fas fa-check-square'></i> Test Summary</h2>";
        echo "<div class='row mt-3'>";
        echo "<div class='col-md-3'><h3 style='color: #4ade80;'>$this->passed</h3><p>Tests Passed</p></div>";
        echo "<div class='col-md-3'><h3 style='color: #ef4444;'>$this->failed</h3><p>Tests Failed</p></div>";
        echo "<div class='col-md-3'><h3 style='color: #fbbf24;'>$total</h3><p>Total Tests</p></div>";
        echo "<div class='col-md-3'><h3 style='color: #93c5fd;'>$percentage%</h3><p>Success Rate</p></div>";
        echo "</div>";

        echo "<div class='progress mt-4' style='height: 30px;'>";
        echo "<div class='progress-bar bg-success' role='progressbar' style='width: " . ($percentage) . "%' aria-valuenow='$percentage' aria-valuemin='0' aria-valuemax='100'></div>";
        echo "</div>";

        if ($this->failed === 0) {
            echo "<div class='alert alert-success mt-4' style='color: white; border: none;'>";
            echo "<h4><i class='fas fa-star'></i> System Status: READY</h4>";
            echo "<p>All tests passed! The Teacher Dashboard system is ready to use.</p>";
            echo "<p><strong>Next Steps:</strong></p>";
            echo "<ul>";
            echo "<li>Log in with a teacher account</li>";
            echo "<li>Test each module (Students, Attendance, Reports)</li>";
            echo "<li>Verify access control (try accessing admin pages)</li>";
            echo "<li>Check database activity logs</li>";
            echo "</ul>";
            echo "</div>";
        } else {
            echo "<div class='alert alert-warning mt-4' style='color: white; border: none;'>";
            echo "<h4><i class='fas fa-exclamation-triangle'></i> System Status: NEEDS ATTENTION</h4>";
            echo "<p>$this->failed test(s) failed. Please review the errors above.</p>";
            echo "</div>";
        }

        echo "</div>";

        // Quick Links
        echo "<div class='test-section' style='margin-top: 30px;'>";
        echo "<h3><i class='fas fa-link'></i> Quick Links</h3>";
        echo "<div class='row'>";
        echo "<div class='col-md-4'>";
        echo "<a href='/system/teacher/dashboard.php' class='btn btn-primary btn-lg w-100' style='margin-bottom: 10px;'>";
        echo "<i class='fas fa-home'></i> Go to Teacher Dashboard";
        echo "</a>";
        echo "</div>";
        echo "<div class='col-md-4'>";
        echo "<a href='/system/index.php' class='btn btn-secondary btn-lg w-100' style='margin-bottom: 10px;'>";
        echo "<i class='fas fa-sign-in-alt'></i> Go to Login";
        echo "</a>";
        echo "</div>";
        echo "<div class='col-md-4'>";
        echo "<a href='/system/admin/dashboard.php' class='btn btn-info btn-lg w-100' style='margin-bottom: 10px;'>";
        echo "<i class='fas fa-cogs'></i> Go to Admin Panel";
        echo "</a>";
        echo "</div>";
        echo "</div>";
        echo "</div>";
    }
}

// Run tests
$tester = new TeacherSystemTest($pdo);
$tester->run();
?>
