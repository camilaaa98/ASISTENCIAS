<?php
require_once 'api/config/Database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    echo "=== ESTRUCTURA DE TABLA USUARIOS ===\n\n";
    
    // Ver estructura de la tabla
    $stmt = $conn->query("PRAGMA table_info(usuarios)");
    $columns = $stmt->fetchAll();
    
    echo "Columnas de la tabla 'usuarios':\n";
    foreach ($columns as $col) {
        echo "  - {$col['name']} ({$col['type']})" . ($col['pk'] ? ' [PK]' : '') . "\n";
    }
    
    echo "\n=== USUARIOS EXISTENTES ===\n\n";
    
    // Ver todos los usuarios (primeros 5)
    $stmt = $conn->query("SELECT * FROM usuarios LIMIT 5");
    $users = $stmt->fetchAll();
    
    foreach ($users as $user) {
        echo "Usuario:\n";
        foreach ($user as $key => $value) {
            if (!is_numeric($key)) {
                echo "  $key: $value\n";
            }
        }
        echo "\n";
    }
    
    echo "=== BUSCANDO admin@sena.edu.co ===\n\n";
    $stmt = $conn->prepare("SELECT * FROM usuarios WHERE correo = ?");
    $stmt->execute(['admin@sena.edu.co']);
    $admin = $stmt->fetch();
    
    if ($admin) {
        echo "✓ Usuario encontrado:\n";
        foreach ($admin as $key => $value) {
            if (!is_numeric($key)) {
                echo "  $key: $value\n";
            }
        }
    } else {
        echo "✗ Usuario NO encontrado\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
