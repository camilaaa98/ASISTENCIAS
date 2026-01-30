<?php
/**
 * Script de Migración de Base de Datos
 * Actualiza la estructura para soportar las nuevas funcionalidades
 */

require_once __DIR__ . '/api/config/Database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    echo "=== Iniciando Migración de Base de Datos ===\n\n";
    
    // 1. Agregar columna instructor_lider a tabla fichas
    echo "1. Verificando columna instructor_lider en tabla fichas...\n";
    try {
        $checkColumn = $conn->query("PRAGMA table_info(fichas)");
        $columns = $checkColumn->fetchAll(PDO::FETCH_ASSOC);
        $hasInstructorLider = false;
        
        foreach ($columns as $col) {
            if ($col['name'] === 'instructor_lider') {
                $hasInstructorLider = true;
                break;
            }
        }
        
        if (!$hasInstructorLider) {
            $conn->exec("ALTER TABLE fichas ADD COLUMN instructor_lider TEXT");
            echo "   ✓ Columna instructor_lider agregada exitosamente\n";
        } else {
            echo "   ✓ Columna instructor_lider ya existe\n";
        }
    } catch (Exception $e) {
        echo "   ✗ Error: " . $e->getMessage() . "\n";
    }
    
    echo "\n";
    
    // 2. Verificar/Crear tabla asignacion_instructores con nueva estructura
    echo "2. Verificando tabla asignacion_instructores...\n";
    try {
        $checkTable = $conn->query("SELECT name FROM sqlite_master WHERE type='table' AND name='asignacion_instructores'");
        $tableExists = $checkTable->fetch();
        
        if (!$tableExists) {
            // Crear tabla nueva
            $conn->exec("CREATE TABLE asignacion_instructores (
                id_asignacion INTEGER PRIMARY KEY AUTOINCREMENT,
                id_usuario TEXT NOT NULL,
                numero_ficha TEXT NOT NULL,
                dias_formacion TEXT NOT NULL,
                hora_inicio TEXT NOT NULL,
                hora_fin TEXT NOT NULL,
                FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario),
                FOREIGN KEY (numero_ficha) REFERENCES fichas(numero_ficha)
            )");
            echo "   ✓ Tabla asignacion_instructores creada exitosamente\n";
        } else {
            // Verificar estructura
            $columns = $conn->query("PRAGMA table_info(asignacion_instructores)")->fetchAll(PDO::FETCH_ASSOC);
            $columnNames = array_column($columns, 'name');
            
            $requiredColumns = ['id_asignacion', 'id_usuario', 'numero_ficha', 'dias_formacion', 'hora_inicio', 'hora_fin'];
            $hasAllColumns = true;
            
            foreach ($requiredColumns as $reqCol) {
                if (!in_array($reqCol, $columnNames)) {
                    $hasAllColumns = false;
                    break;
                }
            }
            
            if (!$hasAllColumns) {
                echo "   ⚠ Tabla existe pero con estructura diferente\n";
                echo "   ⚠ Se recomienda respaldar datos y recrear la tabla\n";
                echo "   ⚠ Estructura actual: " . implode(', ', $columnNames) . "\n";
                echo "   ⚠ Estructura requerida: " . implode(', ', $requiredColumns) . "\n";
            } else {
                echo "   ✓ Tabla asignacion_instructores tiene la estructura correcta\n";
            }
        }
    } catch (Exception $e) {
        echo "   ✗ Error: " . $e->getMessage() . "\n";
    }
    
    echo "\n";
    
    // 3. Verificar integridad de datos
    echo "3. Verificando integridad de datos...\n";
    try {
        $fichasCount = $conn->query("SELECT COUNT(*) as count FROM fichas")->fetch()['count'];
        echo "   ✓ Total de fichas en BD: $fichasCount\n";
        
        $programasCount = $conn->query("SELECT COUNT(*) as count FROM programas_formacion")->fetch()['count'];
        echo "   ✓ Total de programas: $programasCount\n";
        
        $instructoresCount = $conn->query("SELECT COUNT(*) as count FROM usuarios WHERE rol = 'instructor'")->fetch()['count'];
        echo "   ✓ Total de instructores: $instructoresCount\n";
        
        // Verificar ficha específica mencionada
        $ficha2995479 = $conn->query("SELECT * FROM fichas WHERE numero_ficha = '2995479'")->fetch();
        if ($ficha2995479) {
            echo "   ✓ Ficha 2995479 encontrada en BD\n";
        } else {
            echo "   ⚠ Ficha 2995479 NO encontrada en BD\n";
        }
    } catch (Exception $e) {
        echo "   ✗ Error: " . $e->getMessage() . "\n";
    }
    
    echo "\n=== Migración Completada ===\n";
    echo "\nPróximos pasos:\n";
    echo "1. Verificar que todas las fichas aparecen en el panel de administrador\n";
    echo "2. Probar creación de fichas con instructor líder\n";
    echo "3. Probar edición inline del estado de fichas\n";
    echo "4. Probar asignación de instructores con calendario múltiple\n";
    
} catch (Exception $e) {
    echo "\n✗ Error fatal: " . $e->getMessage() . "\n";
    exit(1);
}
?>
