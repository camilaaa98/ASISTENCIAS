<?php
// migrate_poblacion.php
require_once 'api/config/Database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    // Verificar si existe la columna
    $check = $conn->query("PRAGMA table_info(aprendices)");
    $exists = false;
    
    while ($row = $check->fetch(PDO::FETCH_ASSOC)) {
        if ($row['name'] === 'tipo_poblacion') {
            $exists = true;
            break;
        }
    }
    
    if (!$exists) {
        echo "Agregando columna tipo_poblacion a tabla aprendices...<br>";
        $sql = "ALTER TABLE aprendices ADD COLUMN tipo_poblacion TEXT";
        $conn->exec($sql);
        echo "Columna agregada exitosamente.<br>";
    } else {
        echo "La columna tipo_poblacion ya existe.<br>";
    }
    
    // Verificar funcionamiento
    $check = $conn->query("PRAGMA table_info(aprendices)");
    echo "<h3>Estructura actual de Aprendices:</h3><pre>";
    while ($row = $check->fetch(PDO::FETCH_ASSOC)) {
        print_r($row);
    }
    echo "</pre>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
