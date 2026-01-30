<?php
try {
    // Ruta correcta a la base de datos real (directorio padre)
    $dbPath = dirname(__DIR__) . '/database/Asistnet.db';
    echo "Conectando a base de datos real: $dbPath\n";
    $db = new PDO("sqlite:$dbPath");
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Crear tabla horarios_formacion
    $sql = "CREATE TABLE IF NOT EXISTS horarios_formacion (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        numero_ficha TEXT NOT NULL,
        id_instructor INTEGER NOT NULL,
        dia_semana INTEGER NOT NULL, -- 1=Lunes, 7=Domingo
        hora_inicio TIME NOT NULL,
        hora_fin TIME NOT NULL,
        jornada TEXT, -- 'Diurna', 'Tarde', 'Nocturna'
        FOREIGN KEY (numero_ficha) REFERENCES fichas(numero_ficha),
        FOREIGN KEY (id_instructor) REFERENCES usuarios(id_usuario)
    )";
    
    $db->exec($sql);
    echo "Tabla 'horarios_formacion' creada o verificada exitosamente.\n";

    // Insertar datos de prueba para hoy (si es necesario para pruebas inmediatas)
    // Obtenemos el día de la semana actual (1=Lunes, 7=Domingo)
    $diaSemana = date('N');
    
    // Verificar si ya hay datos para evitar duplicados masivos en pruebas
    $stmt = $db->query("SELECT COUNT(*) FROM horarios_formacion");
    if ($stmt->fetchColumn() == 0) {
        echo "Insertando datos de prueba...\n";
        // Asumiendo que existe al menos una ficha y un instructor. 
        // Intentaremos obtener un instructor y una ficha existentes.
        $stmtInst = $db->query("SELECT id_usuario FROM usuarios WHERE rol='instructor' LIMIT 1");
        $idInstructor = $stmtInst->fetchColumn();
        
        $stmtFicha = $db->query("SELECT numero_ficha FROM fichas LIMIT 1");
        $ficha = $stmtFicha->fetchColumn();

        if ($idInstructor && $ficha) {
            $sqlInsert = "INSERT INTO horarios_formacion (numero_ficha, id_instructor, dia_semana, hora_inicio, hora_fin, jornada) 
                          VALUES (:ficha, :inst, :dia, '06:00', '12:00', 'Diurna')";
            $stmtInsert = $db->prepare($sqlInsert);
            $stmtInsert->execute([':ficha' => $ficha, ':inst' => $idInstructor, ':dia' => $diaSemana]);
            echo "Dato de prueba insertado para Ficha: $ficha, Instructor: $idInstructor, Día: $diaSemana\n";
        } else {
            echo "No se encontraron instructores o fichas para crear datos de prueba.\n";
        }
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
