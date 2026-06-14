<?php
/**
 * Fix PHP include paths for Windows
 * Converts __DIR__ . '/../../' patterns to use proper base path
 */

$files_to_fix = [
    'd:\download\xampp\htdocs\system\admin\reports\trade_report.php',
    'd:\download\xampp\htdocs\system\admin\students\index.php',
    'd:\download\xampp\htdocs\system\admin\students\edit.php',
    'd:\download\xampp\htdocs\system\admin\students\delete.php',
    'd:\download\xampp\htdocs\system\admin\students\bulk_upload.php',
    'd:\download\xampp\htdocs\system\admin\students\add.php',
    'd:\download\xampp\htdocs\system\admin\reports\institute_report.php',
    'd:\download\xampp\htdocs\system\admin\reports\student_report.php',
    'd:\download\xampp\htdocs\system\admin\trades\add.php',
    'd:\download\xampp\htdocs\system\admin\trades\delete.php',
    'd:\download\xampp\htdocs\system\admin\trades\edit.php',
    'd:\download\xampp\htdocs\system\admin\teachers\index.php',
    'd:\download\xampp\htdocs\system\admin\teachers\edit.php',
    'd:\download\xampp\htdocs\system\auth\logout.php',
    'd:\download\xampp\htdocs\system\admin\teachers\delete.php',
    'd:\download\xampp\htdocs\system\admin\teachers\add.php',
    'd:\download\xampp\htdocs\system\admin\trades\index.php',
    'd:\download\xampp\htdocs\system\api\get_students.php',
    'd:\download\xampp\htdocs\system\teacher\attendance\mark.php',
];

echo "Starting to fix path issues in all files...\n\n";

foreach ($files_to_fix as $filepath) {
    if (!file_exists($filepath)) {
        echo "✗ File not found: $filepath\n";
        continue;
    }
    
    $content = file_get_contents($filepath);
    $original_content = $content;
    
    // Detect the directory depth
    $relative_path = substr($filepath, strlen('d:\download\xampp\htdocs\system'));
    $depth = substr_count($relative_path, '\\') - 1;
    
    // Generate the correct base path
    $base_path_str = str_repeat("dirname(", $depth) . "__DIR__" . str_repeat(")", $depth);
    
    // Replace all patterns like __DIR__ . '/../../..
    $content = preg_replace_callback(
        "/require_once\s+__DIR__\s*\.\s*'(\/[.]{2})+\/([^']+)'/",
        function($matches) use ($depth, $filepath) {
            $file = $matches[2];
            $relative_path = substr($filepath, strlen('d:\download\xampp\htdocs\system'));
            $dir_count = substr_count($relative_path, '\\') - 1;
            $base = str_repeat("dirname(", $dir_count) . "__DIR__" . str_repeat(")", $dir_count);
            return "require_once $base . '/$file'";
        },
        $content
    );
    
    if ($content !== $original_content) {
        file_put_contents($filepath, $content);
        echo "✓ Fixed: " . basename($filepath) . "\n";
    } else {
        echo "- No changes needed: " . basename($filepath) . "\n";
    }
}

echo "\nPath fix complete!\n";
?>
