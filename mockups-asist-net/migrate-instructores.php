<?php
/**
 * Script de Migración Profesional
 * Corrige el tipo de dato de id_usuario en tabla instructores
 * 
 * Problema: instructores.id_usuario es INTEGER pero usuarios.id_usuario es TEXT
 * Solución: Recrear tabla instructores con id_usuario TEXT y ON UPDATE CASCADE
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'api/config/Database.php';

echo "╔═══════════════════════════════════════════════════════════════╗\n";
echo "║  MIGRACIÓN: Corrección de Tipo de Dato en tabla instructores  ║\n";
echo "╚═══════════════════════════════════════════════════════════════╝\n\n";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Paso 1: Verificar schema actual
    echo "[1/6] Verificando schema actual...\n";
    $stmt = $conn->query("SELECT sql FROM sqlite_master WHERE type='table' AND name='instructores'");
    $currentSchema = $stmt->fetch()['sql'];
    echo "Schema actual:\n$currentSchema\n\n";
    
    // Paso 2: Contar registros
    echo "[2/6] Contando registros a migrar...\n";
    $countStmt = $conn->query("SELECT COUNT(*) as total FROM instructores");
    $totalRegistros = $countStmt->fetch()['total'];
    echo "Total de instructores: $totalRegistros\n\n";
    
    // Paso 3: Crear backup temporal
    echo "[3/6] Creando tabla de backup...\n";
    $conn->exec("
        CREATE TABLE IF NOT EXISTS instructores_backup AS 
        SELECT * FROM instructores
    ");
    $backupCount = $conn->query("SELECT COUNT(*) FROM instructores_backup")->fetch()[0];
    echo "Backup creado: $backupCount registros respaldados\n\n";
    
    // Paso 4: Recrear tabla con schema correcto
    echo "[4/6] Recreando tabla con schema corregido...\n";
    $conn->beginTransaction();
    
    try {
        // Eliminar tabla antigua
        $conn->exec("DROP TABLE instructores");
        
        // Crear nueva tabla con tipo TEXT y CASCADE
        $conn->exec("
            CREATE TABLE instructores (
                id_usuario TEXT PRIMARY KEY,
                nombres TEXT NOT NULL,
                apellidos TEXT NOT NULL,
                correo TEXT NOT NULL,
                telefono TEXT,
                estado TEXT DEFAULT 'activo',
                FOREIGN KEY(id_usuario) REFERENCES usuarios(id_usuario) 
                    ON UPDATE CASCADE ON DELETE CASCADE
            )
        ");
        echo "✓ Tabla recreada con éxito\n\n";
        
        // Paso 5: Restaurar datos desde backup
        echo "[5/6] Restaurando datos...\n";
        $conn->exec("
            INSERT INTO instructores 
            SELECT * FROM instructores_backup
        ");
        
        $restoredCount = $conn->query("SELECT COUNT(*) FROM instructores")->fetch()[0];
        echo "✓ Restaurados: $restoredCount registros\n\n";
        
        // Verificar integridad
        if ($restoredCount != $totalRegistros) {
            throw new Exception("Error: No se restauraron todos los registros ($restoredCount != $totalRegistros)");
        }
        
        $conn->commit();
        
        // Paso 6: Limpiar backup
        echo "[6/6] Limpiando backup...\n";
        $conn->exec("DROP TABLE instructores_backup");
        echo "✓ Backup eliminado\n\n";
        
        // Verificar schema final
        echo "╔═══════════════════════════════════════════════════════════════╗\n";
        echo "║                    MIGRACIÓN COMPLETADA                        ║\n";
        echo "╚═══════════════════════════════════════════════════════════════╝\n\n";
        
        $finalSchema = $conn->query("SELECT sql FROM sqlite_master WHERE type='table' AND name='instructores'")->fetch()['sql'];
        echo "Schema final:\n$finalSchema\n\n";
        
        echo "✅ TODOS LOS PASOS COMPLETADOS EXITOSAMENTE\n";
        echo "   - Tipo de dato corregido: INTEGER → TEXT\n";
        echo "   - ON UPDATE CASCADE agregado\n";
        echo "   - ON DELETE CASCADE agregado\n";
        echo "   - $restoredCount registros preservados\n\n";
        
    } catch (Exception $e) {
        $conn->rollback();
        // Restaurar desde backup en caso de error
        echo "\n❌ ERROR DURANTE MIGRACIÓN - Restaurando backup...\n";
        $conn->exec("DROP TABLE IF EXISTS instructores");
        $conn->exec("ALTER TABLE instructores_backup RENAME TO instructores");
        echo "✓ Backup restaurado\n";
        throw $e;
    }
    
} catch (PDOException $e) {
    echo "\n❌ ERROR PDO:\n";
    echo "Código: " . $e->getCode() . "\n";
    echo "Mensaje: " . $e->getMessage() . "\n";
    exit(1);
} catch (Exception $e) {
    echo "\n❌ ERROR:\n";
    echo "Mensaje: " . $e->getMessage() . "\n";
    exit(1);
}
?>
