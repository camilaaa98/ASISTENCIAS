<?php
require_once 'api/config/Database.php';

$database = new Database();
$db = $database->getConnection();

function printTableInfo($db, $tableName) {
    echo "Schema for '$tableName':\n";
    $stmt = $db->query("PRAGMA table_info($tableName)");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $col) {
        echo " - " . $col['name'] . " (" . $col['type'] . ")\n";
    }
    echo "\n";
}

printTableInfo($db, 'instructores');
printTableInfo($db, 'administrador');
printTableInfo($db, 'usuarios');
?>
