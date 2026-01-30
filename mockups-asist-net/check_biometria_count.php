<?php
require_once __DIR__ . '/api/config/Database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    $tables = ['biometria_usuarios', 'biometria_aprendices'];
    
    foreach ($tables as $table) {
        $stmt = $conn->query("SELECT COUNT(*) as count FROM $table");
        $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        echo "$table: $count records\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
