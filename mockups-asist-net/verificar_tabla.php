<?php
require_once 'api/config/Database.php';

$db = new Database();
$conn = $db->getConnection();

echo "=== ESTRUCTURA DE TABLA biometria_usuarios ===\n\n";

// Obtener estructura
$stmt = $conn->query("SELECT sql FROM sqlite_master WHERE name='biometria_usuarios'");
$result = $stmt->fetch();

if ($result) {
    echo $result['sql'] . "\n\n";
} else {
    echo "✗ La tabla NO EXISTE\n\n";
}

// Verificar datos
echo "=== REGISTROS ACTUALES ===\n\n";
$stmt = $conn->query("SELECT COUNT(*) as total FROM biometria_usuarios");
$count = $stmt->fetch();
echo "Total registros: " . $count['total'] . "\n";

if ($count['total'] > 0) {
    $stmt = $conn->query("SELECT id_usuario, fecha_registro FROM biometria_usuarios LIMIT 5");
    while ($row = $stmt->fetch()) {
        echo "- Usuario: " . $row['id_usuario'] . " | Fecha: " . $row['fecha_registro'] . "\n";
    }
}
