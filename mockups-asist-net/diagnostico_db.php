<?php
require_once 'api/config/Database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    echo "Conexión exitosa a la base de datos.\n\n";
    
    // Listar tablas
    $tables = [];
    $query = $conn->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name");
    while ($row = $query->fetch(PDO::FETCH_ASSOC)) {
        $tables[] = $row['name'];
    }
    
    echo "Tablas encontradas:\n";
    foreach ($tables as $table) {
        $count = $conn->query("SELECT COUNT(*) FROM $table")->fetchColumn();
        echo "- $table: $count registros\n";
        
        // Mostrar estructura de la tabla aprendices para verificar
        if ($table === 'aprendices') {
            echo "  Estructura de 'aprendices':\n";
            $cols = $conn->query("PRAGMA table_info(aprendices)");
            while ($col = $cols->fetch(PDO::FETCH_ASSOC)) {
                echo "    - {$col['name']} ({$col['type']})" . ($col['pk'] ? ' [PK]' : '') . "\n";
            }
        }
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
