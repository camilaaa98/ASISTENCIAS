<?php
require_once 'api/config/Database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();

    echo "Actualizando estados de aprendices a mayúsculas...\n";

    // Actualizar estados a mayúsculas
    $conn->exec("UPDATE aprendices SET estado = 'INDUCCION' WHERE estado LIKE 'Induccion' OR estado LIKE 'Inducción'");
    $conn->exec("UPDATE aprendices SET estado = 'CANCELADO' WHERE estado LIKE 'Cancelado'");
    $conn->exec("UPDATE aprendices SET estado = 'RETIRADO' WHERE estado LIKE 'Retirado'");
    $conn->exec("UPDATE aprendices SET estado = 'POR CERTIFICAR' WHERE estado LIKE 'Por certificar'");
    
    // Asegurar que EN FORMACION esté correcto (ya se hizo antes, pero por si acaso)
    $conn->exec("UPDATE aprendices SET estado = 'EN FORMACION' WHERE estado LIKE 'En formación' OR estado LIKE 'Formacion'");

    echo "Estados actualizados correctamente.";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
