<?php
require_once 'api/config/Database.php';
$db = new Database();
$stmt = $db->getConnection()->query('PRAGMA table_info(usuarios)');
echo "Columnas en tabla usuarios:\n";
foreach($stmt->fetchAll(PDO::FETCH_ASSOC) as $c) {
    echo "  - {$c['name']} ({$c['type']})\n";
}
?>
