<?php
require_once __DIR__ . '/api/config/Database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    $sql = "SELECT nombre, apellido, documento, numero_ficha FROM aprendices WHERE nombre LIKE '%WILFER%' AND apellido LIKE '%ORTIZ%'";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Found " . count($results) . " records:\n";
    print_r($results);
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
