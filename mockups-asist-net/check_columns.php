<?php
try {
    $dbPath = dirname(__DIR__) . '/database/Asistnet.db';
    $db = new PDO("sqlite:$dbPath");
    
    echo "--- Columns for biometria_aprendices ---\n";
    $stmt = $db->query("PRAGMA table_info('biometria_aprendices')");
    $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
    print_r($cols);

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
