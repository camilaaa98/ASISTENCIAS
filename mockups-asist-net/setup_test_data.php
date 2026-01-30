<?php
try {
    // Conectar a la DB real
    $dbPath = dirname(__DIR__) . '/database/Asistnet.db';
    $db = new PDO("sqlite:$dbPath");
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $ficha = '2995479';
    $diaSemana = date('N');
    
    // Verificar si la ficha existe
    $stmt = $db->prepare("SELECT count(*) FROM fichas WHERE numero_ficha = ?");
    $stmt->execute([$ficha]);
    if ($stmt->fetchColumn() > 0) {
        echo "Ficha $ficha existe.\n";
        
        // Verificar si ya tiene horario para hoy
        $stmtH = $db->prepare("SELECT count(*) FROM horarios_formacion WHERE numero_ficha = ? AND dia_semana = ?");
        $stmtH->execute([$ficha, $diaSemana]);
        
        if ($stmtH->fetchColumn() == 0) {
            // Insertar horario
            // Necesitamos un instructor válido. Usaremos el 2 (que usé en verify_api) o el primero que encontremos.
            $idInstructor = 2; 
            
            $sql = "INSERT INTO horarios_formacion (numero_ficha, id_instructor, dia_semana, hora_inicio, hora_fin, jornada) 
                    VALUES (?, ?, ?, '06:00', '23:59', 'Diurna')"; // Horario amplio para asegurar que 'ahora' esté dentro
            $stmtInsert = $db->prepare($sql);
            $stmtInsert->execute([$ficha, $idInstructor, $diaSemana]);
            echo "Horario insertado para ficha $ficha, dia $diaSemana.\n";
        } else {
            echo "La ficha $ficha ya tiene horario para el dia $diaSemana.\n";
        }
    } else {
        echo "La ficha $ficha NO existe en la DB.\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
