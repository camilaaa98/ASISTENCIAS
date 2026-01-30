<?php
require_once __DIR__ . '/api/config/Database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();

    $doc = '1004417452';
    echo "Eliminando aprendiz con documento $doc (Instructor duplicado)...\n";

    $sql = "DELETE FROM aprendices WHERE documento = :doc";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':doc' => $doc]);

    if ($stmt->rowCount() > 0) {
        echo "SUCCESS: Registro eliminado.\n";
    } else {
        echo "WARNING: No se encontró el registro o no se eliminó.\n";
    }

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
?>
