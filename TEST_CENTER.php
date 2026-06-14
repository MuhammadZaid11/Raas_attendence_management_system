<?php
/**
 * TEST & FIX INDEX PAGE
 * Overview of all available test and fix scripts
 */
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset='utf-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1'>
    <title>AMS - System Test & Fix Center</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        .header {
            text-align: center;
            color: white;
            margin-bottom: 50px;
        }
        .header h1 {
            font-size: 48px;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
        .header p {
            font-size: 18px;
            opacity: 0.9;
        }
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        .card {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.3);
        }
        .card-icon {
            font-size: 48px;
            margin-bottom: 15px;
        }
        .card-title {
            font-size: 22px;
            font-weight: bold;
            color: #333;
            margin-bottom: 10px;
        }
        .card-subtitle {
            color: #666;
            margin-bottom: 15px;
        }
        .card-description {
            color: #777;
            font-size: 14px;
            margin-bottom: 20px;
            flex-grow: 1;
        }
        .card-list {
            list-style: none;
            margin: 15px 0;
            font-size: 13px;
        }
        .card-list li {
            padding: 5px 0;
            color: #666;
            border-bottom: 1px solid #eee;
        }
        .card-list li:before {
            content: '✓ ';
            color: #4CAF50;
            font-weight: bold;
            margin-right: 5px;
        }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-weight: bold;
            text-align: center;
            transition: all 0.3s;
            cursor: pointer;
            border: none;
            margin-top: auto;
        }
        .btn:hover {
            opacity: 0.9;
            transform: scale(1.02);
        }
        .featured {
            grid-column: span 2;
        }
        .featured .btn {
            font-size: 16px;
            padding: 15px 30px;
        }
        .status {
            background: #d4edda;
            border: 2px solid #28a745;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 30px;
            text-align: center;
            color: #155724;
        }
        .status h2 {
            margin-bottom: 10px;
        }
        .footer {
            text-align: center;
            color: white;
            opacity: 0.8;
            margin-top: 40px;
            font-size: 14px;
        }
        .tag {
            display: inline-block;
            background: #e0e0e0;
            color: #333;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            margin-right: 5px;
            margin-bottom: 10px;
        }
        .tag.recommended {
            background: #FFC107;
            color: #333;
        }
        .tag.essential {
            background: #FF5722;
            color: white;
        }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h1>🔬 AMS Test & Fix Center</h1>
            <p>Complete System Verification & Repair Tools</p>
        </div>

        <div class='status'>
            <h2>✅ System Status: Ready for Testing</h2>
            <p>All fix scripts prepared. Run automated tests to verify your system.</p>
        </div>

        <div class='grid'>
            <!-- Featured: Master Fix Test -->
            <div class='card featured'>
                <div class='card-icon'>⚡</div>
                <div class='card-title'>Master Fix & Test</div>
                <div class='card-subtitle'>Complete Automated Solution</div>
                <span class='tag recommended'>RECOMMENDED</span>
                <div class='card-description'>
                    All-in-one solution that fixes file paths, initializes database, and runs complete system verification in 4 easy steps.
                </div>
                <ul class='card-list'>
                    <li>Fix 15+ file paths</li>
                    <li>Setup admin user</li>
                    <li>Verify all components</li>
                    <li>Ready to login</li>
                </ul>
                <a href='/system/MASTER_FIX_TEST.php' class='btn'>🚀 Start Now (2-3 min)</a>
            </div>

            <!-- System Test -->
            <div class='card'>
                <div class='card-icon'>✅</div>
                <div class='card-title'>System Test</div>
                <div class='card-subtitle'>Detailed Verification</div>
                <span class='tag essential'>ESSENTIAL</span>
                <div class='card-description'>
                    Comprehensive test of all system components with detailed results showing what's working and what needs fixing.
                </div>
                <ul class='card-list'>
                    <li>PHP configuration</li>
                    <li>File system check</li>
                    <li>Database status</li>
                    <li>User setup</li>
                </ul>
                <a href='/system/SYSTEM_TEST.php' class='btn'>Run Tests (1-2 min)</a>
            </div>

            <!-- Setup Database -->
            <div class='card'>
                <div class='card-icon'>🗄️</div>
                <div class='card-title'>Database Setup</div>
                <div class='card-subtitle'>Initialize System</div>
                <div class='card-description'>
                    Creates database schema and admin user. Run if database errors occur or admin user is missing.
                </div>
                <ul class='card-list'>
                    <li>Create tables</li>
                    <li>Setup admin user</li>
                    <li>Initialize schema</li>
                </ul>
                <a href='/system/setup.php' class='btn'>Setup Now</a>
            </div>

            <!-- Fix Paths -->
            <div class='card'>
                <div class='card-icon'>🔧</div>
                <div class='card-title'>Fix File Paths</div>
                <div class='card-subtitle'>Windows Compatibility</div>
                <div class='card-description'>
                    Fixes PHP include path issues for Windows systems. Run if you see "file not found" errors.
                </div>
                <ul class='card-list'>
                    <li>Fix 15+ files</li>
                    <li>Correct paths</li>
                    <li>Windows compatible</li>
                </ul>
                <a href='/system/FINAL_FIX.php' class='btn'>Fix Now</a>
            </div>

            <!-- Test Login -->
            <div class='card'>
                <div class='card-icon'>🔐</div>
                <div class='card-title'>Login Test</div>
                <div class='card-subtitle'>Verify Authentication</div>
                <div class='card-description'>
                    Tests login system, database connection, and password verification in detail.
                </div>
                <ul class='card-list'>
                    <li>Database connection</li>
                    <li>User lookup</li>
                    <li>Password verify</li>
                </ul>
                <a href='/system/test_login.php' class='btn'>Test Login</a>
            </div>

            <!-- Batch Fix -->
            <div class='card'>
                <div class='card-icon'>⚙️</div>
                <div class='card-title'>Batch Path Fix</div>
                <div class='card-subtitle'>Bulk Fix Script</div>
                <div class='card-description'>
                    Alternative path fixing script that processes all PHP files in batch mode.
                </div>
                <ul class='card-list'>
                    <li>Process all files</li>
                    <li>Automatic detection</li>
                    <li>Progress display</li>
                </ul>
                <a href='/system/batch_fix_paths.php' class='btn'>Fix All Files</a>
            </div>

            <!-- Documentation -->
            <div class='card'>
                <div class='card-icon'>📚</div>
                <div class='card-title'>Documentation</div>
                <div class='card-subtitle'>Read Guides</div>
                <div class='card-description'>
                    Complete guides and documentation for testing, fixing, and troubleshooting your system.
                </div>
                <ul class='card-list'>
                    <li>Testing guide</li>
                    <li>Troubleshooting</li>
                    <li>Fix explanations</li>
                </ul>
                <a href='#docs' class='btn'>View Guides</a>
            </div>

            <!-- Quick Reference -->
            <div class='card'>
                <div class='card-icon'>⚡</div>
                <div class='card-title'>Quick Reference</div>
                <div class='card-subtitle'>Cheat Sheet</div>
                <div class='card-description'>
                    Quick links and credentials for fast access to login and testing.
                </div>
                <ul class='card-list'>
                    <li>Login credentials</li>
                    <li>Common URLs</li>
                    <li>Default settings</li>
                </ul>
                <a href='#quick' class='btn'>View Reference</a>
            </div>
        </div>

        <!-- Quick Reference Section -->
        <div id='quick' style='background: white; padding: 30px; border-radius: 12px; margin: 30px 0;'>
            <h2 style='color: #333; margin-bottom: 20px;'>⚡ Quick Reference</h2>
            <div style='display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;'>
                <div>
                    <h3 style='color: #667eea; margin-bottom: 10px;'>📍 Key URLs</h3>
                    <ul style='list-style: none; color: #666;'>
                        <li><strong>Login:</strong> <code>/system/</code></li>
                        <li><strong>Dashboard:</strong> <code>/system/admin/dashboard.php</code></li>
                        <li><strong>Test Center:</strong> <code>/system/</code> (this page)</li>
                    </ul>
                </div>
                <div>
                    <h3 style='color: #667eea; margin-bottom: 10px;'>🔐 Default Credentials</h3>
                    <ul style='list-style: none; color: #666;'>
                        <li><strong>Username:</strong> <code>admin</code></li>
                        <li><strong>Password:</strong> <code>admin123</code></li>
                        <li><strong>Role:</strong> Administrator</li>
                    </ul>
                </div>
                <div>
                    <h3 style='color: #667eea; margin-bottom: 10px;'>✅ Database Info</h3>
                    <ul style='list-style: none; color: #666;'>
                        <li><strong>Name:</strong> attendance_system</li>
                        <li><strong>Host:</strong> localhost</li>
                        <li><strong>User:</strong> root</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Documentation Section -->
        <div id='docs' style='background: white; padding: 30px; border-radius: 12px; margin: 30px 0;'>
            <h2 style='color: #333; margin-bottom: 20px;'>📚 Documentation</h2>
            <div style='display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;'>
                <a href='/system/TESTING_GUIDE.md' style='padding: 15px; background: #f5f5f5; border-radius: 6px; text-decoration: none; color: #333; border-left: 4px solid #667eea;'>
                    <strong>Testing Guide</strong><br>
                    <small>Complete testing steps</small>
                </a>
                <a href='/system/TEST_SUMMARY.md' style='padding: 15px; background: #f5f5f5; border-radius: 6px; text-decoration: none; color: #333; border-left: 4px solid #764ba2;'>
                    <strong>Test Summary</strong><br>
                    <small>Overview and checklist</small>
                </a>
                <a href='/system/COMPLETE_TEST_GUIDE.md' style='padding: 15px; background: #f5f5f5; border-radius: 6px; text-decoration: none; color: #333; border-left: 4px solid #667eea;'>
                    <strong>Complete Guide</strong><br>
                    <small>Detailed documentation</small>
                </a>
                <a href='/system/README_FIX.md' style='padding: 15px; background: #f5f5f5; border-radius: 6px; text-decoration: none; color: #333; border-left: 4px solid #764ba2;'>
                    <strong>Fix Guide</strong><br>
                    <small>Fix procedures</small>
                </a>
            </div>
        </div>

        <div class='footer'>
            <p><strong>Attendance Management System (AMS)</strong> • Test & Fix Center</p>
            <p>Created: 2026-06-11 • All systems ready for testing</p>
        </div>
    </div>
</body>
</html>
