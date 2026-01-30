<?php
/**
 * Endpoint de depuración para ver exactamente qué está fallando
 */
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'api/config/Database.php';

// Simular el PUT que está fallando
$id = '2'; // LUIS ALBERTO GUEVARA
$nuevoDocumento = '31345789';

$db = new Database();
$conn = $db->getConnection();

$resultado = [
    'pasos' => [],
    'error' => null
];

try {
    $resultado['pasos'][] = "1. Iniciando transacción";
    $conn->beginTransaction();
    
    $resultado['pasos'][] = "2. Deshabilitando foreign keys";
    $conn->exec('PRAGMA foreign_keys = OFF');
    
    // Verificar que se deshabilitaron
    $fkStatus = $conn->query('PRAGMA foreign_keys')->fetch()[0];
    $resultado['pasos'][] = "3. FK Status: " . ($fkStatus ? 'ON' : 'OFF');
    
    $resultado['pasos'][] = "4. Verificando usuario actual";
    $stmt = $conn->prepare("SELECT * FROM usuarios WHERE id_usuario = ?");
    $stmt->execute([$id]);
    $usuario = $stmt->fetch();
    $resultado['usuario_actual'] = $usuario;
    
    $resultado['pasos'][] = "5. Actualizando instructores";
    $updateInst = $conn->prepare("UPDATE instructores SET id_usuario = ? WHERE id_usuario = ?");
    $updateInst->execute([$nuevoDocumento, $id]);
    $resultado['pasos'][] = "   - Filas actualizadas: " . $updateInst->rowCount();
    
    $resultado['pasos'][] = "6. Actualizando asignacion_instructores";
    $updateAsig = $conn->prepare("UPDATE asignacion_instructores SET id_usuario = ? WHERE id_usuario = ?");
    $updateAsig->execute([$nuevoDocumento, $id]);
    $resultado['pasos'][] = "   - Filas actualizadas: " . $updateAsig->rowCount();
    
    $resultado['pasos'][] = "7. Actualizando usuarios";
    $updateUser = $conn->prepare("UPDATE usuarios SET id_usuario = ? WHERE id_usuario = ?");
    $updateUser->execute([$nuevoDocumento, $id]);
    $resultado['pasos'][] = "   - Filas actualizadas: " . $updateUser->rowCount();
    
    $resultado['pasos'][] = "8. Verificando actualización";
    $verifyStmt = $conn->prepare("SELECT * FROM usuarios WHERE id_usuario = ?");
    $verifyStmt->execute([$nuevoDocumento]);
    $usuarioNuevo = $verifyStmt->fetch();
    $resultado['usuario_nuevo'] = $usuarioNuevo;
    
    $resultado['pasos'][] = "9. Haciendo ROLLBACK (es prueba)";
    $conn->rollback();
    
    $resultado['pasos'][] = "10. Rehabilitando foreign keys";
    $conn->exec('PRAGMA foreign_keys = ON');
    
    $resultado['success'] = true;
    $resultado['mensaje'] = "La actualización FUNCIONA correctamente en prueba";
    
} catch (Exception $e) {
    $conn->rollback();
    $conn->exec('PRAGMA foreign_keys = ON');
    $resultado['success'] = false;
    $resultado['error'] = $e->getMessage();
    $resultado['codigo'] = $e->getCode();
}

echo json_encode($resultado, JSON_PRETTY_PRINT);
?>
