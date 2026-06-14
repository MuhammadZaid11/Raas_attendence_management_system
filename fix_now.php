<?php
/**
 * CORRECT Path Fix Script
 * Fixes the incorrect path depth calculation
 */

error_reporting(0);
header('Content-Type: text/html; charset=utf-8');

$system_root = __DIR__;
$fixed_count = 0;

echo "<!DOCTYPE html>";
echo "<html>";
echo "<head>";
echo "<meta charset='utf-8'>";
echo "<title>Fixing Paths...</title>";
echo "<style>";
echo "body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }";
echo "pre { background: white; padding: 15px; border-left: 4px solid #4CAF50; }";
echo ".success { color: #4CAF50; }";
echo ".skip { color: #999; }";
echo ".complete { background: #dfd; padding: 15px; border-radius: 5px; margin: 20px 0; }";
echo "a { color: #0066cc; text-decoration: none; font-weight: bold; font-size: 16px; }";
echo "</style>";
echo "</head>";
echo "<body>";
echo "<h2>🔧 Fixing Path Issues...</h2>";
echo "<pre>";

// Recursive fix function
function fix_paths($dir, $system_root, &$count) {
    $items = @scandir($dir);
    if (!$items) return;
    
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') continue;
        
        $path = $dir . DIRECTORY_SEPARATOR . $item;
        
        // Skip certain directories
        if (is_dir($path) && !in_array($item, ['uploads', '.git', 'node_modules', '.vscode', 'assets'])) {
            fix_paths($path, $system_root, $count);
            continue;
        }
        
        if (!is_file($path) || pathinfo($path, PATHINFO_EXTENSION) !== 'php') {
            continue;
        }
        
        $content = @file_get_contents($path);
        if (!$content) continue;
        
        $original = $content;
        
        // Skip files already processed with the old incorrect method
        if (strpos($content, 'dirname(dirname(__DIR__))') !== false) {
            // This file has the old incorrect path - need to fix it!
            $relative = substr($path, strlen($system_root));
            $depth = max(0, substr_count($relative, DIRECTORY_SEPARATOR) - 1);
            
            if ($depth > 0) {
                $base_path_code = str_repeat("dirname(", $depth) . "__DIR__" . str_repeat(")", $depth);
                
                // Replace the incorrect dirname(dirname(__DIR__)) with correct one
                $content = str_replace(
                    '$base_path = dirname(dirname(__DIR__));',
                    '$base_path = ' . $base_path_code . ';',
                    $content
                );
                
                if ($content !== $original && @file_put_contents($path, $content)) {
                    echo "<span class='success'>✓ FIXED: " . str_replace($system_root, '', $path) . "</span>\n";
                    $count++;
                    return;
                }
            }
        }
        
        // Skip if already has $base_path
        if (strpos($content, '$base_path =') !== false) {
            return;
        }
        
        // Skip if no __DIR__ pattern
        if (!preg_match("/__DIR__\s*\.\s*'\/\.\.\//", $content)) {
            return;
        }
        
        // Calculate correct depth
        $relative = substr($path, strlen($system_root));
        $depth = max(0, substr_count($relative, DIRECTORY_SEPARATOR) - 1);
        
        if ($depth <= 0) {
            return;
        }
        
        $base_path_code = str_repeat("dirname(", $depth) . "__DIR__" . str_repeat(")", $depth);
        
        // Add $base_path
        $content = preg_replace_callback(
            '/<\?php\s*\n/',
            function($m) use ($base_path_code) {
                return "<?php\n\$base_path = " . $base_path_code . ";\n";
            },
            $content,
            1
        );
        
        // Replace patterns
        $content = preg_replace_callback(
            "/require_once\s+__DIR__\s*\.\s*'(\/[.]{2})+\/([^']+)'/",
            function($m) { return "require_once \$base_path . '/" . $m[2] . "'"; },
            $content
        );
        
        $content = preg_replace_callback(
            "/include_once\s+__DIR__\s*\.\s*'(\/[.]{2})+\/([^']+)'/",
            function($m) { return "include_once \$base_path . '/" . $m[2] . "'"; },
            $content
        );
        
        if ($content !== $original && @file_put_contents($path, $content)) {
            echo "<span class='success'>✓ Fixed: " . str_replace($system_root, '', $path) . "</span>\n";
            $count++;
        }
    }
}

fix_paths($system_root, $system_root, $fixed_count);

echo "</pre>";
echo "<div class='complete'>";
echo "<h3>✅ Complete! Fixed " . $fixed_count . " files</h3>";
echo "<p><a href='/system/index.php'>👉 Go to Login Page</a></p>";
echo "</div>";
echo "</body></html>";
?>
