<?php
try {
    $dbPath = __DIR__ . '/database/Asistnet.db';
    $db = new PDO("sqlite:$dbPath");
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Conectado a: $dbPath\n";
    
    $stmt = $db->query("SELECT type, name, tbl_name, sql FROM sqlite_master");
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($results as $row) {
        echo "Type: " . $row['type'] . "\n";
        echo "Name: " . $row['name'] . "\n";
        echo "SQL: " . $row['sql'] . "\n";
        echo "--------------------------------------------------\n";
    }
    
} catch(Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
