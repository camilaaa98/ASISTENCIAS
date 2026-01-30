<?php
// Test simple para verificar que funciona la actualización de documento
error_reporting(E_ALL);
ini_set('display_errors', 1);

$_SERVER['REQUEST_METHOD'] = 'PUT';
$_GET['id'] = '2'; // Usuario LUIS ALBERTO GUEVARA

// Simular datos de actualización (sin cambiar el documento)
$putData = json_encode([
    'nombre' => 'LUIS',
    'apellido' => 'ALBERTO GUEVARA',
    'correo' => 'luis.guevara@sena.edu.co',
    'celular' => '3134578955',
    'rol' => 'instructor',
    'estado' => 'activo',
    'documento' => '2' // Mismo ID, sin cambio
]);

// Mockear php://input
stream_wrapper_unregister("php");
stream_wrapper_register("php", "MockPhpStream");

class MockPhpStream {
    public $position;
    public $varname;
    
    function stream_open($path, $mode, $options, &$opened_path) {
        $this->position = 0;
        return true;
    }
    
    function stream_read($count) {
        global $putData;
        $ret = substr($putData, $this->position, $count);
        $this->position += strlen($ret);
        return $ret;
    }
    
    function stream_eof() {
        global $putData;
        return $this->position >= strlen($putData);
    }
    
    function stream_stat() {
        return array();
    }
}

echo "=== PROBANDO UPDATE SIN CAMBIO DE DOCUMENTO ===\n\n";

// Capturar output del API
ob_start();
include 'api/usuarios.php';
$output = ob_get_clean();

echo $output . "\n";

$result = json_decode($output, true);
if ($result && $result['success']) {
    echo "\n✅ UPDATE funcionó correctamente\n";
} else {
    echo "\n❌ Error en UPDATE\n";
    if ($result && isset($result['message'])) {
        echo "Mensaje: " . $result['message'] . "\n";
    }
}

// Restaurar stream wrapper
stream_wrapper_restore("php");
?>
