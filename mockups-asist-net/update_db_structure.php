<?php
require_once 'api/config/Database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "Iniciando actualización de estructura de base de datos...\n\n";
    
    // 1. Actualizar tabla asignaciones_instructores para incluir horarios
    echo "1. Verificando tabla asignaciones_instructores...\n";
    $cols = $db->query("PRAGMA table_info(asignaciones_instructores)")->fetchAll(PDO::FETCH_COLUMN, 1);
    
    if (!in_array('dias_formacion', $cols)) {
        $db->exec("ALTER TABLE asignaciones_instructores ADD COLUMN dias_formacion TEXT"); // JSON: ["Lunes", "Miercoles"]
        echo "- Columna dias_formacion agregada.\n";
    }
    if (!in_array('hora_inicio', $cols)) {
        $db->exec("ALTER TABLE asignaciones_instructores ADD COLUMN hora_inicio TEXT");
        echo "- Columna hora_inicio agregada.\n";
    }
    if (!in_array('hora_fin', $cols)) {
        $db->exec("ALTER TABLE asignaciones_instructores ADD COLUMN hora_fin TEXT");
        echo "- Columna hora_fin agregada.\n";
    }
    
    // 2. Actualizar tabla asistencias para soporte biométrico
    echo "\n2. Verificando tabla asistencias...\n";
    $colsAsis = $db->query("PRAGMA table_info(asistencias)")->fetchAll(PDO::FETCH_COLUMN, 1);
    
    if (!in_array('origen_registro', $colsAsis)) {
        $db->exec("ALTER TABLE asistencias ADD COLUMN origen_registro TEXT DEFAULT 'Manual'"); // Manual, Biometrico
        echo "- Columna origen_registro agregada.\n";
    }
    if (!in_array('confianza_biometrica', $colsAsis)) {
        $db->exec("ALTER TABLE asistencias ADD COLUMN confianza_biometrica INTEGER DEFAULT 0"); // 0-100
        echo "- Columna confianza_biometrica agregada.\n";
    }
    
    // 3. Asegurar tabla biometria_aprendices (ya verificada, pero por seguridad)
    echo "\n3. Verificando tabla biometria_aprendices...\n";
    $db->exec("CREATE TABLE IF NOT EXISTS biometria_aprendices (
        id_biometria INTEGER PRIMARY KEY AUTOINCREMENT,
        documento_aprendiz INTEGER NOT NULL,
        datos_biometricos TEXT,
        tipo_biometria TEXT,
        fecha_registro TEXT DEFAULT CURRENT_TIMESTAMP,
        registrado_por INTEGER,
        FOREIGN KEY (documento_aprendiz) REFERENCES aprendices(documento),
        FOREIGN KEY (registrado_por) REFERENCES usuarios(id_usuario)
    )");
    echo "- Tabla biometria_aprendices verificada.\n";
    
    echo "\nActualización completada exitosamente.";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
