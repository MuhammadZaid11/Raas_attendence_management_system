<?php
// Generate the correct bcrypt hash for 'admin123'
$password = 'admin123';
$correct_hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
echo "Password: " . $password . "\n";
echo "Generated Hash: " . $correct_hash . "\n";
?>
