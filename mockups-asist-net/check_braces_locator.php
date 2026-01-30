<?php
$file = 'js/instructor/asistencia.js';
$content = file_get_contents($file);
$lines = explode("\n", $content);

$braceDepth = 0;
// We start at 0 if we assume global scope (after line 19 closes init)

echo "Tracing top level...\n";

foreach ($lines as $i => $line) {
    if ($i < 19) {
        // Skip header logic, assume it balances at line 19
        continue;
    }
    
    $lineNum = $i + 1;
    $cleanLine = $line;
    $commentPos = strpos($line, '//');
    if ($commentPos !== false) $cleanLine = substr($line, 0, $commentPos);

    $prevDepth = $braceDepth;

    for ($j = 0; $j < strlen($cleanLine); $j++) {
        $char = $cleanLine[$j];
        if ($char === '{') $braceDepth++;
        elseif ($char === '}') $braceDepth--;
    }
    
    if ($braceDepth == 0 && $prevDepth > 0) {
        echo "Returns to Top Level at Line $lineNum\n";
    }
}

echo "Final Depth: $braceDepth\n";
?>
