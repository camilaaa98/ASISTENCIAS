<?php
require_once __DIR__ . '/api/config/Database.php';

try {
    $db = new Database();
    $conn = $db->getConnection();

    $id = 2; // ID de Luis Alberto Guevara
    echo "=== VERIFICANDO ASIGNACIONES PARA ID: $id ===\n";
    
    // 1. Ver en tabla de asignaciones (donde se guarda el vínculo Instructor-Ficha)
    $stmt = $conn->prepare("SELECT * FROM asignacion_instructores WHERE id_usuario = ?");
    $stmt->execute([$id]);
    $asignaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Tabla 'asignacion_instructores': " . count($asignaciones) . " registros encontrados.\n";
    print_r($asignaciones);

    // 2. Ver en tabla de horarios (donde se guardan los días/horas)
    $stmtH = $conn->prepare("SELECT * FROM horarios_formacion WHERE id_instructor = ?");
    $stmtH->execute([$id]);
    $horarios = $stmtH->fetchAll(PDO::FETCH_ASSOC);
    
    echo "\nTabla 'horarios_formacion': " . count($horarios) . " registros encontrados.\n";
    print_r($horarios);

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
