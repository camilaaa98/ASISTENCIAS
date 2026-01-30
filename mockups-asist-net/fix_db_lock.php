<?php
/**
 * Script de emergencia para liberar bloqueo de base de datos
 * Solo ejecutar cuando haya error "database is locked"
 */

$dbPath = __DIR__ . '/../database/Asistnet.db';
$journalPath = __DIR__ . '/../database/Asistnet.db-journal';

echo "=== LIBERANDO BLOQUEO DE BASE DE DATOS ===\n\n";

// Paso 1: Cerrar todas las posibles conexiones PHP
gc_collect_cycles();

// Paso 2: Intentar conexión y forzar checkpoint
try {
    $pdo = new PDO("sqlite:$dbPath");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Intentar finalizar transacciones pendientes (ignorar error si no hay ninguna)
    try {
        $pdo->exec("ROLLBACK");
    } catch (Exception $e) {
        // No hay transacción activa, todo bien
    }
    
    // Cerrar explícitamente
    $pdo = null;
    unset($pdo);
    
    echo "✓ Conexiones cerradas\n";
    
    // Paso 3: Esperar un momento
    sleep(1);
    
    // Paso 4: Intentar eliminar journal si existe
    if (file_exists($journalPath)) {
        if (@unlink($journalPath)) {
            echo "✓ Archivo journal eliminado\n";
        } else {
            echo "⚠ No se pudo eliminar journal (puede estar en uso)\n";
            echo "  → Cierra todas las pestañas del navegador\n";
            echo "  → Reinicia WAMP\n";
        }
    } else {
        echo "✓ No hay archivo journal\n";
    }
    
    echo "\n=== PRUEBA DE CONEXIÓN ===\n";
    
    // Paso 5: Probar que funciona
    $testPdo = new PDO("sqlite:$dbPath");
    $testPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $testPdo->exec("PRAGMA busy_timeout = 10000");
    
    $result = $testPdo->query("SELECT COUNT(*) as count FROM usuarios")->fetch();
    echo "✓ Base de datos funcionando correctamente\n";
    echo "✓ Usuarios en BD: " . $result['count'] . "\n";
    
    $testPdo = null;
    
    echo "\n*** LISTO PARA USAR ***\n";
    
} catch (Exception $e) {
    echo "✗ ERROR: " . $e->getMessage() . "\n\n";
    echo "SOLUCIÓN:\n";
    echo "1. Cierra TODAS las pestañas del navegador\n";
    echo "2. Reinicia WAMP completamente\n";
    echo "3. Ejecuta este script nuevamente\n";
}
