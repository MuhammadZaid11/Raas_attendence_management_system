<?php
/**
 * COMPREHENSIVE SYSTEM TEST
 * End-to-End Testing Suite
 */

error_reporting(0);
header('Content-Type: text/html; charset=utf-8');

session_start();

$tests = [];
$errors = [];

// HTML Header
echo "<!DOCTYPE html>";
echo "<html>";
echo "<head>";
echo "<meta charset='utf-8'>";
echo "<meta name='viewport' content='width=device-width, initial-scale=1'>";
echo "<title>System Test Report</title>";
echo "<style>";
echo "* { margin: 0; padding: 0; box-sizing: border-box; }";
echo "body { font-family: 'Segoe UI', Arial, sans-serif; background: #f5f5f5; padding: 20px; }";
echo ".container { max-width: 1000px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }";
echo "h1 { color: #333; margin-bottom: 30px; text-align: center; }";
echo "h2 { color: #0066cc; margin-top: 30px; margin-bottom: 15px; border-bottom: 2px solid #0066cc; padding-bottom: 10px; }";
echo ".test-item { padding: 12px; margin: 8px 0; border-radius: 4px; border-left: 4px solid; }";
echo ".pass { background: #d4edda; border-color: #28a745; color: #155724; }";
echo ".fail { background: #f8d7da; border-color: #dc3545; color: #721c24; }";
echo ".info { background: #d1ecf1; border-color: #0c5460; color: #0c5460; }";
echo ".summary { background: #f8f9fa; padding: 20px; border-radius: 4px; margin: 20px 0; }";
echo ".summary h3 { color: #333; margin-bottom: 10px; }";
echo ".summary-row { display: flex; justify-content: space-around; margin: 10px 0; }";
echo ".stat { padding: 10px; text-align: center; }";
echo ".stat-value { font-size: 24px; font-weight: bold; }";
echo ".stat-label { color: #666; }";
echo ".button-group { text-align: center; margin: 30px 0; }";
echo ".btn { display: inline-block; padding: 12px 24px; margin: 5px; border-radius: 4px; text-decoration: none; font-weight: bold; cursor: pointer; border: none; }";
echo ".btn-success { background: #28a745; color: white; }";
echo ".btn-primary { background: #0066cc; color: white; }";
echo ".btn-danger { background: #dc3545; color: white; }";
echo ".btn:hover { opacity: 0.9; }";
echo ".footer { text-align: center; color: #666; margin-top: 30px; font-size: 12px; }";
echo "</style>";
echo "</head>";
echo "<body>";
echo "<div class='container'>";
echo "<h1>🔬 System End-to-End Test Report</h1>";

// ============================================================
// TEST 1: PHP Configuration
// ============================================================
echo "<h2>1️⃣ PHP Configuration</h2>";

$test_name = "PHP Version";
if (phpversion()) {
    echo "<div class='test-item pass'>✓ $test_name: " . phpversion() . "</div>";
    $tests[$test_name] = true;
} else {
    echo "<div class='test-item fail'>✗ $test_name: Not available</div>";
    $tests[$test_name] = false;
    $errors[] = "PHP version not available";
}

// ============================================================
// TEST 2: File System
// ============================================================
echo "<h2>2️⃣ File System</h2>";

$critical_files = [
    'config/database.php',
    'includes/auth_check.php',
    'includes/functions.php',
    'auth/login.php',
    'admin/dashboard.php',
    'teacher/dashboard.php',
];

foreach ($critical_files as $file) {
    $full_path = __DIR__ . '/' . $file;
    if (file_exists($full_path)) {
        echo "<div class='test-item pass'>✓ File exists: $file</div>";
        $tests["File: $file"] = true;
    } else {
        echo "<div class='test-item fail'>✗ File missing: $file</div>";
        $tests["File: $file"] = false;
        $errors[] = "Missing file: $file";
    }
}

// ============================================================
// TEST 3: Database Connection
// ============================================================
echo "<h2>3️⃣ Database Connection</h2>";

try {
    require_once __DIR__ . '/config/database.php';
    
    // Test connection
    $result = $pdo->query("SELECT 1");
    echo "<div class='test-item pass'>✓ Database connected successfully</div>";
    $tests["Database Connection"] = true;
    
    // Check if tables exist
    $tables = ['users', 'students', 'trades', 'attendance', 'activity_logs'];
    
    foreach ($tables as $table) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?");
        $stmt->execute([DB_NAME, $table]);
        if ($stmt->fetchColumn() > 0) {
            $count = $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
            echo "<div class='test-item pass'>✓ Table '$table' exists ($count records)</div>";
            $tests["Table: $table"] = true;
        } else {
            echo "<div class='test-item fail'>✗ Table '$table' missing</div>";
            $tests["Table: $table"] = false;
            $errors[] = "Missing table: $table";
        }
    }
    
} catch (Exception $e) {
    echo "<div class='test-item fail'>✗ Database Error: " . $e->getMessage() . "</div>";
    $tests["Database Connection"] = false;
    $errors[] = "Database connection failed: " . $e->getMessage();
}

// ============================================================
// TEST 4: Admin User
// ============================================================
echo "<h2>4️⃣ Admin User</h2>";

try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND role = ?");
    $stmt->execute(['admin', 'admin']);
    $admin = $stmt->fetch();
    
    if ($admin) {
        echo "<div class='test-item pass'>✓ Admin user exists</div>";
        echo "<div class='test-item info'>   ID: " . $admin['id'] . "</div>";
        echo "<div class='test-item info'>   Name: " . $admin['name'] . "</div>";
        echo "<div class='test-item info'>   Email: " . $admin['email'] . "</div>";
        echo "<div class='test-item info'>   Status: " . ($admin['status'] ? 'Active' : 'Inactive') . "</div>";
        
        $tests["Admin User Exists"] = true;
        
        // Test password
        if (password_verify('admin123', $admin['password'])) {
            echo "<div class='test-item pass'>✓ Default password 'admin123' verified</div>";
            $tests["Password Verification"] = true;
        } else {
            echo "<div class='test-item fail'>✗ Password verification failed for 'admin123'</div>";
            $tests["Password Verification"] = false;
            $errors[] = "Default password doesn't match";
        }
    } else {
        echo "<div class='test-item fail'>✗ Admin user not found</div>";
        $tests["Admin User Exists"] = false;
        $errors[] = "Admin user missing";
    }
} catch (Exception $e) {
    echo "<div class='test-item fail'>✗ Error checking admin: " . $e->getMessage() . "</div>";
    $tests["Admin User Exists"] = false;
}

// ============================================================
// TEST 5: File Paths
// ============================================================
echo "<h2>5️⃣ File Path Configuration</h2>";

// Test admin/dashboard.php
$dashboard_file = __DIR__ . '/admin/dashboard.php';
if (file_exists($dashboard_file)) {
    $content = file_get_contents($dashboard_file);
    if (strpos($content, '$base_path =') !== false) {
        echo "<div class='test-item pass'>✓ admin/dashboard.php has correct path configuration</div>";
        $tests["Dashboard Path Config"] = true;
    } else {
        echo "<div class='test-item fail'>✗ admin/dashboard.php missing path configuration</div>";
        $tests["Dashboard Path Config"] = false;
        $errors[] = "Dashboard path configuration incorrect";
    }
}

// ============================================================
// TEST 6: Session Handling
// ============================================================
echo "<h2>6️⃣ Session Handling</h2>";

if (session_status() === PHP_SESSION_ACTIVE) {
    echo "<div class='test-item pass'>✓ Session started successfully</div>";
    $tests["Session"] = true;
} else {
    echo "<div class='test-item fail'>✗ Session not active</div>";
    $tests["Session"] = false;
    $errors[] = "Session handling failed";
}

// ============================================================
// TEST 7: Required Functions
// ============================================================
echo "<h2>7️⃣ Required Functions</h2>";

require_once __DIR__ . '/includes/functions.php';

$functions = ['clean_input', 'redirect', 'generate_csrf_token', 'verify_csrf_token', 'log_activity', 'set_flash_message', 'display_flash_message'];

foreach ($functions as $func) {
    if (function_exists($func)) {
        echo "<div class='test-item pass'>✓ Function '$func' exists</div>";
        $tests["Function: $func"] = true;
    } else {
        echo "<div class='test-item fail'>✗ Function '$func' missing</div>";
        $tests["Function: $func"] = false;
        $errors[] = "Missing function: $func";
    }
}

// ============================================================
// Summary
// ============================================================
$passed = count(array_filter($tests));
$total = count($tests);
$percentage = $total > 0 ? round(($passed / $total) * 100) : 0;
$status = $percentage >= 90 ? '✅ PASSED' : ($percentage >= 70 ? '⚠️ WARNING' : '❌ FAILED');

echo "<div class='summary'>";
echo "<h3>📊 Test Summary: $status</h3>";
echo "<div class='summary-row'>";
echo "<div class='stat'><div class='stat-value'>$passed/$total</div><div class='stat-label'>Tests Passed</div></div>";
echo "<div class='stat'><div class='stat-value'>$percentage%</div><div class='stat-label'>Success Rate</div></div>";
echo "</div>";
echo "</div>";

if (!empty($errors)) {
    echo "<h2>⚠️ Issues Found</h2>";
    foreach ($errors as $error) {
        echo "<div class='test-item fail'>• $error</div>";
    }
}

// ============================================================
// Next Steps
// ============================================================
echo "<h2>📋 Next Steps</h2>";

if ($percentage >= 90) {
    echo "<div class='test-item pass'>✓ Your system is ready to use!</div>";
    echo "<div class='button-group'>";
    echo "<a href='/system/index.php' class='btn btn-success' style='font-size: 16px;'>🚀 Go to Login Page</a>";
    echo "</div>";
} else if ($percentage >= 70) {
    echo "<div class='test-item info'>⚠️ Some issues found. Please run fixes:</div>";
    echo "<div class='button-group'>";
    echo "<a href='/system/FINAL_FIX.php' class='btn btn-primary'>Run FINAL_FIX.php</a>";
    echo "<a href='/system/setup.php' class='btn btn-primary'>Run setup.php</a>";
    echo "<a href='/system/test_login.php' class='btn btn-primary'>Run test_login.php</a>";
    echo "</div>";
} else {
    echo "<div class='test-item fail'>❌ Critical issues detected. Please fix before using:</div>";
    echo "<div class='button-group'>";
    echo "<a href='/system/FINAL_FIX.php' class='btn btn-danger'>⚠️ Run Emergency Fix</a>";
    echo "</div>";
}

echo "<div class='footer'>";
echo "<p>Test completed at: " . date('Y-m-d H:i:s') . "</p>";
echo "<p>PHP Version: " . phpversion() . "</p>";
echo "</div>";

echo "</div>";
echo "</body>";
echo "</html>";
?>
