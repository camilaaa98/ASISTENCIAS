<?php
/**
 * Script para eliminar el registro con ROWID = 3 de programas_formacion
 */

$dbPath = __DIR__ . '/../database/Asistnet.db';

try {
    $db = new PDO('sqlite:' . $dbPath);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "╔═══════════════════════════════════════════════════╗\n";
    echo "║  ELIMINACIÓN DE REGISTRO EN programas_formacion  ║\n";
    echo "╚═══════════════════════════════════════════════════╝\n\n";
    
    // 1. Mostrar ANTES de eliminar
    echo "▶ ANTES DE ELIMINAR:\n";
    echo str_repeat("─", 80) . "\n";
    
    $stmt = $db->query('SELECT ROWID, nombre_programa, nivel_formacion FROM programas_formacion ORDER BY ROWID');
    $antes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $registroEliminar = null;
    foreach ($antes as $row) {
        $marker = ($row['ROWID'] == 3) ? ' ← ESTE SE ELIMINARÁ' : '';
        echo "  ROWID {$row['ROWID']}: {$row['nombre_programa']}{$marker}\n";
        if ($row['ROWID'] == 3) {
            $registroEliminar = $row;
        }
    }
    
    if (!$registroEliminar) {
        echo "\n✗ No existe un registro con ROWID = 3\n";
        exit(0);
    }
    
    echo "\n";
    echo "▶ REGISTRO A ELIMINAR:\n";
    echo str_repeat("─", 80) . "\n";
    echo "  ROWID: 3\n";
    echo "  Nombre: {$registroEliminar['nombre_programa']}\n";
    echo "  Nivel: {$registroEliminar['nivel_formacion']}\n";
    echo "\n";
    
    // 2. ELIMINAR
    $stmt = $db->prepare('DELETE FROM programas_formacion WHERE ROWID = 3');
    $stmt->execute();
    
    echo "✓ Registro ELIMINADO exitosamente\n\n";
    
    // 3. Mostrar DESPUÉS de eliminar
    echo "▶ DESPUÉS DE ELIMINAR:\n";
    echo str_repeat("─", 80) . "\n";
    
    $stmt = $db->query('SELECT ROWID, nombre_programa, nivel_formacion FROM programas_formacion ORDER BY ROWID');
    $despues = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($despues as $row) {
        echo "  ROWID {$row['ROWID']}: {$row['nombre_programa']}\n";
    }
    
    echo "\n";
    echo "╔═══════════════════════════════════════════════════╗\n";
    echo "║            ✓ OPERACIÓN COMPLETADA                ║\n";
    echo "║  Programas antes: " . str_pad(count($antes), 3, ' ', STR_PAD_LEFT) . "                                 ║\n";
    echo "║  Programas después: " . str_pad(count($despues), 3, ' ', STR_PAD_LEFT) . "                              ║\n";
    echo "╚═══════════════════════════════════════════════════╝\n";
    
    $db = null;
    
} catch (Exception $e) {
    echo "\n✗ ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
