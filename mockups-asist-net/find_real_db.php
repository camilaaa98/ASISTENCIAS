<?php
require_once 'api/config/Database.php';

class DebugDatabase extends Database {
    public function getDbFile() {
        // Reflection to access private property if needed, or just print from constructor if I could modify it.
        // But since I can't easily modify the class without potentially breaking things or reloading, 
        // I will copy the logic from Database.php to see what it finds.
        
        $possiblePaths = [
            __DIR__ . '/api/config/../../../database/Asistnet.db',
            __DIR__ . '/api/config/../../database/Asistnet.db',
            dirname(__DIR__) . '/database/Asistnet.db', 
        ];
        
        echo "Buscando DB desde: " . __DIR__ . "\n";
        
        foreach ($possiblePaths as $path) {
            echo "CHECKING: $path\n";
            if (file_exists($path)) {
                echo "  -> FOUND! Size: " . filesize($path) . " bytes\n";
                try {
                    $db = new PDO("sqlite:$path");
                    $stmt = $db->query("SELECT count(*) FROM sqlite_master WHERE type='table'");
                    $count = $stmt->fetchColumn();
                    echo "  -> Table Count: $count\n";
                    if ($count > 5) {
                        echo "  -> THIS IS THE REAL DB!\n";
                        $stmt = $db->query("SELECT name FROM sqlite_master WHERE type='table'");
                        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
                        echo "  -> Tables: " . implode(", ", $tables) . "\n";
                    }
                } catch(Exception $e) {
                    echo "  -> Error: " . $e->getMessage() . "\n";
                }
            } else {
                echo "  -> Not found.\n";
            }
            echo "--------------------------------------------------\n";
        }
    }
}

$debug = new DebugDatabase();
$debug->getDbFile();
?>
