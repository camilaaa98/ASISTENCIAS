<?php
require_once __DIR__ . '/config/Database.php';

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $schema = [];
    
    $stmt = $conn->query("PRAGMA table_info(usuarios)");
    $schema['usuarios'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $conn->query("PRAGMA table_info(instructores)");
    $schema['instructores'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $conn->query("SELECT * FROM instructores LIMIT 1");
    $schema['sample_instructor'] = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode($schema, JSON_PRETTY_PRINT);

} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>
