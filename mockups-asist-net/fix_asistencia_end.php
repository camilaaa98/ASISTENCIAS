<?php
$file = 'js/instructor/asistencia.js';
if (!file_exists($file)) {
    die("File not found: $file\n");
}
$content = file_get_contents($file);

// Find the last occurrence of });
// We look for }); followed by optional whitespace at the very end
$lastPos = strrpos($content, '});');

if ($lastPos !== false) {
    echo "Found }); at position $lastPos\n";
    $totalLen = strlen($content);
    echo "Total length: $totalLen\n";
    
    // Check what is after });
    $after = substr($content, $lastPos + 3);
    
    // If it's just whitespace, it's fine. If it's null bytes or text, it's garbage.
    if (trim($after) !== '') {
        echo "GARBAGE DETECTED after });\n";
        echo "Garbage hex: " . bin2hex($after) . "\n";
        
        // Truncate
        $newContent = substr($content, 0, $lastPos + 3);
        file_put_contents($file, $newContent);
        echo "File FIXED and truncated.\n";
    } else {
        echo "No text garbage detected. Checking for null bytes...\n";
        $hex = bin2hex($after);
        if (strpos($hex, '00') !== false) {
             echo "NULL BYTES detected. Truncating.\n";
             $newContent = substr($content, 0, $lastPos + 3);
             file_put_contents($file, $newContent);
             echo "File FIXED (null bytes removed).\n";
        } else {
            echo "End of file is clean (just whitespace).\n";
        }
    }
} else {
    echo "ERROR: Could not find }); in the file.\n";
}
?>
