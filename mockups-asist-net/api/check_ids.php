<?php
require_once __DIR__ . '/config/Database.php';

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $stmt = $conn->query("SELECT id_usuario, correo FROM usuarios LIMIT 10");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($users, JSON_PRETTY_PRINT);

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
?>
