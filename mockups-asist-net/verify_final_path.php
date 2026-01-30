<?php
require_once __DIR__ . '/api/config/Database.php';

echo "=== VERIFICACIÓN DE RUTA DEFINITIVA ===\n";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Usar reflexión para ver la propiedad privada db_file si es necesario, 
    // o simplemente confiar en que si conecta, es porque el archivo existe.
    
    echo "✅ Conexión EXITOSA.\n";
    
    $stmt = $conn->query("SELECT COUNT(*) as c FROM usuarios");
    $count = $stmt->fetch(PDO::FETCH_ASSOC)['c'];
    echo "✅ Tabla 'usuarios' accesible. Total usuarios: $count\n";
    
    $stmt = $conn->query("PRAGMA database_list");
    $info = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "📂 Archivo en uso: " . $info['file'] . "\n";

} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
}
?>
