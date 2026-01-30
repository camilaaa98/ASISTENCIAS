<?php
/**
 * Prueba directa de guardado de biometría
 */

require_once 'api/config/Database.php';

$db = new Database();
$conn = $db->getConnection();

// Datos de prueba
$id_usuario = '999999999'; // ID de prueba
$embedding_fake = base64_encode(str_repeat('X', 512)); // Embedding de prueba

echo "=== PRUEBA DE GUARDADO ===\n\n";
echo "ID Usuario: $id_usuario\n";
echo "Tamaño embedding: 512 bytes\n\n";

try {
    // Activar WAL
    $conn->exec('PRAGMA journal_mode = WAL;');
    $conn->exec('PRAGMA busy_timeout = 30000;');
    
    // Iniciar transacción
    $conn->beginTransaction();
    
    // Verificar si existe
    $stmt = $conn->prepare("SELECT id_biometria FROM biometria_usuarios WHERE id_usuario = :id");
    $stmt->execute([':id' => $id_usuario]);
    $existe = $stmt->fetch();
    
    if ($existe) {
        $sql = "UPDATE biometria_usuarios SET 
                embedding_facial = :embedding,
                ultima_actualizacion = CURRENT_TIMESTAMP
                WHERE id_usuario = :id";
        echo "Modo: ACTUALIZACIÓN\n";
    } else {
        $sql = "INSERT INTO biometria_usuarios (id_usuario, embedding_facial) VALUES (:id, :embedding)";
        echo "Modo: INSERCIÓN\n";
    }
    
    $stmt = $conn->prepare($sql);
    $stmt->bindValue(':id', $id_usuario, PDO::PARAM_STR);
    $stmt->bindValue(':embedding', base64_decode($embedding_fake), PDO::PARAM_LOB);
    $stmt->execute();
    
    $conn->commit();
    
    echo "\n✓ GUARDADO EXITOSO\n";
    echo "✓ La biometría se puede guardar correctamente\n\n";
    
    // Limpiar prueba
    $conn->exec("DELETE FROM biometria_usuarios WHERE id_usuario = '$id_usuario'");
    echo "✓ Registro de prueba eliminado\n";
    
} catch (Exception $e) {
    $conn->rollBack();
    echo "\n✗ ERROR: " . $e->getMessage() . "\n";
    echo "\nEsto significa que la BD está bloqueada.\n";
    echo "Cierra TODAS las pestañas del navegador y vuelve a intentar.\n";
}
