<?php
require_once __DIR__ . '/api/config/Database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "=== Usuarios en Base de Datos ===\n";
    $stmt = $db->query("SELECT id_usuario, correo, password_hash, rol, estado FROM usuarios");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($users as $user) {
        echo "ID: " . $user['id_usuario'] . "\n";
        echo "Correo: " . $user['correo'] . "\n";
        echo "Rol: " . $user['rol'] . "\n";
        echo "Estado: " . $user['estado'] . "\n";
        echo "Hash: " . $user['password_hash'] . "\n";
        echo "-------------------\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
