<?php
/**
 * Listado completo y detallado de programas_formacion
 */

$dbPath = __DIR__ . '/../database/Asistnet.db';

try {
    $db = new PDO('sqlite:' . $dbPath);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "=== TODOS LOS REGISTROS EN programas_formacion ===\n\n";
    
    $stmt = $db->query('SELECT ROWID, * FROM programas_formacion ORDER BY ROWID');
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Total de registros: " . count($rows) . "\n\n";
    
    foreach ($rows as $row) {
        echo "----------------------------------------\n";
        echo "ROWID: " . $row['ROWID'] . "\n";
        foreach ($row as $key => $value) {
            if ($key !== 'ROWID') {
                echo "  {$key}: " . ($value ?? 'NULL') . "\n";
            }
        }
    }
    echo "----------------------------------------\n";
    
    $db = null;
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
