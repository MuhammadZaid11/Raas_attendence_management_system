<?php
/**
 * Batch Fix Script for All PHP Files
 * Visit: http://localhost/system/batch_fix_paths.php
 */

// Don't output buffering issues
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't show notices/warnings
header('Content-Type: text/html; charset=utf-8');

$system_root = __DIR__;
$fixed_count = 0;
$skipped_count = 0;

echo "<!DOCTYPE html>";
echo "<html>";
echo "<head><title>Path Fix</title>";
echo "<style>";
echo "body { font-family: monospace; margin: 20px; }";
echo "pre { background: #f4f4f4; padding: 10px; overflow-x: auto; }";
echo ".success { color: green; }";
echo ".skip { color: gray; }";
echo ".error { color: red; }";
echo "h2 { color: #333; }";
echo ".complete { background: #dfd; padding: 10px; margin: 10px 0; border-radius: 5px; }";
echo "</style>";
echo "</head>";
echo "<body>";
echo "<h2>🔧 Fixing PHP Include Paths...</h2>";
echo "<pre>";

// Function to recursively find and fix PHP files
function fix_all_php_files($dir, $system_root, &$fixed_count = 0, &$skipped_count = 0) {
    $files = @scandir($dir);
    if (!$files) return;
    
    foreach ($files as $file) {
        if ($file === '.' || $file === '..') continue;
        
        $path = $dir . DIRECTORY_SEPARATOR . $file;
        
        if (is_dir($path) && !in_array($file, ['uploads', '.git', 'node_modules', '.vscode'])) {
            fix_all_php_files($path, $system_root, $fixed_count, $skipped_count);
        } elseif (is_file($path) && pathinfo($path, PATHINFO_EXTENSION) === 'php') {
            @$content = file_get_contents($path);
            if (!$content) continue;
            
            $original = $content;
            
            // Skip if already fixed
            if (strpos($content, '$base_path =') !== false) {
                echo "<span class='skip'>✓ Already fixed: " . str_replace($system_root, '', $path) . "</span>\n";
                $skipped_count++;
                continue;
            }
            
            // Check if it has __DIR__ . '/../ pattern
            if (!preg_match("/__DIR__\s*\.\s*'\/\.\.\//", $content)) {
                continue;
            }
            
            // Count the directory depth
            $relative_path = substr($path, strlen($system_root));
            $depth = substr_count($relative_path, DIRECTORY_SEPARATOR) - 1;
            
            if ($depth <= 0) {
                continue;
            }
            
            // Build base_path code
            $base_path_code = str_repeat("dirname(", $depth) . "__DIR__" . str_repeat(")", $depth);
            
            // Add $base_path at the start
            $content = preg_replace_callback(
                '/<\?php\s*\n/',
                function($m) use ($base_path_code) {
                    return "<?php\n\$base_path = " . $base_path_code . ";\n";
                },
                $content,
                1
            );
            
            // Replace all require_once patterns
            $content = preg_replace_callback(
                "/require_once\s+__DIR__\s*\.\s*'(\/[.]{2})+\/([^']+)'/",
                function($m) {
                    $file = $m[2];
                    return "require_once \$base_path . '/$file'";
                },
                $content
            );
            
            // Also handle include_once
            $content = preg_replace_callback(
                "/include_once\s+__DIR__\s*\.\s*'(\/[.]{2})+\/([^']+)'/",
                function($m) {
                    $file = $m[2];
                    return "include_once \$base_path . '/$file'";
                },
                $content
            );
            
            if ($content !== $original) {
                if (@file_put_contents($path, $content)) {
                    echo "<span class='success'>✓ Fixed: " . str_replace($system_root, '', $path) . "</span>\n";
                    $fixed_count++;
                } else {
                    echo "<span class='error'>✗ Error writing: " . str_replace($system_root, '', $path) . "</span>\n";
                }
            }
        }
    }
}

fix_all_php_files($system_root, $system_root, $fixed_count, $skipped_count);

echo "</pre>";
echo "<div class='complete'>";
echo "<h3>✅ Fix Complete!</h3>";
echo "<p><strong>Fixed Files:</strong> $fixed_count</p>";
echo "<p><strong>Already Fixed:</strong> $skipped_count</p>";
echo "<p><a href='/system/index.php' style='font-size: 16px; font-weight: bold; color: blue;'>👉 Go to Login Page</a></p>";
echo "</div>";
echo "</body>";
echo "</html>";
?>
