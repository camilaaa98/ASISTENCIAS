<?php
// Script de Restauración de Emergencia de Base de Datos
// Crea database/Asistnet.db y las tablas esenciales

$dbDir = __DIR__ . '/database';
if (!file_exists($dbDir)) {
    mkdir($dbDir, 0777, true);
}

$dbFile = $dbDir . '/Asistnet.db';

try {
    $db = new PDO("sqlite:$dbFile");
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Base de datos creada/conectada en: $dbFile\n\n";

    // 1. Tabla USUARIOS
    $db->exec("DROP TABLE IF EXISTS usuarios");
    $db->exec("CREATE TABLE usuarios (
        id_usuario INTEGER PRIMARY KEY AUTOINCREMENT,
        nombre TEXT NOT NULL,
        apellido TEXT NOT NULL,
        correo TEXT UNIQUE NOT NULL,
        password_hash TEXT NOT NULL,
        rol TEXT NOT NULL,
        estado TEXT DEFAULT 'activo',
        documento TEXT
    )");
    echo "Tabla 'usuarios' creada.\n";

    // 2. Tabla FICHAS
    $db->exec("DROP TABLE IF EXISTS fichas");
    $db->exec("CREATE TABLE fichas (
        numero_ficha TEXT PRIMARY KEY,
        id_programa TEXT,
        jornada TEXT,
        instructor_lider TEXT,
        FOREIGN KEY (instructor_lider) REFERENCES usuarios(id_usuario)
    )");
    echo "Tabla 'fichas' creada.\n";

    // 3. Tabla ASIGNACION_INSTRUCTORES
    $db->exec("DROP TABLE IF EXISTS asignacion_instructores");
    $db->exec("CREATE TABLE asignacion_instructores (
        id_asignacion INTEGER PRIMARY KEY AUTOINCREMENT,
        id_usuario INTEGER,
        numero_ficha TEXT,
        dias_formacion TEXT,
        hora_inicio TEXT,
        hora_fin TEXT,
        FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario),
        FOREIGN KEY (numero_ficha) REFERENCES fichas(numero_ficha)
    )");
    echo "Tabla 'asignacion_instructores' creada.\n";

    // 4. Tabla PROGRAMAS_FORMACION
    $db->exec("DROP TABLE IF EXISTS programas_formacion");
    $db->exec("CREATE TABLE programas_formacion (
        codigo_programa TEXT PRIMARY KEY,
        nombre_programa TEXT,
        nivel_formacion TEXT
    )");
    echo "Tabla 'programas_formacion' creada.\n";

    // 5. Tabla APRENDICES
    $db->exec("DROP TABLE IF EXISTS aprendices");
    $db->exec("CREATE TABLE aprendices (
        documento TEXT PRIMARY KEY,
        nombre TEXT,
        apellido TEXT,
        correo TEXT,
        celular TEXT,
        numero_ficha TEXT,
        FOREIGN KEY (numero_ficha) REFERENCES fichas(numero_ficha)
    )");
    echo "Tabla 'aprendices' creada.\n";

    // 6. Tabla LOGS (requerida por Login)
    $db->exec("DROP TABLE IF EXISTS logs");
    $db->exec("CREATE TABLE logs (
        id_log INTEGER PRIMARY KEY AUTOINCREMENT,
        id_usuario INTEGER,
        accion TEXT,
        fecha DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    echo "Tabla 'logs' creada.\n";

    // 7. Tabla HORARIOS_FORMACION
    $db->exec("DROP TABLE IF EXISTS horarios_formacion");
    $db->exec("CREATE TABLE horarios_formacion (
        id_horario INTEGER PRIMARY KEY AUTOINCREMENT,
        numero_ficha TEXT,
        id_instructor INTEGER,
        dia_semana INTEGER,
        hora_inicio TEXT,
        hora_fin TEXT,
        jornada TEXT
    )");
    echo "Tabla 'horarios_formacion' creada.\n";

    // 8. Tabla INSTRUCTORES (Datos adicionales)
    $db->exec("DROP TABLE IF EXISTS instructores");
    $db->exec("CREATE TABLE instructores (
        id_usuario INTEGER PRIMARY KEY,
        profesion TEXT,
        tipo_contrato TEXT,
        FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
    )");
    echo "Tabla 'instructores' creada.\n";

    // INSERTAR DATOS INICIALES

    // Admin
    $passAdmin = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $db->prepare("INSERT INTO usuarios (nombre, apellido, correo, password_hash, rol, estado, documento) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute(['Administrador', 'Sistema', 'admin@sena.edu.co', $passAdmin, 'admin', 'activo', 'ADMIN001']);
    echo "Usuario Admin creado (user: admin@sena.edu.co, pass: admin123)\n";

    // Instructor
    $passInst = password_hash('instructor123', PASSWORD_DEFAULT);
    $stmt->execute(['Jose', 'Reinel', 'instructor@sena.edu.co', $passInst, 'instructor', 'activo', 'INST001']);
    $idInstructor = $db->lastInsertId();
    echo "Usuario Instructor creado (user: instructor@sena.edu.co, pass: instructor123)\n";

    // Insertar datos en tabla instructores
    $db->exec("INSERT INTO instructores (id_usuario, profesion, tipo_contrato) VALUES ($idInstructor, 'Ingeniero de Sistemas', 'Planta')");

    // Crear un programa y ficha de prueba
    $db->exec("INSERT INTO programas_formacion (codigo_programa, nombre_programa, nivel_formacion) VALUES ('P001', 'ADSO', 'Tecnologo')");
    $db->exec("INSERT INTO fichas (numero_ficha, id_programa, jornada, instructor_lider) VALUES ('2995479', 'P001', 'Diurna', $idInstructor)");
    echo "Datos de prueba (Programa/Ficha) insertados.\n";

    echo "\n=== Verificando inserción ===\n";
    $users = $db->query("SELECT * FROM usuarios")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($users as $u) {
        echo "User: {$u['correo']}, Rol: {$u['rol']}, PassHash: " . substr($u['password_hash'], 0, 10) . "...\n";
    }

    echo "\n=== RESTAURACIÓN COMPLETADA ===\n";

} catch (Exception $e) {
    echo "Error Fatal: " . $e->getMessage() . "\n";
}
?>
