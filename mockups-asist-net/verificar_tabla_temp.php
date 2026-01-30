<?php
/**
 * Script para verificar la estructura de la tabla programas_formacion
 */

$dbPath = __DIR__ . '/../database/Asistnet.db';

try {
    $db = new PDO('sqlite:' . $dbPath);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "=== ESTRUCTURA DE LA TABLA programas_formacion ===\n\n";
    
    // Obtener estructura de la tabla
    $stmt = $db->query("PRAGMA table_info(programas_formacion)");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Columnas disponibles:\n";
    foreach ($columns as $col) {
        echo "  - {$col['name']} ({$col['type']})\n";
    }
    
    echo "\n=== CONTENIDO ACTUAL ===\n\n";
    
    // Obtener todos los registros
    $stmt = $db->query('SELECT ROWID, * FROM programas_formacion ORDER BY ROWID');
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($rows) > 0) {
        // Imprimir encabezados
        echo "ROWID | ";
        foreach (array_keys($rows[0]) as $col) {
            if ($col !== 'ROWID') {
                echo str_pad($col, 25) . " | ";
            }
        }
        echo "\n" . str_repeat("-", 120) . "\n";
        
        // Imprimir filas
        foreach ($rows as $row) {
            echo str_pad($row['ROWID'], 5) . " | ";
            foreach ($row as $key => $value) {
                if ($key !== 'ROWID') {
                    echo str_pad($value ?? 'NULL', 25) . " | ";
                }
            }
            echo "\n";
        }
    }
    
    $db = null;
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
