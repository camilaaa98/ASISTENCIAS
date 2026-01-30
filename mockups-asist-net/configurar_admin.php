<?php
require_once 'api/config/Database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    $correo = 'admin@sena.edu.co';
    $password = '123456';
    $passwordHash = password_hash($password, PASSWORD_BCRYPT);
    
    echo "=== CONFIGURACIÓN USUARIO ADMINISTRADOR ===\n\n";
    
    // Verificar si existe
    $stmt = $conn->prepare("SELECT * FROM usuarios WHERE correo = ?");
    $stmt->execute([$correo]);
    $existente = $stmt->fetch();
    
    if ($existente) {
        echo "Usuario existente encontrado:\n";
        echo "  ID: {$existente['id_usuario']}\n";
        echo "  Nombre: {$existente['nombre']}\n";
        echo "  Rol actual: {$existente['rol']}\n";
        echo "  Estado: {$existente['estado']}\n\n";
        
        // Actualizar solo la contraseña y estado (mantener rol existente si es administrador)
        $update = $conn->prepare("UPDATE usuarios SET password_hash = ?, estado = 'activo' WHERE correo = ?");
        $update->execute([$passwordHash, $correo]);
        
        echo "✓ Contraseña actualizada a: $password\n";
        echo "✓ Estado configurado como 'activo'\n";
        echo "✓ Rol mantenido como: {$existente['rol']}\n\n";
        
        // Verificar en tabla administracion
        $stmtAdmin = $conn->prepare("SELECT * FROM administracion WHERE id_usuario = ?");
        $stmtAdmin->execute([$existente['id_usuario']]);
        $adminEntry = $stmtAdmin->fetch();
        
        if (!$adminEntry) {
            $conn->prepare("INSERT INTO administracion (id_usuario) VALUES (?)")->execute([$existente['id_usuario']]);
            echo "✓ Agregado a tabla administracion\n\n";
        } else {
            echo "✓ Ya existe en tabla administracion\n\n";
        }
        
    } else {
        echo "Usuario NO encontrado. Creando nuevo usuario...\n\n";
        
        // Crear nuevo usuario con rol 'administrador'
        $insert = $conn->prepare("
            INSERT INTO usuarios (nombre, apellido, correo, password_hash, rol, estado, creado_en)
            VALUES (?, ?, ?, ?, ?, ?, datetime('now'))
        ");
        $insert->execute([
            'Administrador',
            'Sistema',
            $correo,
            $passwordHash,
            'administrador',
            'activo'
        ]);
        
        $userId = $conn->lastInsertId();
        
        // Agregar a tabla administracion
        $conn->prepare("INSERT INTO administracion (id_usuario) VALUES (?)")->execute([$userId]);
        
        echo "✓ Usuario creado exitosamente\n";
        echo "  ID: $userId\n";
        echo "  Nombre: Administrador Sistema\n";
        echo "  Correo: $correo\n";
        echo "  Rol: administrador\n";
        echo "  Estado: activo\n\n";
    }
    
    echo "=== CREDENCIALES FINALES ===\n\n";
    echo "URL: http://localhost/YanguasEjercicios/mockups-asist-net/mockups-asist-net/login.html\n";
    echo "Correo: $correo\n";
    echo "Contraseña: $password\n\n";
    
    // Verificar que funciona
    echo "=== VERIFICACIÓN DE AUTENTICACIÓN ===\n\n";
    $stmt = $conn->prepare("SELECT * FROM usuarios WHERE correo = ?");
    $stmt->execute([$correo]);
    $user = $stmt->fetch();
    
    if (password_verify($password, $user['password_hash'])) {
        echo "✓ Hash de contraseña verificado correctamente\n";
        echo "✓ Rol: {$user['rol']}\n";
        echo "✓ Estado: {$user['estado']}\n";
        echo "✓ El login debería funcionar ahora\n";
    } else {
        echo "✗ Error en la verificación del hash\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
}
?>
