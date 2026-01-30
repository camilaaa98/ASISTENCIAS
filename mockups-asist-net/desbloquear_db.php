<?php
// Script para desbloquear la base de datos SQLite

$dbPath = __DIR__ . '/../database/Asistnet.db';

echo "=== DIAGNÓSTICO DE BASE DE DATOS ===\n\n";
echo "Ruta DB: $dbPath\n";
echo "Archivo existe: " . (file_exists($dbPath) ? "SÍ" : "NO") . "\n";
echo "Es escribible: " . (is_writable($dbPath) ? "SÍ" : "NO") . "\n\n";

// Intentar conexión simple
try {
    $conn = new PDO("sqlite:$dbPath");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Forzar desbloqueo con comandos PRAGMA
    $conn->exec("PRAGMA locking_mode = NORMAL;");
    $conn->exec("PRAGMA journal_mode = DELETE;"); // Temporalmente cambiar a DELETE para limpiar
    $conn->exec("PRAGMA wal_checkpoint(TRUNCATE);"); // Limpiar WAL si existe
    $conn->exec("PRAGMA journal_mode = WAL;"); // Volver a WAL
    $conn->exec("PRAGMA busy_timeout = 30000;");
    
    // Probar consulta simple
    $stmt = $conn->query("SELECT COUNT(*) as count FROM usuarios");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "✓ Conexión exitosa\n";
    echo "✓ Usuarios en BD: " . $result['count'] . "\n";
    echo "✓ Base de datos desbloqueada\n\n";
    
    // Cerrar conexión explícitamente
    $conn = null;
    
    echo "Estado: LISTO PARA USAR\n";
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
}
