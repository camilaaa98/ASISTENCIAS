<?php
require_once 'api/config/Database.php';

$db = new Database();
$conn = $db->getConnection();

// Buscar MARIA ALEJANDRA
$stmt = $conn->query("SELECT id_usuario, nombre, apellido, rol FROM usuarios WHERE nombre LIKE '%MARIA%' AND nombre LIKE '%ALEJANDRA%'");
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($user) {
    echo "Usuario encontrado:\n";
    echo "ID: {$user['id_usuario']}\n";
    echo "Nombre: {$user['nombre']} {$user['apellido']}\n";
    echo "Rol: {$user['rol']}\n\n";
    
    // Buscar asignaciones
    $stmt2 = $conn->prepare("SELECT * FROM asignacion_instructores WHERE id_usuario = ?");
    $stmt2->execute([$user['id_usuario']]);
    $asigs = $stmt2->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Asignaciones: " . count($asigs) . "\n";
    foreach ($asigs as $a) {
        echo "  - Ficha: {$a['numero_ficha']}\n";
    }
} else {
    echo "No se encontró MARIA ALEJANDRA\n";
}
?>
