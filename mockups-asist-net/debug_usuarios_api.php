<?php
// debug_usuarios_api.php
require_once __DIR__ . '/api/config/Database.php';

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $stmt = $conn->query("SELECT count(*) as total FROM usuarios");
    $total = $stmt->fetchColumn();
    
    echo "Total Usuarios en DB: $total\n";
    
    $stmt = $conn->query("SELECT * FROM usuarios LIMIT 3");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach($users as $u) {
        echo "- {$u['nombre']} ({$u['rol']})\n";
    }

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
?>
