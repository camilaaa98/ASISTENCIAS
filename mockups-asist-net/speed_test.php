<?php
$start = microtime(true);
require_once __DIR__ . '/api/config/Database.php';

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Test simple query
    $conn->query("SELECT 1");
    
    // Test user query
    $stmt = $conn->prepare("SELECT id_usuario FROM usuarios WHERE correo = ?");
    $stmt->execute(['admin@sena.edu.co']);
    $user = $stmt->fetch();
    
    $end = microtime(true);
    $duration = round(($end - $start) * 1000, 2);
    
    echo "Tiempo de respuesta: {$duration} ms\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
