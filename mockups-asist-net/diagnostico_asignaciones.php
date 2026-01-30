<?php
require_once 'api/config/Database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    echo "=== DIAGNÓSTICO DE ASIGNACIONES ===\n\n";
    
    // 1. Verificar estructura de tabla
    echo "1. Estructura de tabla asignacion_instructores:\n";
    $stmt = $conn->query("PRAGMA table_info(asignacion_instructores)");
    $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($cols as $col) {
        echo "   - {$col['name']} ({$col['type']})\n";
    }
    echo "\n";
    
    // 2. Contar registros
    echo "2. Total de registros:\n";
    $stmt = $conn->query("SELECT COUNT(*) as total FROM asignacion_instructores");
    $total = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "   Total: {$total['total']}\n\n";
    
    // 3. Mostrar últimos 5 registros
    echo "3. Últimos 5 registros:\n";
    $stmt = $conn->query("SELECT * FROM asignacion_instructores ORDER BY id_asignacion DESC LIMIT 5");
    $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($registros as $r) {
        echo "   ID: {$r['id_asignacion']}, Usuario: {$r['id_usuario']}, Ficha: {$r['numero_ficha']}, Fecha: {$r['dias_formacion']}\n";
    }
    
    if (count($registros) == 0) {
        echo "   (No hay registros)\n";
    }
    
    echo "\n=== FIN DEL DIAGNÓSTICO ===\n";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
?>
