<?php
require_once 'api/config/Database.php';

$db = new Database();
$conn = $db->getConnection();

$id_instructor = 16; // MARIA ALEJANDRA

echo "=== VERIFICANDO ASIGNACIONES ===\n\n";
echo "Instructor ID: $id_instructor\n\n";

// Buscar asignaciones
$stmt = $conn->prepare("
    SELECT 
        a.*,
        f.numero_ficha,
        f.nombre_programa,
        f.jornada
    FROM asignacion_instructores a
    LEFT JOIN fichas f ON a.numero_ficha = f.numero_ficha
    WHERE a.id_instructor = :id
    ORDER BY a.fecha_inicio DESC
");
$stmt->execute([':id' => $id_instructor]);
$asignaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($asignaciones) > 0) {
    echo "✓ ASIGNACIONES ENCONTRADAS: " . count($asignaciones) . "\n\n";
    
    foreach ($asignaciones as $asig) {
        echo "----------------------------------------\n";
        echo "Ficha: " . $asig['numero_ficha'] . "\n";
        echo "Programa: " . ($asig['nombre_programa'] ?? 'N/A') . "\n";
        echo "Jornada: " . ($asig['jornada'] ?? 'N/A') . "\n";
        echo "Fecha inicio: " . $asig['fecha_inicio'] . "\n";
        echo "Fecha fin: " . ($asig['fecha_fin'] ?? 'Sin fin') . "\n";
        echo "Estado: " . $asig['estado'] . "\n";
        echo "\n";
    }
} else {
    echo "✗ NO HAY ASIGNACIONES\n";
    echo "El instructor no tiene fichas asignadas.\n";
}
