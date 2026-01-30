<?php
// Script Global de Reinicio de Contraseñas
// Establece la contraseña '123456' para TODOS los usuarios.

require_once __DIR__ . '/api/config/Database.php';

echo "=== INICIANDO REINICIO GLOBAL DE CONTRASEÑAS ===\n";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Hash para '123456'
    $newPassword = '123456';
    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
    
    // 1. Actualizar todos los usuarios
    $sql = "UPDATE usuarios SET password_hash = :hash, estado = 'activo'";
    $stmt = $conn->prepare($sql);
    $result = $stmt->execute([':hash' => $newHash]);
    
    $count = $stmt->rowCount();
    
    if ($result) {
        echo "✅ ÉXITO: Se actualizaron $count usuarios.\n";
        echo "   La contraseña para TODOS es ahora: $newPassword\n";
    } else {
        echo "⚠️ ALERTA: No se actualizaron registros (¿tabla vacía?).\n";
    }

    // 2. Verificar Admin específicamente
    $stmt = $conn->query("SELECT * FROM usuarios WHERE correo = 'admin@sena.edu.co'");
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($admin) {
        echo "   - Admin verificado: {$admin['correo']} [ACTIVO]\n";
    } else {
        echo "   - [!] PRECAUCIÓN: No existe el usuario admin@sena.edu.co. Creándolo...\n";
        $insert = $conn->prepare("INSERT INTO usuarios (nombre, apellido, correo, password_hash, rol, estado, documento) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $insert->execute(['Administrador', 'Sistema', 'admin@sena.edu.co', $newHash, 'admin', 'activo', 'ADMIN001']);
        echo "   - Admin creado exitosamente con clave $newPassword.\n";
    }

    echo "\n=== PROCESO COMPLETADO ===\n";

} catch (Exception $e) {
    echo "❌ ERROR FATAL: " . $e->getMessage() . "\n";
}
?>
