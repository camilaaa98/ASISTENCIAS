<?php
/**
 * Poblar tabla asignacion_instructores con datos de prueba
 */

require_once 'api/config/Database.php';

echo "=== POBLANDO ASIGNACION_INSTRUCTORES ===\n\n";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Verificar fichas existentes
    $stmtFichas = $conn->query("SELECT numero_ficha, nombre_programa FROM fichas LIMIT 10");
    $fichas = $stmtFichas->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Fichas disponibles:\n";
    foreach ($fichas as $f) {
        echo "  - {$f['numero_ficha']}: {$f['nombre_programa']}\n";
    }
    
    // Verificar instructores
    $stmtInst = $conn->query("SELECT id_usuario, nombre, apellido FROM usuarios WHERE rol = 'instructor' LIMIT 5");
    $instructores = $stmtInst->fetchAll(PDO::FETCH_ASSOC);
    
    echo "\nInstructores disponibles:\n";
    foreach ($instructores as $inst) {
        echo "  - ID {$inst['id_usuario']}: {$inst['nombre']} {$inst['apellido']}\n";
    }
    
    // Limpiar tabla (opcional - comentar si no quieres eliminar datos existentes)
    echo "\n¿Limpiar tabla asignacion_instructores? (s/n): ";
    $handle = fopen("php://stdin", "r");
    $line = fgets($handle);
    if (trim($line) === 's') {
        $conn->exec("DELETE FROM asignacion_instructores");
        echo "Tabla limpiada\n";
    }
    fclose($handle);
    
    echo "\n--- Creando Asignaciones ---\n";
    
    // Asignar primeras fichas a primeros instructores (ejemplo básico)
    $asignaciones = [
        // [id_instructor, numero_ficha]
    ];
    
    // Asignar automáticamente (distribuir fichas entre instructores)
    $idx = 0;
    foreach ($fichas as $ficha) {
        if (!empty($instructores[$idx % count($instructores)])) {
            $instructor = $instructores[$idx % count($instructores)];
            $asignaciones[] = [
                'id_usuario' => $instructor['id_usuario'],
                'numero_ficha' => $ficha['numero_ficha']
            ];
            $idx++;
        }
    }
    
    // Insertar asignaciones
    $stmt = $conn->prepare("INSERT INTO asignacion_instructores (id_usuario, numero_ficha) VALUES (?, ?)");
    
    $insertados = 0;
    foreach ($asignaciones as $asig) {
        try {
            $stmt->execute([$asig['id_usuario'], $asig['numero_ficha']]);
            $insertados++;
            echo "  ✓ Asignada ficha {$asig['numero_ficha']} a instructor {$asig['id_usuario']}\n";
        } catch (PDOException $e) {
            // Ignorar duplicados
            if (strpos($e->getMessage(), 'UNIQUE constraint') === false) {
                echo "  ⚠ Error: " . $e->getMessage() . "\n";
            }
        }
    }
    
    echo "\n✅ Total asignaciones creadas: $insertados\n";
    
    // Verificar resultado
    $stmtCount = $conn->query("SELECT COUNT(*) as total FROM asignacion_instructores");
    $total = $stmtCount->fetch(PDO::FETCH_ASSOC)['total'];
    echo "Total de asignaciones en la tabla: $total\n";
    
} catch (Exception $e) {
    echo "\n❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
