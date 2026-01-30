<?php
// Script de Emergencia para Restablecer Admin
// Acceder vía navegador: http://localhost/.../emergency_reset.php

header('Content-Type: text/html; charset=utf-8');
require_once __DIR__ . '/api/config/Database.php';

echo "<h1>Restablecimiento de Emergencia</h1>";

try {
    $db = new Database();
    $conn = $db->getConnection();
    echo "<p>✅ Conexión a BD exitosa: " . htmlspecialchars($db->getDbPath()) . "</p>";

    $nuevoPass = 'admin123';
    $nuevoHash = password_hash($nuevoPass, PASSWORD_DEFAULT);

    // 1. Verificar si existe admin
    $stmt = $conn->prepare("SELECT * FROM usuarios WHERE correo = ?");
    $stmt->execute(['admin@sena.edu.co']);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        echo "<p>Usuario Admin encontrado (ID: {$user['id_usuario']}).</p>";
        
        // 2. Actualizar Password
        $update = $conn->prepare("UPDATE usuarios SET password_hash = ?, estado = 'activo' WHERE id_usuario = ?");
        $update->execute([$nuevoHash, $user['id_usuario']]);
        
        echo "<p>✅ Contraseña actualizada a: <strong>$nuevoPass</strong></p>";
        echo "<p>✅ Estado forzado a: <strong>activo</strong></p>";
        
        // 3. Verificación inmediata
        $check = $conn->prepare("SELECT password_hash FROM usuarios WHERE id_usuario = ?");
        $check->execute([$user['id_usuario']]);
        $storedHash = $check->fetchColumn();
        
        if (password_verify($nuevoPass, $storedHash)) {
            echo "<h3>✅ VERIFICACIÓN EXITOSA: La contraseña coincide con el hash en BD.</h3>";
        } else {
            echo "<h3>❌ ERROR CRÍTICO: La verificación de hash falló justo después de actualizar. Posible problema de versión PHP o corrupción.</h3>";
        }

    } else {
        echo "<p>❌ Usuario admin@sena.edu.co NO encontrado. Creándolo...</p>";
        $insert = $conn->prepare("INSERT INTO usuarios (nombre, apellido, correo, password_hash, rol, estado, documento) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $insert->execute(['Administrador', 'Sistema', 'admin@sena.edu.co', $nuevoHash, 'admin', 'activo', 'ADMIN001']);
        echo "<p>✅ Usuario Admin creado exitosamente.</p>";
    }

} catch (Exception $e) {
    echo "<h2>❌ Error Fatal: " . $e->getMessage() . "</h2>";
}
?>
