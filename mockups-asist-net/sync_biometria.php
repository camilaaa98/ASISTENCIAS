<?php
/**
 * Script de sincronización automática
 * Mueve las biometrías de archivos backup a la base de datos
 */

require_once 'api/config/Database.php';

$backupDir = __DIR__ . '/backup_biometria';

if (!file_exists($backupDir)) {
    echo "No hay backups pendientes.\n";
    exit;
}

$db = new Database();
$conn = $db->getConnection();

// Activar WAL mode
try {
    $conn->exec('PRAGMA journal_mode = WAL;');
} catch (Exception $e) {
    // Ignorar
}

$archivos = glob($backupDir . '/*.json');

if (empty($archivos)) {
    echo "No hay backups pendientes.\n";
    exit;
}

echo "=== SINCRONIZANDO BIOMETRÍAS ===\n\n";
echo "Backups encontrados: " . count($archivos) . "\n\n";

$sincronizados = 0;
$errores = 0;

foreach ($archivos as $archivo) {
    $data = json_decode(file_get_contents($archivo), true);
    
    if (!$data) {
        echo "✗ Error leyendo: " . basename($archivo) . "\n";
        $errores++;
        continue;
    }
    
    $tipo = $data['tipo'];
    $id = $data['id'];
    $embeddingBase64 = $data['embedding'];
    $embeddingBlob = base64_decode($embeddingBase64);
    
    // Determinar tabla
    if ($tipo === 'usuario') {
        $tabla = 'biometria_usuarios';
        $campoId = 'id_usuario';
    } else {
        $tabla = 'biometria_aprendices';
        $campoId = 'documento';
    }
    
    try {
        // Verificar si existe
        $sqlCheck = "SELECT id_biometria FROM $tabla WHERE $campoId = :id";
        $stmtCheck = $conn->prepare($sqlCheck);
        $stmtCheck->execute([':id' => $id]);
        $existe = $stmtCheck->fetch();
        
        if ($existe) {
            $sql = "UPDATE $tabla SET 
                    embedding_facial = :embedding,
                    ultima_actualizacion = CURRENT_TIMESTAMP
                    WHERE $campoId = :id";
        } else {
            $sql = "INSERT INTO $tabla ($campoId, embedding_facial) VALUES (:id, :embedding)";
        }
        
        $stmt = $conn->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_STR);
        $stmt->bindValue(':embedding', $embeddingBlob, PDO::PARAM_LOB);
        $stmt->execute();
        
        // Eliminar backup
        unlink($archivo);
        
        echo "✓ Sincronizado: $tipo - $id\n";
        $sincronizados++;
        
    } catch (Exception $e) {
        echo "✗ Error con $tipo - $id: " . $e->getMessage() . "\n";
        $errores++;
    }
}

echo "\n=== RESUMEN ===\n";
echo "Sincronizados: $sincronizados\n";
echo "Errores: $errores\n";
