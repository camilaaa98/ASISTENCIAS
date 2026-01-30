<?php
require_once __DIR__ . '/api/config/Database.php';

try {
    $db = new Database();
    $conn = $db->getConnection();

    echo "=== COLUMNAS DE asignacion_instructores ===\n";
    $stmt = $conn->query("PRAGMA table_info(asignacion_instructores)");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    print_r($columns);

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
