<?php
$file = 'js/instructor/asistencia.js';
$content = file_get_contents($file);
$lines = explode("\n", $content);

$braceDepth = 0;
$parenDepth = 0;

foreach ($lines as $i => $line) {
    $lineNum = $i + 1;
    
    // Strip comments
    $cleanLine = $line;
    $commentPos = strpos($line, '//');
    if ($commentPos !== false) $cleanLine = substr($line, 0, $commentPos);

    for ($j = 0; $j < strlen($cleanLine); $j++) {
        $char = $cleanLine[$j];
        if ($char === '{') $braceDepth++;
        elseif ($char === '}') $braceDepth--;
        elseif ($char === '(') $parenDepth++;
        elseif ($char === ')') $parenDepth--;
    }
}

echo "Final Brace Nested Depth: $braceDepth\n";
echo "Final Paren Nested Depth: $parenDepth\n";

if ($braceDepth > 0) echo "ERROR: Missing $braceDepth closing braces '}'.\n";
if ($braceDepth < 0) echo "ERROR: Extra " . abs($braceDepth) . " closing braces '}'.\n";
?>
