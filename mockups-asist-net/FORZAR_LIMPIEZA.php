<?php
/**
 * FORZAR LIMPIEZA TOTAL DE BASE DE DATOS
 */

$dbPath = __DIR__ . '/../database/Asistnet.db';

echo "=== LIMPIEZA FORZADA ===\n\n";

// Paso 1: Cerrar TODO
echo "[1] Terminando procesos PHP...\n";
exec('taskkill /F /IM php.exe 2>nul');
sleep(2);

// Paso 2: Conectar y forzar cierre de transacciones
echo "[2] Conectando a BD...\n";
try {
    $pdo = new PDO("sqlite:$dbPath");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Intentar cerrar transacciones
    try {
        $pdo->exec("ROLLBACK");
    } catch (Exception $e) {
        // No hay transacción
    }
    
    // Cambiar a modo DELETE temporalmente
    echo "[3] Cambiando journal mode...\n";
    $pdo->exec("PRAGMA journal_mode = DELETE");
    sleep(1);
    
    // Vacuum para compactar
    echo "[4] Compactando BD...\n";
    $pdo->exec("VACUUM");
    
    // Volver a WAL
    echo "[5] Activando WAL mode...\n";
    $pdo->exec("PRAGMA journal_mode = WAL");
    
    $pdo = null;
    
    echo "\n✓ BASE DE DATOS LIMPIA\n";
    echo "✓ Ahora prueba registrar biometría desde el navegador\n";
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
}
