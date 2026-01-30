<?php
require_once __DIR__ . '/config/Database.php';

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $stmt = $conn->query("PRAGMA table_info(instructores)");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $colNames = array_map(function($c) { return $c['name']; }, $columns);
    echo "COLUMNAS_INTRUCTORES: " . implode(", ", $colNames);

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
?>
