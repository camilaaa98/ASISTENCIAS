<?php
/**
 * Prueba directa de login
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'api/config/Database.php';
require_once 'api/controllers/AuthController.php';

echo "=== PRUEBA DE LOGIN ===\n\n";

$database = new Database();
$db = $database->getConnection();
$auth = new AuthController($db);

// Probar login con MARIA ALEJANDRA
$data = [
    'correo' => 'maria.alejandra@sena.edu.co',
    'password' => '123456'
];

echo "Intentando login con:\n";
echo "Correo: {$data['correo']}\n";
echo "Password: {$data['password']}\n\n";

$result = $auth->login($data);

echo "Respuesta del servidor:\n";
echo $result . "\n";

$decoded = json_decode($result, true);
if ($decoded) {
    echo "\nParsed:\n";
    print_r($decoded);
}
?>
