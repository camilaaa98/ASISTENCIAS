<?php
require_once 'api/config/Database.php';

$db = new Database();
$conn = $db->getConnection();

// Buscar cualquier MARIA o ALEJANDRA
echo "Buscando usuarios con MARIA o ALEJANDRA:\n\n";

$stmt = $conn->query("SELECT id_usuario, nombre, apellido, rol FROM usuarios WHERE nombre LIKE '%MARIA%' OR apellido LIKE '%MARIA%' OR nombre LIKE '%ALEJANDRA%' OR apellido LIKE '%ALEJANDRA%'");
$usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($usuarios)) {
    echo "No se encontraron usuarios.\n";
} else {
    foreach ($usuarios as $user) {
        echo "---\n";
        echo "ID: {$user['id_usuario']}\n";
        echo "Nombre: {$user['nombre']} {$user['apellido']}\n";
        echo "Rol: {$user['rol']}\n";
        
        // Buscar asignaciones
        $stmt2 = $conn->prepare("SELECT numero_ficha FROM asignacion_instructores WHERE id_usuario = ?");
        $stmt2->execute([$user['id_usuario']]);
        $asigs = $stmt2->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($asigs)) {
            echo "Asignaciones: Ninguna\n";
        } else {
            echo "Asignaciones (" . count($asigs) . "):\n";
            foreach ($asigs as $a) {
                echo "  - Ficha: {$a['numero_ficha']}\n";
            }
        }
    }
}
?>
