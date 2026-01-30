<?php
// Test del endpoint de login
error_reporting(E_ALL);
ini_set('display_errors', 1);

$_SERVER['REQUEST_METHOD'] = 'POST';
$_GET['action'] = 'login';

// Simular datos de login
$_POST = [];
file_put_contents('php://input', json_encode([
    'correo' => 'admin@sena.edu.co',
    'password' => '123456'
]));

echo "=== TEST DE LOGIN ===\n\n";

ob_start();
try {
    include 'api/auth.php';
    $output = ob_get_clean();
    
    echo "Respuesta del servidor:\n";
    echo $output . "\n\n";
    
    $json = json_decode($output, true);
    if ($json) {
        echo "JSON válido: " . ($json['success'] ? "✓ Success" : "✗ Failed") . "\n";
        if (isset($json['message'])) {
            echo "Mensaje: " . $json['message'] . "\n";
        }
    }
} catch (Exception $e) {
    ob_end_clean();
    echo "Error: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
}
?>
