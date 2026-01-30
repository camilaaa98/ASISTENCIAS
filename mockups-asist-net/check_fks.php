<?php
try {
    $dbPath = dirname(__DIR__) . '/database/Asistnet.db';
    $db = new PDO("sqlite:$dbPath");
    
    echo "--- FK List for aprendices ---\n";
    $stmt = $db->query("PRAGMA foreign_key_list('aprendices')");
    $fks = $stmt->fetchAll(PDO::FETCH_ASSOC);
    print_r($fks);
    
    echo "--- FK List for biometria_aprendices ---\n";
    $stmt = $db->query("PRAGMA foreign_key_list('biometria_aprendices')");
    $fks = $stmt->fetchAll(PDO::FETCH_ASSOC);
    print_r($fks);

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
