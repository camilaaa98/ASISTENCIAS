<?php
// fix_instructors_now.php
require_once __DIR__ . '/api/config/Database.php';

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // 1. Asegurar tabla instructores
    $conn->exec("CREATE TABLE IF NOT EXISTS instructores (
        id_instructor INTEGER PRIMARY KEY AUTOINCREMENT,
        id_usuario INTEGER NOT NULL,
        especialidad TEXT DEFAULT 'General',
        tipo_contrato TEXT DEFAULT 'Planta',
        FOREIGN KEY(id_usuario) REFERENCES usuarios(id_usuario)
    )");
    
    // 2. Buscar instructores huérfanos (Users que son instructor pero no estan en tabla instructores)
    $sql = "SELECT id_usuario, nombre FROM usuarios WHERE rol = 'instructor' 
            AND id_usuario NOT IN (SELECT id_usuario FROM instructores)";
    $missing = $conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($missing as $u) {
        $stmt = $conn->prepare("INSERT INTO instructores (id_usuario, especialidad) VALUES (?, 'General')");
        $stmt->execute([$u['id_usuario']]);
        echo "Reparado instructor: {$u['nombre']} (ID: {$u['id_usuario']})\n";
    }
    
    if (count($missing) === 0) {
        echo "Todos los instructores tienen perfil correcto.\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
