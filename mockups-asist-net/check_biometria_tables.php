<?php
require_once __DIR__ . '/api/config/Database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    $tables = ['biometria_usuarios', 'biometria_aprendices'];
    
    foreach ($tables as $table) {
        echo "Checking table: $table\n";
        $stmt = $conn->query("SELECT name FROM sqlite_master WHERE type='table' AND name='$table'");
        if ($stmt->fetch()) {
            echo "  - Exists.\n";
            $stmtInfo = $conn->query("PRAGMA table_info($table)");
            $columns = $stmtInfo->fetchAll(PDO::FETCH_ASSOC);
            foreach ($columns as $col) {
                echo "    - {$col['name']} ({$col['type']})\n";
            }
        } else {
            echo "  - DOES NOT EXIST.\n";
        }
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
