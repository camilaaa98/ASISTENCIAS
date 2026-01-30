<?php
try {
    $dbPath = dirname(__DIR__) . '/database/Asistnet.db';
    echo "Listing tables from: $dbPath\n";
    $db = new PDO("sqlite:$dbPath");
    $stmt = $db->query("SELECT name FROM sqlite_master WHERE type='table'");
    print_r($stmt->fetchAll(PDO::FETCH_COLUMN));
} catch(Exception $e) {
    echo $e->getMessage();
}
?>
