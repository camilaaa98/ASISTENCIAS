<?php
require_once __DIR__ . '/api/config/Database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();

    // Actualizar estados
    $sql = "UPDATE aprendices SET estado = 'EN FORMACION' WHERE estado = 'Formacion'";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    
    echo "Registros actualizados: " . $stmt->rowCount();

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
