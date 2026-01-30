<?php
require_once 'api/config/Database.php';

$db = new Database();
$conn = $db->getConnection();

$correo = 'maria.alejandra@sena.edu.co';

echo "=== BUSCANDO USUARIO ===\n\n";
echo "Correo: $correo\n\n";

// Buscar en tabla usuarios
$stmt = $conn->prepare("SELECT * FROM usuarios WHERE correo = :correo");
$stmt->execute([':correo' => $correo]);
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

if ($usuario) {
    echo "✓ USUARIO ENCONTRADO\n\n";
    echo "ID: " . $usuario['id_usuario'] . "\n";
    echo "Nombre: " . $usuario['nombre'] . " " . $usuario['apellido'] . "\n";
    echo "Correo: " . $usuario['correo'] . "\n";
    echo "Rol: " . $usuario['rol'] . "\n";
    echo "Estado: " . $usuario['estado'] . "\n";
    
    // Verificar si tiene biometría
    $stmtBio = $conn->prepare("SELECT * FROM biometria_usuarios WHERE id_usuario = :id");
    $stmtBio->execute([':id' => $usuario['id_usuario']]);
    $biometria = $stmtBio->fetch();
    
    echo "\nBiometría: " . ($biometria ? "✓ REGISTRADA" : "✗ NO REGISTRADA") . "\n";
    
} else {
    echo "✗ USUARIO NO ENCONTRADO\n";
    echo "\nEl usuario NO existe en la base de datos.\n";
}
