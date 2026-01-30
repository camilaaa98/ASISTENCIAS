<?php
/**
 * Limpiar duplicados - Método simple
 */

require_once 'api/config/Database.php';

echo "=== LIMPIANDO DUPLICADOS ===\n\n";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Ver esquema
    echo "Esquema de asignacion_instructores:\n";
    $stmt = $conn->query('PRAGMA table_info(asignacion_instructores)');
    $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $colNames = [];
    foreach ($cols as $col) {
        echo "  - {$col['name']} ({$col['type']})\n";
        $colNames[] = $col['name'];
    }
    
    // Método simple: obtener todos, agrupar manualmente y reinsertar
    echo "\n1. Obteniendo todas las asignaciones...\n";
    $stmt = $conn->query("SELECT * FROM asignacion_instructores");
    $todas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "   Total: " . count($todas) . "\n";
    
    // Agrupar por id_usuario + numero_ficha
    $unicas = [];
    foreach ($todas as $asig) {
        $key = $asig['id_usuario'] . '_' . $asig['numero_ficha'];
        if (!isset($unicas[$key])) {
            $unicas[$key] = $asig;
        }
    }
    
    echo "   Únicas: " . count($unicas) . "\n";
    
    // Limpiar tabla
    echo "\n2. Limpiando tabla...\n";
    $conn->exec("DELETE FROM asignacion_instructores");
    
    // Reinsertar solo únicas
    echo "3. Reinsertando únicas...\n";
    
    // Preparar INSERT dinámico basado en columnas reales
    $insertCols = implode(', ', $colNames);
    $insertPlaceholders = implode(', ', array_fill(0, count($colNames), '?'));
    $sql = "INSERT INTO asignacion_instructores ($insertCols) VALUES ($insertPlaceholders)";
    $stmt = $conn->prepare($sql);
    
    foreach ($unicas as $asig) {
        $valores = [];
        foreach ($colNames as $col) {
            $valores[] = $asig[$col] ?? null;
        }
        $stmt->execute($valores);
    }
    
    echo "   ✓ " . count($unicas) . " asignaciones insertadas\n";
    
    // Verificar MARIA ALEJANDRA
    echo "\n4. Fichas de MARIA ALEJANDRA (ID 16):\n";
    $stmt = $conn->prepare("SELECT numero_ficha FROM asignacion_instructores WHERE id_usuario = 16");
    $stmt->execute();
    $fichas = $stmt->fetchAll(PDO::FETCH_COLUMN);
    foreach ($fichas as $f) {
        echo "   - Ficha $f\n";
    }
    
    echo "\n✅ Completado\n";
    
} catch (Exception $e) {
    echo "\n❌ Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
}
?>
