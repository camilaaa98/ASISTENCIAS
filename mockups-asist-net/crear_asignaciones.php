<?php
require_once 'api/config/Database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    echo "=== CREACIÓN DE TABLA ASIGNACIONES_INSTRUCTORES ===\n\n";
    
    // Drop si existe
    $conn->exec("DROP TABLE IF EXISTS asignaciones_instructores");
    
    // Crear tabla
    $sql = "CREATE TABLE asignaciones_instructores (
        id_asignacion INTEGER PRIMARY KEY AUTOINCREMENT,
        id_usuario INTEGER NOT NULL,
        numero_ficha TEXT NOT NULL,
        fecha_asignacion DATE NOT NULL DEFAULT (date('now')),
        fecha_fin DATE,
        activo INTEGER DEFAULT 1
    )";
    
    $conn->exec($sql);
    echo "✓ Tabla creada exitosamente\n\n";
    
    echo "=== POBLANDO ASIGNACIONES ===\n\n";
    
    // Obtener instructores y fichas
    $instructores = $conn->query("SELECT id_usuario, nombres, apellidos FROM instructores ORDER BY RANDOM() LIMIT 30")->fetchAll();
    $fichas = $conn->query("SELECT numero_ficha, nombre_programa FROM fichas ORDER BY RANDOM() LIMIT 100")->fetchAll();
    
    echo "Instructores disponibles: " . count($instructores) . "\n";
    echo "Fichas disponibles: " . count($fichas) . "\n\n";
    
    // Crear asignaciones
    $stmt = $conn->prepare("INSERT INTO asignaciones_instructores (id_usuario, numero_ficha, activo) VALUES (?, ?, 1)");
    
    $count = 0;
    foreach ($instructores as $idx => $inst) {
        // Asignar entre 2 y 6 fichas a cada instructor
        $numFichas = rand(2, min(6, count($fichas)));
        
        for ($j = 0; $j < $numFichas; $j++) {
            $fichaIdx = ($idx * 5 + $j) % count($fichas);
            $stmt->execute([$inst['id_usuario'], $fichas[$fichaIdx]['numero_ficha']]);
            $count++;
        }
    }
    
    echo "✓ Creadas $count asignaciones\n\n";
    
    // Mostrar resumen
    echo "=== RESUMEN POR INSTRUCTOR ===\n\n";
    
    $resumen = $conn->query("
        SELECT 
            i.nombres || ' ' || i.apellidos as instructor,
            COUNT(DISTINCT a.numero_ficha) as fichas_asignadas,
            GROUP_CONCAT(DISTINCT a.numero_ficha) as fichas
        FROM instructores i
        INNER JOIN asignaciones_instructores a ON i.id_usuario = a.id_usuario AND a.activo = 1
        GROUP BY i.id_usuario
        ORDER BY fichas_asignadas DESC
        LIMIT 10
    ")->fetchAll();
    
    foreach ($resumen as $r) {
         echo "  - {$r['instructor']}: {$r['fichas_asignadas']} fichas\n";
    }
    
    echo "\n✓ Tabla poblada exitosamente\n";
    echo "✓ Total asignaciones activas: $count\n";
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
}
?>
