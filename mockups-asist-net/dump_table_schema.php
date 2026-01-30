<?php
try {
    $dbPath = dirname(__DIR__) . '/database/Asistnet.db';
    $db = new PDO("sqlite:$dbPath");
    
    $tables = ['usuarios', 'biometria_usuarios'];
    
    foreach ($tables as $table) {
        echo "--- Schema for $table ---\n";
        $stmt = $db->query("SELECT sql FROM sqlite_master WHERE type='table' AND name='$table'");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            echo $row['sql'] . "\n\n";
        } else {
            echo "Table $table not found.\n\n";
        }
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
