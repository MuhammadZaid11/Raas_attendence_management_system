<?php
// ULTRA SIMPLE FIX - Just fix the depth issue
error_reporting(0);
header('Content-Type: text/html; charset=utf-8');

echo "<h2>✨ Final Fix Running...</h2><pre>";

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
    if (!file_exists($file)) {
        echo "- File not found: " . basename($file) . "\n";
        continue;
    }
    
    $content = file_get_contents($file);
    $original = $content;
    
    // Skip if already has $base_path
    if (strpos($content, '$base_path =') !== false) {
        echo "✓ Already fixed: " . basename($file) . "\n";
        continue;
    }
    
    // Add $base_path calculation
    $base_path_code = str_repeat("dirname(", $depth) . "__DIR__" . str_repeat(")", $depth);
    
    // Insert after <?php
    $content = preg_replace_callback(
        '/<\?php\s*\n/',
        function($m) use ($base_path_code) {
            return "<?php\n\$base_path = " . $base_path_code . ";\n";
        },
        $content,
        1
    );
    
    // Replace require_once patterns
    $content = preg_replace_callback(
        "/require_once\s+__DIR__\s*\.\s*'(\/[.]{2})+\/([^']+)'/",
        function($m) { return "require_once \$base_path . '/" . $m[2] . "'"; },
        $content
    );
    
    if ($content !== $original) {
        file_put_contents($file, $content);
        echo "✓ FIXED: " . basename($file) . "\n";
        $count++;
    }
}

echo "</pre>";
echo "<h3>✅ Fixed $count files!</h3>";
echo "<p><a href='/system/index.php' style='font-size: 16px; color: blue;'><b>👉 Try Login Now</b></a></p>";
?>
