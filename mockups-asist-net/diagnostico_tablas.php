<?php
require_once 'api/config/Database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    $tablas = ['programas_formacion', 'asignaciones_instructores', 'asistencias', 'biometria_aprendices'];
    
    foreach ($tablas as $tabla) {
        echo "=== TABLA: $tabla ===\n";
        try {
            $stmt = $db->query("PRAGMA table_info($tabla)");
            $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (empty($cols)) {
                echo "No existe o está vacía.\n";
            } else {
                foreach ($cols as $col) {
                    echo "{$col['cid']}: {$col['name']} ({$col['type']})";
                    if ($col['pk']) echo " [PK]";
                    echo "\n";
                }
            }
        } catch (Exception $e) {
            echo "Error leyendo tabla: " . $e->getMessage() . "\n";
        }
        echo "\n";
    }
    
} catch (Exception $e) {
    echo "Error de conexión: " . $e->getMessage();
}
?>
