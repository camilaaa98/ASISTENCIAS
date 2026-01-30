<?php
ob_start();
echo "Current DIR: " . __DIR__ . "\n";

$paths = [
    'Local (Small)' => __DIR__ . '/database/Asistnet.db',
    'Parent (Real?)' => dirname(__DIR__) . '/database/Asistnet.db',
    'Database.php Path 1' => __DIR__ . '/api/config/../../../database/Asistnet.db',
    'Database.php Path 2' => __DIR__ . '/api/config/../../database/Asistnet.db',
];

foreach ($paths as $name => $path) {
    echo "Path ($name): $path\n";
    if (file_exists($path)) {
        echo "  -> EXISTS! Realpath: " . realpath($path) . "\n";
        echo "  -> Size: " . filesize($path) . "\n";
        try {
            $db = new PDO("sqlite:$path");
            $stmt = $db->query("SELECT * FROM horarios_formacion");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo "  -> Rows in horarios_formacion: " . count($rows) . "\n";
            foreach ($rows as $r) {
                echo "     -> Ficha: " . $r['numero_ficha'] . "\n";
            }
        } catch (Exception $e) {
            echo "  -> Error reading DB: " . $e->getMessage() . "\n";
        }
    } else {
        echo "  -> DOES NOT EXIST\n";
    }
    echo "--------------------------------------------------\n";
}
file_put_contents('check_db_log.txt', ob_get_clean());
?>
