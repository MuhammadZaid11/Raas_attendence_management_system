<?php
/**
 * Database Setup Script
 * This script initializes the database and creates the default admin user
 */

// Error reporting
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/config/database.php';

echo "=== Database Setup Started ===\n\n";

try {
    // Check if users table exists
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'users'");
    $stmt->execute([DB_NAME]);
    $tableExists = $stmt->fetch()['count'] > 0;
    
    if (!$tableExists) {
        echo "Users table does not exist. Creating database schema...\n";
        // Execute the database.sql file
        $sql = file_get_contents(__DIR__ . '/database.sql');
        $pdo->exec($sql);
        echo "✓ Database schema created successfully!\n\n";
    } else {
        echo "✓ Users table already exists\n\n";
    }
    
    // Check if admin user exists
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = 'admin' LIMIT 1");
    $stmt->execute();
    $admin_user = $stmt->fetch();
    
    if (!$admin_user) {
        echo "Admin user not found. Creating default admin user...\n";
        
        // Generate a bcrypt hash for 'admin123'
        $password = 'admin123';
        $password_hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
        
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
        
        echo "✓ Admin user created successfully!\n";
        echo "  Username: admin\n";
        echo "  Password: admin123\n";
        echo "  Password Hash: " . $password_hash . "\n\n";
    } else {
        echo "✓ Admin user already exists\n";
        echo "  Username: " . $admin_user['username'] . "\n";
        echo "  Role: " . $admin_user['role'] . "\n";
        echo "  Status: " . ($admin_user['status'] ? 'Active' : 'Inactive') . "\n\n";
        
        // Verify password works
        $test_password = 'admin123';
        $password_works = password_verify($test_password, $admin_user['password']);
        echo "  Password 'admin123' verification: " . ($password_works ? '✓ PASS' : '✗ FAIL') . "\n\n";
        
        if (!$password_works) {
            echo "  Updating password hash...\n";
            $password_hash = password_hash($test_password, PASSWORD_BCRYPT, ['cost' => 10]);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
            $stmt->execute([$password_hash]);
            echo "  ✓ Password hash updated!\n\n";
        }
    }
    
    echo "=== Database Setup Complete ===\n";
    echo "Login credentials:\n";
    echo "  Username: admin\n";
    echo "  Password: admin123\n";
    
} catch (PDOException $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
