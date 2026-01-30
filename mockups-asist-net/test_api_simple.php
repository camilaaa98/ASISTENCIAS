<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$_GET['id_usuario'] = 16;

echo "Testing API instructor-fichas.php\n";
echo "ID Usuario: 16\n\n";

try {
    ob_start();
    include 'api/instructor-fichas.php';
    $output = ob_get_clean();
    
    echo "Raw Output:\n";
    echo $output . "\n\n";
    
    $data = json_decode($output, true);
    if ($data) {
        echo "Parsed JSON:\n";
        print_r($data);
    } else {
        echo "ERROR: No se pudo parsear JSON\n";
        echo "JSON Error: " . json_last_error_msg() . "\n";
    }
} catch (Exception $e) {
    echo "Exception: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString();
}
?>
