<?php
require_once 'api/config/Database.php';

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    echo "=== USUARIOS EN LA BASE DE DATOS ===\n\n";
    
    $stmt = $conn->query("SELECT correo, rol, estado FROM usuarios");
    $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($usuarios as $u) {
        echo "Usuario: " . $u['correo'] . "\n";
        echo "Rol: " . $u['rol'] . "\n";
        echo "Estado: " . $u['estado'] . "\n";
        echo "Contraseña: " . ($u['rol'] === 'instructor' ? '123456' : 'verificar en BD') . "\n";
        echo "---\n";
    }
    
    echo "\n=== ESTADÍSTICAS ===\n";
    $stmt = $conn->query("SELECT COUNT(*) as total FROM aprendices");
    echo "Aprendices: " . $stmt->fetch()['total'] . "\n";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
?>
