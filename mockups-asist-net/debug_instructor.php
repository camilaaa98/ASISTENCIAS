<?php
require_once __DIR__ . '/api/config/Database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();

    $email = 'instructor@sena.edu.co';
    
    // 1. Obtener ID del instructor
    $stmt = $conn->prepare("SELECT id_usuario, nombre FROM usuarios WHERE correo = :email");
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $idUsuario = $user['id_usuario'];
        echo "Instructor encontrado: {$user['nombre']} (ID: $idUsuario)\n";

        // 2. Verificar si tiene asignaciones
        $stmtCheck = $conn->prepare("SELECT COUNT(*) as total FROM asignacion_instructores WHERE id_usuario = :id");
        $stmtCheck->execute([':id' => $idUsuario]);
        $count = $stmtCheck->fetch(PDO::FETCH_ASSOC)['total'];

        echo "Asignaciones actuales: $count\n";

        if ($count == 0) {
            echo "Creando asignaciones de prueba...\n";
            
            // Buscar una ficha existente
            $stmtFicha = $conn->query("SELECT numero_ficha FROM fichas LIMIT 1");
            $ficha = $stmtFicha->fetch(PDO::FETCH_ASSOC);
            
            if ($ficha) {
                $numFicha = $ficha['numero_ficha'];
                // Insertar asignaciones para hoy y mañana
                $sqlInsert = "INSERT INTO asignacion_instructores (id_usuario, numero_ficha, dias_formacion, hora_inicio, hora_fin) 
                              VALUES (:id, :ficha, :dia, '08:00', '12:00')";
                
                $stmtInsert = $conn->prepare($sqlInsert);
                
                // Hoy
                $hoy = date('Y-m-d');
                $stmtInsert->execute([':id' => $idUsuario, ':ficha' => $numFicha, ':dia' => $hoy]);
                
                // Mañana
                $manana = date('Y-m-d', strtotime('+1 day'));
                $stmtInsert->execute([':id' => $idUsuario, ':ficha' => $numFicha, ':dia' => $manana]);
                
                echo "Asignaciones creadas para la ficha $numFicha en $hoy y $manana.\n";
            } else {
                echo "Error: No hay fichas en el sistema para asignar.\n";
            }
        }
    } else {
        echo "Error: Usuario $email no encontrado.\n";
    }

    // 3. Verificar columnas de asistencias
    echo "\nVerificando esquema de asistencias:\n";
    $stmtSchema = $conn->query("PRAGMA table_info(asistencias)");
    $columns = $stmtSchema->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $col) {
        echo "- {$col['name']} ({$col['type']})\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
