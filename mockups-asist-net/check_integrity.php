<?php
require_once __DIR__ . '/api/config/Database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();

    $sql = "SELECT a.documento, a.nombre, a.apellido, u.rol 
            FROM aprendices a 
            JOIN usuarios u ON a.documento = u.id_usuario";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $coincidencias = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($coincidencias) > 0) {
        foreach ($coincidencias as $row) {
            echo "DUPLICATE: " . $row['documento'] . " - " . $row['nombre'] . " " . $row['apellido'] . " (" . $row['rol'] . ")\n";
        }
    } else {
        echo "CLEAN\n";
    }

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
?>
