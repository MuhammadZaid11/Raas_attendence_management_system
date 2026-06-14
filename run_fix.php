<?php
/**
 * Windows Path Fix Script
 * Run this to fix all __DIR__ relative path issues
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

$system_root = realpath(__DIR__);
echo "System Root: $system_root\n\n";

function fix_file($filepath, $system_root) {
    if (!file_exists($filepath)) {
        return "✗ Not found: " . basename($filepath);
    }
    
    $content = file_get_contents($filepath);
    $original = $content;
    
    // Calculate the relative depth
    $relative = str_replace($system_root, '', dirname($filepath));
    $depth = substr_count($relative, DIRECTORY_SEPARATOR);
    
    // Build the base_path assignment
    $base_path_code = str_repeat("dirname(", $depth) . "__DIR__" . str_repeat(")", $depth);
    
    // Check if file already uses $base_path
    if (strpos($content, '$base_path =') !== false) {
        return "- Already fixed: " . basename($filepath);
    }
    
    // Add $base_path at the start of the file (after opening <?php)
    $content = preg_replace_callback(
        '/<\?php\s*/',
        function($m) use ($base_path_code) {
            return "<?php\n\$base_path = " . $base_path_code . ";\n";
        },
        $content,
        1
    );
    
    // Replace all __DIR__ . '/../../../ patterns
    $content = preg_replace_callback(
        "/require_once\s+__DIR__\s*\.\s*'(\/[.]{2})+\/([^']+)'/",
        function($m) {
            $file = $m[2];
            return "require_once \$base_path . '/$file'";
        },
        $content
    );
    
    if ($content !== $original) {
        file_put_contents($filepath, $content);
        return "✓ Fixed: " . basename($filepath);
    }
    
    return "- No changes: " . basename($filepath);
}

// Get all PHP files recursively
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($system_root, RecursiveDirectoryIterator::SKIP_DOTS),
    RecursiveIteratorIterator::SELF_FIRST
);

$count = 0;
foreach ($iterator as $file) {
    if ($file->getExtension() === 'php') {
        $result = fix_file($file->getPathname(), $system_root);
        echo $result . "\n";
        $count++;
    }
}

echo "\n\nProcessed $count PHP files\n";
echo "Fix complete! Please refresh your browser.\n";
?>
