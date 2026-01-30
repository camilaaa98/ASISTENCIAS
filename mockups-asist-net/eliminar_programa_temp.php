<?php
/**
 * Script temporal para eliminar el registro "instructor_lider" de programas_formacion
 */

$dbPath = __DIR__ . '/../database/Asistnet.db';

try {
    $db = new PDO('sqlite:' . $dbPath);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "=== CONTENIDO ACTUAL DE programas_formacion ===\n\n";
    
    // Mostrar todos los registros antes de eliminar
    $stmt = $db->query('SELECT ROWID, * FROM programas_formacion ORDER BY ROWID');
    
    echo "ROWID | Nombre Programa                    | Nivel Formación\n";
    echo str_repeat("-", 80) . "\n";
    
    $registroAEliminar = null;
    $nombreAEliminar = '';
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo sprintf(
            "%-5s | %-35s | %s\n",
            $row['ROWID'],
            $row['nombre_programa'],
            $row['nivel_formacion'] ?? 'N/A'
        );
        
        // Identificar el registro "instructor_lider"
        if (stripos($row['nombre_programa'], 'instructor_lider') !== false) {
            $registroAEliminar = $row['ROWID'];
            $nombreAEliminar = $row['nombre_programa'];
        }
    }
    
    echo "\n";
    
    if ($registroAEliminar) {
        echo "=== ELIMINANDO REGISTRO ===\n";
        echo "ROWID: {$registroAEliminar}\n";
        echo "Nombre: {$nombreAEliminar}\n\n";
        
        // Eliminar el registro
        $stmt = $db->prepare('DELETE FROM programas_formacion WHERE ROWID = :rowid');
        $stmt->bindValue(':rowid', $registroAEliminar, PDO::PARAM_INT);
        $stmt->execute();
        
        echo "✓ Registro eliminado exitosamente\n\n";
        
        echo "=== CONTENIDO ACTUALIZADO DE programas_formacion ===\n\n";
        
        // Mostrar todos los registros después de eliminar
        $stmt = $db->query('SELECT ROWID, * FROM programas_formacion ORDER BY ROWID');
        
        echo "ROWID | Nombre Programa                    | Nivel Formación\n";
        echo str_repeat("-", 80) . "\n";
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo sprintf(
                "%-5s | %-35s | %s\n",
                $row['ROWID'],
                $row['nombre_programa'],
                $row['nivel_formacion'] ?? 'N/A'
            );
        }
        
        echo "\n✓ Operación completada con éxito\n";
        echo "Total de programas restantes: " . $db->query('SELECT COUNT(*) FROM programas_formacion')->fetchColumn() . "\n";
    } else {
        echo "⚠ No se encontró ningún registro con 'instructor_lider' en el nombre\n";
    }
    
    $db = null;
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
