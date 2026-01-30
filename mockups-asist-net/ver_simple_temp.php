<?php
$dbPath = __DIR__ . '/../database/Asistnet.db';

try {
    $db = new PDO('sqlite:' . $dbPath);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $stmt = $db->query('SELECT ROWID, nombre_programa, nivel_formacion FROM programas_formacion ORDER BY ROWID');
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Total registros: " . count($rows) . "\n\n";
    
    foreach ($rows as $row) {
        echo "ROWID: " . str_pad($row['ROWID'], 3) . " | " . $row['nombre_programa'] . "\n";
    }
    
    $db = null;
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
