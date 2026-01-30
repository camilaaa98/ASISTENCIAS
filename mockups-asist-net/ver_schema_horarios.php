<?php
try {
    $db = new PDO('sqlite:database/Asistnet.db');
    $tables = ['horarios_formacion', 'asignacion_instructores', 'fichas'];
    foreach ($tables as $table) {
        echo "--- $table ---\n";
        $stmt = $db->query("SELECT sql FROM sqlite_master WHERE type='table' AND name='$table'");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        echo $result['sql'] . "\n\n";
        
        // Show first 5 rows to understand data format (especially days)
        $stmt = $db->query("SELECT * FROM $table LIMIT 5");
        print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
        echo "\n";
    }
} catch(Exception $e) {
    echo $e->getMessage();
}
?>
