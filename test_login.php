<?php
// Test script to diagnose login issues

// Test 1: Test password_verify with the hash from database
$stored_hash = '$2y$10$wTpbU5gP/vAItA4ZpQ9W6OnmXf53hU/k6qH8S5R.2a5PofS.5S9eC';
$password = 'admin123';

echo "=== Password Verification Test ===\n";
echo "Stored Hash: " . $stored_hash . "\n";
echo "Test Password: " . $password . "\n";
echo "password_verify() Result: " . (password_verify($password, $stored_hash) ? 'TRUE' : 'FALSE') . "\n";

// Test 2: Generate a new hash to compare
echo "\n=== Hash Generation Test ===\n";
$new_hash = password_hash($password, PASSWORD_BCRYPT);
echo "New Hash Generated: " . $new_hash . "\n";
echo "Verify against new hash: " . (password_verify($password, $new_hash) ? 'TRUE' : 'FALSE') . "\n";

// Test 3: Test database connection
echo "\n=== Database Connection Test ===\n";
require_once __DIR__ . '/config/database.php';

try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
    $stmt->execute(['admin']);
    $user = $stmt->fetch();
    
    if ($user) {
        echo "User found: " . $user['username'] . "\n";
        echo "User ID: " . $user['id'] . "\n";
        echo "User Role: " . $user['role'] . "\n";
        echo "User Status: " . $user['status'] . "\n";
        echo "Password Hash from DB: " . $user['password'] . "\n";
        echo "Verify password from DB: " . (password_verify($password, $user['password']) ? 'TRUE' : 'FALSE') . "\n";
    } else {
        echo "User 'admin' not found in database!\n";
    }
} catch (PDOException $e) {
    echo "Database Error: " . $e->getMessage() . "\n";
}

echo "\n=== Test Complete ===\n";
?>
