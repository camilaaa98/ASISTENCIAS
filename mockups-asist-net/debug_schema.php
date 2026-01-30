<?php
try {
    $dbPath = __DIR__ . '/database/Asistnet.db';
    echo "Conectando a: $dbPath\n";
    $db = new PDO("sqlite:$dbPath");
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Tablas en la base de datos:\n";
    $stmt = $db->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    print_r($tables);
    
    echo "\n--- Esquema de tablas clave ---\n";
    $key_tables = ['horarios_formacion', 'asignacion_instructores', 'fichas', 'asistencias'];
    foreach ($key_tables as $table) {
        if (in_array($table, $tables)) {
            echo "\n[$table]\n";
            $stmt = $db->query("SELECT sql FROM sqlite_master WHERE type='table' AND name='$table'");
            echo $stmt->fetchColumn() . "\n";
            
            // Muestra una fila de ejemplo
            $stmt = $db->query("SELECT * FROM $table LIMIT 1");
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                echo "Ejemplo de datos:\n";
                print_r($row);
            } else {
                echo "Tabla vacía.\n";
            }
        } else {
            echo "\n[$table] NO EXISTE.\n";
        }
    }
    
} catch(Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
