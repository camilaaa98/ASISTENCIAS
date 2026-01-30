<?php
// Script de rastreo profundo para Login 401
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/api/config/Database.php';

echo "=== TRACE LOGIN INICIO ===\n";

$correo = 'admin@sena.edu.co';
$password = 'admin123';

echo "Probando credenciales: $correo / $password\n";

try {
    $db = new Database();
    $conn = $db->getConnection();
    echo "1. Conexión DB: OK\n";
    
    // 1. Buscar Usuario
    $stmt = $conn->prepare("SELECT * FROM usuarios WHERE correo = ?");
    $stmt->execute([$correo]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        die("❌ 2. Usuario NO ENCONTRADO en DB.\n");
    }
    echo "2. Usuario encontrado: ID {$user['id_usuario']}, Rol {$user['rol']}\n";
    
    // 2. Revisar Estado
    echo "3. Estado en DB: '{$user['estado']}'\n";
    $estadoValido = ($user['estado'] == 1 || $user['estado'] === '1' || strtolower($user['estado']) === 'activo');
    if (!$estadoValido) {
        die("❌ Estado inválido. Se esperaba 1 o 'activo'.\n");
    }
    echo "   -> Validación de estado: OK\n";
    
    // 3. Revisar Password
    echo "4. Hash en DB: {$user['password_hash']}\n";
    echo "   Recalculando verify...\n";
    $verify = password_verify($password, $user['password_hash']);
    
    if ($verify) {
        echo "✅ password_verify dice: TRUE (Coinciden)\n";
    } else {
        echo "❌ password_verify dice: FALSE (No coinciden)\n";
        
        // Prueba de fallback (texto plano)
        if ($password === $user['password_hash']) {
            echo "⚠️ Coincide como texto plano (Inseguro pero funcional para debug)\n";
        } else {
            echo "❌ Tampoco coincide como texto plano.\n";
        }
    }

} catch (Exception $e) {
    echo "EXCEPCIÓN: " . $e->getMessage() . "\n";
}
?>
