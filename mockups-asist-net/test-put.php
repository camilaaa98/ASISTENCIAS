<?php
// Test directo del PUT para usuario id=2
require_once 'api/config/Database.php';

// Simular una petición PUT
$_SERVER['REQUEST_METHOD'] = 'PUT';
$_GET['id'] = '2';

// Datos de prueba (simular lo que enviaría el frontend)
$testData = [
    'documento' => '31345789', // Cambiar a un nuevo documento
    'nombre' => 'LUIS',
    'apellido' => 'ALBERTO GUEVARA',
    'correo' => 'luis.guevara@sena.edu.co',
    'celular' => '3134578955',
    'rol' => 'instructor',
    'estado' => 'activo'
];

// Simular el input
$GLOBALS['mockInput'] = json_encode($testData);

// Modificar temporalmente file_get_contents para testing
function custom_file_get_contents($filename) {
    if ($filename === 'php://input') {
        return $GLOBALS['mockInput'];
    }
    return file_get_contents($filename);
}

// Ejecutar el API con error reporting completo
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "=== TESTING PUT REQUEST ===\n";
echo "ID: " . $_GET['id'] . "\n";
echo "Data: " . json_encode($testData, JSON_PRETTY_PRINT) . "\n\n";

try {
    // Incluir el API modificando file_get_contents
    ob_start();
    
    // Reemplazar file_get_contents temporalmente
    $code = file_get_contents('api/usuarios.php');
    $code = str_replace('file_get_contents(\'php://input\')', 'custom_file_get_contents(\'php://input\')', $code);
    eval('?>' . $code);
    
    $output = ob_get_clean();
    echo "=== OUTPUT ===\n";
    echo $output . "\n";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}
?>
