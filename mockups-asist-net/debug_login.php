<?php
require_once __DIR__ . '/api/config/Database.php';

echo "<h2>Diagnóstico de Login</h2>";

try {
    $database = new Database();
    $conn = $database->getConnection();
    echo "Conexión a BD exitosa.<br>";

    // 1. Verificar tabla usuarios
    echo "<h3>Tabla usuarios:</h3>";
    $stmt = $conn->query("PRAGMA table_info(usuarios)");
    $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (empty($cols)) {
        echo "<span style='color:red'>No existe!</span><br>";
    } else {
        foreach ($cols as $col) {
            echo " - " . $col['name'] . " (" . $col['type'] . ")<br>";
        }
    }

    // 2. Verificar tabla instructores
    echo "<h3>Tabla instructores:</h3>";
    $stmt = $conn->query("PRAGMA table_info(instructores)");
    $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (empty($cols)) {
        echo "<span style='color:red'>No existe!</span><br>";
    } else {
        foreach ($cols as $col) {
            echo " - " . $col['name'] . " (" . $col['type'] . ")<br>";
        }
    }

    // 3. Verificar tabla logs
    echo "<h3>Tabla logs:</h3>";
    $stmt = $conn->query("PRAGMA table_info(logs)");
    $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (empty($cols)) {
        echo "<span style='color:red'>No existe!</span><br>";
        // Intentar crearla si no existe, ya que el login la usa
        $conn->exec("CREATE TABLE IF NOT EXISTS logs (
            id_log INTEGER PRIMARY KEY AUTOINCREMENT,
            id_usuario TEXT,
            accion TEXT,
            fecha DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
        echo "Intenté crear la tabla logs.<br>";
    } else {
        foreach ($cols as $col) {
            echo " - " . $col['name'] . " (" . $col['type'] . ")<br>";
        }
    }

    // 4. Probar búsqueda de usuario admin
    echo "<h3>Prueba de consulta usuario:</h3>";
    $correo = 'admin@sena.edu.co'; // Asumiendo un correo por defecto
    // Buscar cualquier usuario para probar
    $stmt = $conn->query("SELECT * FROM usuarios LIMIT 1");
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        echo "Usuario encontrado: " . $user['correo'] . " (Rol: " . $user['rol'] . ")<br>";
        echo "Hash: " . substr($user['password_hash'], 0, 10) . "...<br>";
    } else {
        echo "No hay usuarios en la BD.<br>";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
