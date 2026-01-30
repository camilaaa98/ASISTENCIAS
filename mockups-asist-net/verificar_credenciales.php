<?php
require_once 'api/config/Database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    echo "=== VERIFICACIÓN DE CREDENCIALES ===\n\n";
    
    // Verificar usuarios administradores
    echo "1. Usuarios con rol 'admin' en tabla 'usuarios':\n";
    $stmt = $conn->query("SELECT id_usuario, nombre, correo, contrasena, rol FROM usuarios WHERE rol = 'admin'");
    $admins = $stmt->fetchAll();
    
    if (count($admins) > 0) {
        foreach ($admins as $admin) {
            echo "   - Correo: {$admin['correo']}\n";
            echo "     Nombre: {$admin['nombre']}\n";
            echo "     Contraseña (hash): {$admin['contrasena']}\n";
            echo "     ID: {$admin['id_usuario']}\n\n";
        }
    } else {
        echo "   No se encontraron usuarios con rol 'admin'\n\n";
    }
    
    // Verificar tabla administracion
    echo "2. Usuarios en tabla 'administracion':\n";
    $stmt = $conn->query("SELECT * FROM administracion");
    $adminTable = $stmt->fetchAll();
    
    if (count($adminTable) > 0) {
        foreach ($adminTable as $admin) {
            echo "   - ID Usuario: {$admin['id_usuario']}\n";
            // Buscar info completa en usuarios
            $userStmt = $conn->prepare("SELECT nombre, correo, contrasena FROM usuarios WHERE id_usuario = ?");
            $userStmt->execute([$admin['id_usuario']]);
            $user = $userStmt->fetch();
            if ($user) {
                echo "     Correo: {$user['correo']}\n";
                echo "     Nombre: {$user['nombre']}\n";
                echo "     Contraseña (hash): {$user['contrasena']}\n";
            }
            echo "\n";
        }
    } else {
        echo "   No se encontraron registros en administracion\n\n";
    }
    
    // Verificar si existe admin@sena.edu.co
    echo "3. Buscando admin@sena.edu.co:\n";
    $stmt = $conn->prepare("SELECT * FROM usuarios WHERE correo = ?");
    $stmt->execute(['admin@sena.edu.co']);
    $adminUser = $stmt->fetch();
    
    if ($adminUser) {
        echo "   ✓ Usuario encontrado\n";
        echo "   Contraseña almacenada: {$adminUser['contrasena']}\n";
        echo "   Verificando '123': " . (password_verify('123', $adminUser['contrasena']) ? "✓ CORRECTO" : "✗ INCORRECTO") . "\n";
    } else {
        echo "   ✗ Usuario NO encontrado - necesita ser creado\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
