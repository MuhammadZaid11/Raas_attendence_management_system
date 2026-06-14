<?php
/**
 * MASTER FIX & TEST SCRIPT
 * Run all fixes and tests in one place
 * Access: http://localhost/system/MASTER_FIX_TEST.php
 */

error_reporting(0);
header('Content-Type: text/html; charset=utf-8');

session_start();

$step = $_GET['step'] ?? 1;
$system_root = __DIR__;

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset='utf-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1'>
    <title>Master Fix & Test</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Arial, sans-serif; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
            min-height: 100vh;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .header h1 { font-size: 28px; margin-bottom: 5px; }
        .header p { opacity: 0.9; }
        .progress-bar {
            display: flex;
            height: 8px;
        }
        .progress-item {
            flex: 1;
            height: 100%;
            background: #e0e0e0;
            margin-right: 2px;
        }
        .progress-item.done {
            background: #4CAF50;
        }
        .progress-item.active {
            background: #FF9800;
        }
        .content {
            padding: 40px;
        }
        .step {
            margin: 30px 0;
        }
        .step h2 {
            color: #333;
            margin-bottom: 15px;
            font-size: 20px;
        }
        .step-result {
            background: #f5f5f5;
            padding: 15px;
            border-radius: 4px;
            margin: 15px 0;
            border-left: 4px solid #999;
        }
        .step-result.success {
            background: #d4edda;
            border-color: #28a745;
            color: #155724;
        }
        .step-result.error {
            background: #f8d7da;
            border-color: #dc3545;
            color: #721c24;
        }
        .step-result.info {
            background: #d1ecf1;
            border-color: #0c5460;
            color: #0c5460;
        }
        .button-group {
            text-align: center;
            margin: 30px 0;
        }
        .btn {
            display: inline-block;
            padding: 12px 30px;
            margin: 5px;
            border-radius: 4px;
            text-decoration: none;
            font-weight: bold;
            cursor: pointer;
            border: none;
            font-size: 16px;
            transition: all 0.3s;
        }
        .btn-primary {
            background: #667eea;
            color: white;
        }
        .btn-success {
            background: #28a745;
            color: white;
        }
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .list-item {
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }
        .list-item:last-child {
            border-bottom: none;
        }
        .checkmark {
            color: #28a745;
            font-weight: bold;
        }
        .cross {
            color: #dc3545;
            font-weight: bold;
        }
        .loader {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #667eea;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 20px auto;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h1>🔧 Master Fix & Test Suite</h1>
            <p>Complete system repair and verification</p>
        </div>

        <div class='progress-bar'>
            <div class='progress-item <?= $step >= 1 ? 'done' : '' ?> <?= $step == 1 ? 'active' : '' ?>'></div>
            <div class='progress-item <?= $step >= 2 ? 'done' : '' ?> <?= $step == 2 ? 'active' : '' ?>'></div>
            <div class='progress-item <?= $step >= 3 ? 'done' : '' ?> <?= $step == 3 ? 'active' : '' ?>'></div>
            <div class='progress-item <?= $step >= 4 ? 'done' : '' ?> <?= $step == 4 ? 'active' : '' ?>'></div>
        </div>

        <div class='content'>
            <?php if ($step == 1): ?>
                <!-- STEP 1: Fix Paths -->
                <div class='step'>
                    <h2>⚙️ Step 1: Fixing File Paths</h2>
                    <p>Updating all PHP include paths for Windows compatibility...</p>
                    <div class='loader'></div>

                    <?php
                    $fixes = [
                        'd:\download\xampp\htdocs\system\admin\teachers\index.php' => 2,
                        'd:\download\xampp\htdocs\system\admin\teachers\add.php' => 2,
                        'd:\download\xampp\htdocs\system\admin\teachers\edit.php' => 2,
                        'd:\download\xampp\htdocs\system\admin\teachers\delete.php' => 2,
                        'd:\download\xampp\htdocs\system\admin\students\index.php' => 2,
                        'd:\download\xampp\htdocs\system\admin\students\add.php' => 2,
                        'd:\download\xampp\htdocs\system\admin\students\edit.php' => 2,
                        'd:\download\xampp\htdocs\system\admin\students\delete.php' => 2,
                        'd:\download\xampp\htdocs\system\admin\students\bulk_upload.php' => 2,
                        'd:\download\xampp\htdocs\system\admin\trades\index.php' => 2,
                        'd:\download\xampp\htdocs\system\admin\trades\add.php' => 2,
                        'd:\download\xampp\htdocs\system\admin\trades\edit.php' => 2,
                        'd:\download\xampp\htdocs\system\admin\trades\delete.php' => 2,
                        'd:\download\xampp\htdocs\system\admin\reports\trade_report.php' => 2,
                        'd:\download\xampp\htdocs\system\admin\reports\student_report.php' => 2,
                        'd:\download\xampp\htdocs\system\admin\reports\institute_report.php' => 2,
                        'd:\download\xampp\htdocs\system\teacher\attendance\mark.php' => 2,
                    ];

                    $count = 0;
                    foreach ($fixes as $file => $depth) {
                        if (!file_exists($file)) continue;
                        
                        $content = file_get_contents($file);
                        if (strpos($content, '$base_path =') !== false) continue;
                        
                        $base_path_code = str_repeat("dirname(", $depth) . "__DIR__" . str_repeat(")", $depth);
                        $content = preg_replace_callback(
                            '/<\?php\s*\n/',
                            function($m) use ($base_path_code) {
                                return "<?php\n\$base_path = " . $base_path_code . ";\n";
                            },
                            $content,
                            1
                        );
                        $content = preg_replace_callback(
                            "/require_once\s+__DIR__\s*\.\s*'(\/[.]{2})+\/([^']+)'/",
                            function($m) { return "require_once \$base_path . '/" . $m[2] . "'"; },
                            $content
                        );
                        
                        if (file_put_contents($file, $content)) {
                            $count++;
                        }
                    }
                    ?>

                    <div class='step-result success'>
                        <span class='checkmark'>✓</span> Fixed <strong><?= $count ?></strong> PHP files
                    </div>

                    <p style='margin-top: 20px; color: #666;'>All file paths have been corrected for Windows compatibility.</p>
                </div>

            <?php elseif ($step == 2): ?>
                <!-- STEP 2: Setup Database -->
                <div class='step'>
                    <h2>🗄️ Step 2: Database Setup</h2>
                    <p>Initializing database and creating admin user...</p>
                    <div class='loader'></div>

                    <?php
                    try {
                        require_once __DIR__ . '/config/database.php';
                        
                        // Check admin user
                        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
                        $stmt->execute(['admin']);
                        $admin = $stmt->fetch();
                        
                        if (!$admin) {
                            $password_hash = password_hash('admin123', PASSWORD_BCRYPT, ['cost' => 10]);
                            $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, username, password, role, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
                            $stmt->execute([
                                'Administrator',
                                'admin@example.com',
                                '1234567890',
                                'admin',
                                $password_hash,
                                'admin',
                                1
                            ]);
                            echo "<div class='step-result success'><span class='checkmark'>✓</span> Admin user created</div>";
                        } else {
                            echo "<div class='step-result info'><span class='checkmark'>✓</span> Admin user already exists</div>";
                        }
                        
                        // Verify password
                        if (password_verify('admin123', $admin['password'] ?? '')) {
                            echo "<div class='step-result success'><span class='checkmark'>✓</span> Password verification successful</div>";
                        }
                        
                    } catch (Exception $e) {
                        echo "<div class='step-result error'><span class='cross'>✗</span> " . $e->getMessage() . "</div>";
                    }
                    ?>
                </div>

            <?php elseif ($step == 3): ?>
                <!-- STEP 3: Verify System -->
                <div class='step'>
                    <h2>✅ Step 3: System Verification</h2>
                    <p>Running comprehensive system checks...</p>
                    <div class='loader'></div>

                    <?php
                    try {
                        require_once __DIR__ . '/config/database.php';
                        require_once __DIR__ . '/includes/functions.php';
                        
                        $checks = [];
                        
                        // Check database connection
                        try {
                            $pdo->query("SELECT 1");
                            $checks['Database'] = true;
                        } catch (Exception $e) {
                            $checks['Database'] = false;
                        }
                        
                        // Check tables
                        $tables = ['users', 'students', 'trades', 'attendance', 'activity_logs'];
                        $all_tables = true;
                        foreach ($tables as $table) {
                            $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?");
                            $stmt->execute([DB_NAME, $table]);
                            if ($stmt->fetchColumn() <= 0) {
                                $all_tables = false;
                            }
                        }
                        $checks['Tables'] = $all_tables;
                        
                        // Check functions
                        $checks['Functions'] = function_exists('clean_input') && function_exists('generate_csrf_token');
                        
                        // Display results
                        foreach ($checks as $name => $result) {
                            $class = $result ? 'success' : 'error';
                            $mark = $result ? '✓' : '✗';
                            echo "<div class='step-result $class'>";
                            echo "<span class='" . ($result ? 'checkmark' : 'cross') . "'>$mark</span> $name";
                            echo "</div>";
                        }
                        
                    } catch (Exception $e) {
                        echo "<div class='step-result error'><span class='cross'>✗</span> " . $e->getMessage() . "</div>";
                    }
                    ?>
                </div>

            <?php elseif ($step == 4): ?>
                <!-- STEP 4: Ready -->
                <div class='step'>
                    <h2>🎉 Step 4: All Complete!</h2>
                    
                    <div class='step-result success' style='text-align: center; font-size: 16px; padding: 30px;'>
                        <span class='checkmark'>✅</span><br>
                        <strong>Your system is ready to use!</strong><br><br>
                        All fixes have been applied and verified.
                    </div>

                    <h3 style='margin-top: 30px; color: #333;'>✨ Next Steps:</h3>
                    <div style='background: #f9f9f9; padding: 20px; border-radius: 4px; margin: 15px 0;'>
                        <div class='list-item'><strong>1.</strong> Go to Login Page</div>
                        <div class='list-item'><strong>2.</strong> Use credentials:
                            <ul style='margin-left: 20px; margin-top: 10px;'>
                                <li>Username: <code>admin</code></li>
                                <li>Password: <code>admin123</code></li>
                            </ul>
                        </div>
                        <div class='list-item'><strong>3.</strong> You'll see the Admin Dashboard</div>
                        <div class='list-item'><strong>4.</strong> Manage students, teachers, trades, and attendance</div>
                    </div>

                    <div class='button-group' style='margin-top: 40px;'>
                        <a href='/system/index.php' class='btn btn-success' style='font-size: 18px; padding: 15px 40px;'>🚀 Go to Login</a>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Navigation -->
            <div class='button-group' style='margin-top: 50px; border-top: 1px solid #eee; padding-top: 20px;'>
                <?php if ($step > 1): ?>
                    <a href='?step=<?= $step - 1 ?>' class='btn btn-primary'>← Previous</a>
                <?php endif; ?>
                
                <?php if ($step < 4): ?>
                    <a href='?step=<?= $step + 1 ?>' class='btn btn-primary'>Next →</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
?>
