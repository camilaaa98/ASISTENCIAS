<?php
/**
 * Debug: Verificar asignaciones de instructores
 */

require_once 'api/config/Database.php';

echo "=== DEPURACIÓN: FICHAS DE INSTRUCTOR ===\n\n";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // 1. Listar todos los instructores
    echo "1. INSTRUCTORES EN EL SISTEMA:\n";
    $stmtInst = $conn->query("SELECT id_usuario, nombre, apellido FROM usuarios WHERE rol = 'instructor'");
    $instructores = $stmtInst->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($instructores)) {
        echo "   ⚠ No hay instructores registrados\n";
    } else {
        foreach ($instructores as $inst) {
            echo "   - ID: {$inst['id_usuario']} | {$inst['nombre']} {$inst['apellido']}\n";
        }
    }
    
    // 2. Listar asignaciones de instructores
    echo "\n2. ASIGNACIONES EN asignacion_instructores:\n";
    $stmtAsig = $conn->query("
        SELECT ai.*, u.nombre, u.apellido, f.nombre_programa 
        FROM asignacion_instructores ai
        LEFT JOIN usuarios u ON ai.id_usuario = u.id_usuario
        LEFT JOIN fichas f ON ai.numero_ficha = f.numero_ficha
    ");
    $asignaciones = $stmtAsig->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($asignaciones)) {
        echo "   ⚠ No hay asignaciones registradas en la tabla\n";
    } else {
        foreach ($asignaciones as $asig) {
            echo "   - Instructor ID: {$asig['id_usuario']} ({$asig['nombre']} {$asig['apellido']}) -> Ficha: {$asig['numero_ficha']} ({$asig['nombre_programa']})\n";
        }
    }
    
    // 3. Probar la consulta de la API para cada instructor
    echo "\n3. SIMULANDO CONSULTA API PARA CADA INSTRUCTOR:\n";
    $diaSemana = date('N');
    echo "   Día de la semana actual: $diaSemana (" . date('l') . ")\n\n";
    
    foreach ($instructores as $inst) {
        $id_usuario = $inst['id_usuario'];
        echo "   Instructor: {$inst['nombre']} {$inst['apellido']} (ID: $id_usuario)\n";
        
        $sql = "SELECT DISTINCT f.*, 
                (SELECT COUNT(*) FROM aprendices WHERE numero_ficha = f.numero_ficha) as total_aprendices,
                h.hora_inicio, h.hora_fin, h.jornada
                FROM fichas f
                INNER JOIN asignacion_instructores ai ON f.numero_ficha = ai.numero_ficha
                LEFT JOIN horarios_formacion h ON f.numero_ficha = h.numero_ficha 
                    AND h.id_instructor = :id_usuario 
                    AND h.dia_semana = :dia_semana
                WHERE ai.id_usuario = :id_usuario
                ORDER BY f.numero_ficha DESC";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':id_usuario' => $id_usuario,
            ':dia_semana' => $diaSemana
        ]);
        $fichas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($fichas)) {
            echo "     ❌ No se encontraron fichas para este instructor\n";
        } else {
            echo "     ✓ Fichas encontradas: " . count($fichas) . "\n";
            foreach ($fichas as $f) {
                echo "       * Ficha {$f['numero_ficha']}: {$f['nombre_programa']} ({$f['total_aprendices']} aprendices)\n";
                if ($f['hora_inicio']) {
                    echo "         Horario: {$f['hora_inicio']} - {$f['hora_fin']} ({$f['jornada']})\n";
                } else {
                    echo "         Sin horario registrado\n";
                }
            }
        }
        echo "\n";
    }
    
} catch (Exception $e) {
    echo "\n❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
