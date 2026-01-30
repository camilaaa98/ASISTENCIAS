<?php
require_once 'api/config/Database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "Iniciando actualización de estructura para Biometría de Instructores...\n\n";
    
    // Crear tabla biometria_usuarios
    $sql = "CREATE TABLE IF NOT EXISTS biometria_usuarios (
        id_biometria INTEGER PRIMARY KEY AUTOINCREMENT,
        id_usuario INTEGER NOT NULL,
        datos_biometricos TEXT,
        fecha_registro TEXT DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
    )";
    
    $db->exec($sql);
    echo "- Tabla biometria_usuarios creada/verificada.\n";
    
    echo "\nActualización completada exitosamente.";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
