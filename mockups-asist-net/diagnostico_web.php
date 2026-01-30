<?php
// Diagnóstico Web de Base de Datos
header('Content-Type: application/json');

require_once __DIR__ . '/api/config/Database.php';

$response = [];

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $response['db_path_resolved'] = $db->getDbPath();
    $response['file_exists'] = file_exists($db->getDbPath());
    $response['file_size'] = file_exists($db->getDbPath()) ? filesize($db->getDbPath()) : 0;
    
    // Contar usuarios
    $stmt = $conn->query("SELECT count(*) FROM usuarios");
    $response['user_count'] = $stmt->fetchColumn();
    
    // Buscar admin
    $stmt = $conn->query("SELECT * FROM usuarios WHERE correo = 'admin@sena.edu.co'");
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        $response['admin_found'] = true;
        $response['admin_hash_prefix'] = substr($user['password_hash'], 0, 10);
    } else {
        $response['admin_found'] = false;
    }
    
    // Prueba de escritura (para verificar permisos)
    try {
        $dbDir = dirname($db->getDbPath());
        $response['dir_writable'] = is_writable($dbDir);
        $response['db_writable'] = is_writable($db->getDbPath());
    } catch (Exception $ex) {
        $response['permissions_error'] = $ex->getMessage();
    }

} catch (Exception $e) {
    $response['error'] = $e->getMessage();
}

echo json_encode($response, JSON_PRETTY_PRINT);
?>
