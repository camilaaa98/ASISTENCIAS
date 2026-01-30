<?php
/**
 * Limpiar asignaciones duplicadas en asignacion_instructores
 */

require_once 'api/config/Database.php';

echo "=== LIMPIANDO ASIGNACIONES DUPLICADAS ===\n\n";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // 1. Mostrar duplicados antes de limpiar
    echo "1. Verificando duplicados...\n";
    $stmt = $conn->query("
        SELECT id_usuario, numero_ficha, COUNT(*) as veces
        FROM asignacion_instructores
        GROUP BY id_usuario, numero_ficha
        HAVING COUNT(*) > 1
    ");
    $duplicados = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($duplicados)) {
        echo "   ✓ No hay duplicados\n";
        exit(0);
    }
    
    echo "   Duplicados encontrados:\n";
    foreach ($duplicados as $dup) {
        echo "   - Instructor {$dup['id_usuario']}, Ficha {$dup['numero_ficha']}: {$dup['veces']} veces\n";
    }
    
    // 2. Limpiar duplicados (mantener solo uno por cada par instructor-ficha)
    echo "\n2. Limpiando duplicados...\n";
    
    // Crear tabla temporal con registros únicos
    $conn->exec("
        CREATE TEMP TABLE asignaciones_unicas AS
        SELECT MIN(rowid) as rowid, id_usuario, numero_ficha
        FROM asignacion_instructores
        GROUP BY id_usuario, numero_ficha
    ");
    
    // Eliminar todos los registros
    $conn->exec("DELETE FROM asignacion_instructores");
    
    // Reinsertar solo los únicos
    $conn->exec("
        INSERT INTO asignacion_instructores (id_usuario, numero_ficha)
        SELECT id_usuario, numero_ficha
        FROM asignaciones_unicas
    ");
    
    echo "   ✓ Duplicados eliminados\n";
    
    // 3. Verificar resultado
    echo "\n3. Verificando resultado...\n";
    $stmtTotal = $conn->query("SELECT COUNT(*) as total FROM asignacion_instructores");
    $total = $stmtTotal->fetch(PDO::FETCH_ASSOC)['total'];
    echo "   Total de asignaciones únicas: $total\n";
    
    // Verificar MARIA ALEJANDRA
    echo "\n4. Asignaciones de MARIA ALEJANDRA:\n";
    $stmt = $conn->prepare("
        SELECT ai.numero_ficha, f.nombre_programa
        FROM asignacion_instructores ai
        LEFT JOIN fichas f ON ai.numero_ficha = f.numero_ficha
        WHERE ai.id_usuario = 16
    ");
    $stmt->execute();
    $asigs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($asigs as $asig) {
        echo "   - Ficha {$asig['numero_ficha']}: {$asig['nombre_programa']}\n";
    }
    
    echo "\n✅ Limpieza completada exitosamente\n";
    
} catch (Exception $e) {
    echo "\n❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
