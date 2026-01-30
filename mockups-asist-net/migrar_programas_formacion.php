<?php
/**
 * Migración: Eliminar columna instructor_lider de programas_formacion
 */

$dbPath = __DIR__ . '/../database/Asistnet.db';

try {
    $db = new PDO('sqlite:' . $dbPath);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "═══════════════════════════════════════════════════════════════\n";
    echo "  MIGRACIÓN: Eliminar columna instructor_lider\n";
    echo "═══════════════════════════════════════════════════════════════\n\n";
    
    // 1. Verificar estructura actual
    echo "▶ Estructura ACTUAL:\n";
    $stmt = $db->query("PRAGMA table_info(programas_formacion)");
    $columnas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columnas as $col) {
        echo "  - {$col['name']} ({$col['type']})\n";
    }
    echo "\n";
    
    // 2. Iniciar transacción
    $db->beginTransaction();
    
    // 3. Crear tabla temporal sin la columna instructor_lider
    echo "▶ Creando tabla temporal sin instructor_lider...\n";
    $db->exec("
        CREATE TABLE programas_formacion_new (
            nombre_programa TEXT PRIMARY KEY,
            nivel_formacion TEXT
        )
    ");
    
    // 4. Copiar datos a la nueva tabla
    echo "▶ Copiando datos...\n";
    $db->exec("
        INSERT INTO programas_formacion_new (nombre_programa, nivel_formacion)
        SELECT nombre_programa, nivel_formacion
        FROM programas_formacion
    ");
    
    // 5. Eliminar tabla antigua
    echo "▶ Eliminando tabla antigua...\n";
    $db->exec("DROP TABLE programas_formacion");
    
    // 6. Renombrar tabla nueva
    echo "▶ Renombrando tabla nueva...\n";
    $db->exec("ALTER TABLE programas_formacion_new RENAME TO programas_formacion");
    
    // 7. Confirmar transacción
    $db->commit();
    
    echo "\n✓ Migración completada exitosamente\n\n";
    
    // 8. Verificar estructura final
    echo "▶ Estructura FINAL:\n";
    $stmt = $db->query("PRAGMA table_info(programas_formacion)");
    $columnas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columnas as $col) {
        echo "  - {$col['name']} ({$col['type']})\n";
    }
    
    // 9. Verificar cantidad de registros
    $count = $db->query("SELECT COUNT(*) FROM programas_formacion")->fetchColumn();
    echo "\n▶ Total de programas: {$count}\n";
    
    echo "\n═══════════════════════════════════════════════════════════════\n";
    echo "  ✓ OPERACIÓN COMPLETADA CON ÉXITO\n";
    echo "═══════════════════════════════════════════════════════════════\n";
    
    $db = null;
    
} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    echo "\n✗ ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
