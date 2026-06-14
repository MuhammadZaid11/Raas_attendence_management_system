<?php
/**
 * UNIVERSAL PATH DEPTH FIXER
 * Automatically calculates and fixes correct path depth for all PHP files
 */

error_reporting(0);
header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html>";
echo "<html>";
echo "<head>";
echo "<meta charset='utf-8'>";
echo "<title>Universal Path Fix</title>";
echo "<style>";
echo "body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }";
echo ".container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; }";
echo "h1 { color: #333; }";
echo "pre { background: #f9f9f9; padding: 15px; border-left: 4px solid #4CAF50; overflow-x: auto; }";
echo ".success { color: #4CAF50; }";
echo ".info { color: #0066cc; }";
echo ".complete { background: #d4edda; padding: 20px; border-radius: 4px; margin: 20px 0; }";
echo "a { color: #0066cc; text-decoration: none; font-weight: bold; }";
echo "</style>";
echo "</head>";
echo "<body>";
echo "<div class='container'>";
echo "<h1>🔧 Universal Path Depth Fixer</h1>";
echo "<p>Scanning and fixing all PHP files with correct path depths...</p>";
echo "<pre>";

$system_root = __DIR__;
$fixed = 0;
$skipped = 0;
$total = 0;

function scan_and_fix($dir, $system_root, &$fixed, &$skipped, &$total) {
    $items = @scandir($dir);
    if (!$items) return;
    
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') continue;
        
        $path = $dir . DIRECTORY_SEPARATOR . $item;
        
        // Skip non-PHP files and certain directories
        if (is_dir($path)) {
            if (!in_array($item, ['uploads', '.git', 'node_modules', '.vscode', 'assets'])) {
                scan_and_fix($path, $system_root, $fixed, $skipped, $total);
            }
            continue;
        }
        
        if (pathinfo($path, PATHINFO_EXTENSION) !== 'php') {
            continue;
        }
        
        $total++;
        $content = @file_get_contents($path);
        if (!$content) continue;
        
        $original = $content;
        
        // Skip if no base_path assignment needed
        if (strpos($content, 'require_once') === false && strpos($content, 'include_once') === false) {
            continue;
        }
        
        // Skip if already has correct $base_path
        if (preg_match('/\$base_path\s*=\s*dirname\(dirname\(__DIR__\)\);/', $content)) {
            echo "<span class='info'>✓ Already correct: " . str_replace($system_root, '', $path) . "</span>\n";
            $skipped++;
            continue;
        }
        
        // Calculate correct depth
        $relative = substr($path, strlen($system_root));
        $depth = substr_count($relative, DIRECTORY_SEPARATOR) - 1;
        
        // Most subdirectory files (admin/*, teacher/*) need 2 levels up
        // Files in root (includes/*, config/*) don't need $base_path
        if ($depth <= 1) {
            continue;
        }
        
        if ($depth > 1) {
            // Fix files in subdirectories
            $base_path_code = str_repeat("dirname(", 2) . "__DIR__" . str_repeat(")", 2);
            
            // Replace existing incorrect base_path assignments
            $content = preg_replace(
                '/\$base_path\s*=\s*dirname\([^)]+\)(?:\([^)]+\))*;/',
                '$base_path = ' . $base_path_code . ';',
                $content
            );
            
            // Add $base_path if not present
            if (strpos($content, '$base_path =') === false) {
                $content = preg_replace_callback(
                    '/<\?php\s*\n/',
                    function($m) use ($base_path_code) {
                        return "<?php\n\$base_path = " . $base_path_code . ";\n";
                    },
                    $content,
                    1
                );
            }
            
            // Replace require_once patterns
            $content = preg_replace_callback(
                "/require_once\s+__DIR__\s*\.\s*'(\/[.]{2})+\/([^']+)'/",
                function($m) { return "require_once \$base_path . '/" . $m[2] . "'"; },
                $content
            );
            
            if ($content !== $original && @file_put_contents($path, $content)) {
                echo "<span class='success'>✓ Fixed: " . str_replace($system_root, '', $path) . "</span>\n";
                $fixed++;
            }
        }
    }
}

scan_and_fix($system_root, $system_root, $fixed, $skipped, $total);

echo "</pre>";
echo "<div class='complete'>";
echo "<h2>✅ Scan Complete!</h2>";
echo "<p><strong>Total Files:</strong> $total</p>";
echo "<p><strong>Fixed:</strong> $fixed</p>";
echo "<p><strong>Already Correct:</strong> $skipped</p>";
echo "<p><a href='/system/index.php'>👉 Go to Login</a></p>";
echo "</div>";
echo "</div>";
echo "</body>";
echo "</html>";
?>
