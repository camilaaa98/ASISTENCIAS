<?php
// Script simple para probar la actualización manual en cascada
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'api/config/Database.php';

$db = new Database();
$conn = $db->getConnection();

echo "=== TEST DE ACTUALIZACIÓN EN CASCADA ===\n\n";

// ID del usuario a probar (LUIS ALBERTO GUEVARA = 2)
$oldId = '2';
$newId = '31345789'; // Nuevo documento de prueba

try {
    $conn->beginTransaction();
    
    echo "1. Consultando usuario actual...\n";
    $stmt = $conn->prepare("SELECT * FROM usuarios WHERE id_usuario = :id");
    $stmt->execute([':id' => $oldId]);
    $usuario = $stmt->fetch();
    
    if (!$usuario) {
        die("ERROR: Usuario con ID $oldId no encontrado\n");
    }
    
    echo "   Usuario encontrado: {$usuario['nombre']} {$usuario['apellido']} - Rol: {$usuario['rol']}\n\n";
    
    // Verificar si el nuevo ID ya existe
    echo "2. Verificando si nuevo ID ya existe...\n";
    $checkStmt = $conn->prepare("SELECT COUNT(*) as count FROM usuarios WHERE id_usuario = :id");
    $checkStmt->execute([':id' => $newId]);
    $exists = $checkStmt->fetch()['count'];
    
    if ($exists > 0) {
        echo "   ADVERTENCIA: El ID $newId ya existe. Usando ID temporal: temp_$newId\n";
        $newId = "temp_$newId";
    } else {
        echo "   OK: El ID $newId está disponible\n\n";
    }
    
    // Actualizar tablas relacionadas
    if ($usuario['rol'] === 'instructor') {
        echo "3. Actualizando tabla instructores...\n";
        $updateInst = $conn->prepare("UPDATE instructores SET id_usuario = :new_id WHERE id_usuario = :old_id");
        $result = $updateInst->execute([':new_id' => $newId, ':old_id' => $oldId]);
        echo "   Resultado: " . ($result ? "OK" : "FALLÓ") . "\n";
        echo "   Filas afectadas: " . $updateInst->rowCount() . "\n\n";
    }
    
    echo "4. Actualizando tabla asignacion_instructores...\n";
    $updateAsig = $conn->prepare("UPDATE asignacion_instructores SET id_usuario = :new_id WHERE id_usuario = :old_id");
    $result = $updateAsig->execute([':new_id' => $newId, ':old_id' => $oldId]);
    echo "   Resultado: " . ($result ? "OK" : "FALLÓ") . "\n";
    echo "   Filas afectadas: " . $updateAsig->rowCount() . "\n\n";
    
    echo "5. Actualizando tabla usuarios...\n";
    $updateUser = $conn->prepare("UPDATE usuarios SET id_usuario = :new_id WHERE id_usuario = :old_id");
    $result = $updateUser->execute([':new_id' => $newId, ':old_id' => $oldId]);
    echo "   Resultado: " . ($result ? "OK" : "FALLÓ") . "\n";
    echo "   Filas afectadas: " . $updateUser->rowCount() . "\n\n";
    
    echo "6. Verificando cambio...\n";
    $verifyStmt = $conn->prepare("SELECT * FROM usuarios WHERE id_usuario = :id");
    $verifyStmt->execute([':id' => $newId]);
    $verificado = $verifyStmt->fetch();
    
    if ($verificado) {
        echo "   ✓ Usuario actualizado correctamente: {$verificado['nombre']} {$verificado['apellido']}\n\n";
    } else {
        echo "   ✗ ERROR: No se encontró el usuario con el nuevo ID\n\n";
    }
    
    $conn->rollback();
    echo "=== ROLLBACK EJECUTADO (prueba completada) ===\n";
    echo "Los cambios NO se guardaron en la BD.\n";
    
} catch (PDOException $e) {
    $conn->rollback();
    echo "\n!!! ERROR PDO !!!\n";
    echo "Código: " . $e->getCode() . "\n";
    echo "Mensaje: " . $e->getMessage() . "\n";
    echo "SQL State: " . $e->errorInfo[0] ?? 'N/A' . "\n";
} catch (Exception $e) {
    $conn->rollback();
    echo "\n!!! ERROR GENERAL !!!\n";
    echo "Mensaje: " . $e->getMessage() . "\n";
}
?>
