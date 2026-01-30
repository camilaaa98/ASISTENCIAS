<?php
require_once 'api/config/Database.php';
$db = new Database();
$stmt = $db->getConnection()->query('PRAGMA table_info(horarios_formacion)');
echo "Columnas en horarios_formacion:\n";
foreach($stmt->fetchAll(PDO::FETCH_ASSOC) as $c) {
    echo "  - {$c['name']} ({$c['type']})\n";
}

echo "\nDatos de ejemplo:\n";
$stmt2 = $db->getConnection()->query('SELECT * FROM horarios_formacion LIMIT 5');
foreach($stmt2->fetchAll(PDO::FETCH_ASSOC) as $row) {
    print_r($row);
}
?>
