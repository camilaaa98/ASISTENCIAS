<?php
require_once __DIR__ . '/api/config/Database.php';

try {
    $db = new Database();
    $conn = $db->getConnection();

    $id = 2; // ID de Luis Alberto Guevara
    echo "=== ELIMINANDO HORARIOS PARA ID: $id ===\n";
    
    // Primero mostramos qué vamos a borrar para log
    $stmtCheck = $conn->prepare("SELECT COUNT(*) FROM horarios_formacion WHERE id_instructor = ?");
    $stmtCheck->execute([$id]);
    $count = $stmtCheck->fetchColumn();
    echo "Se encontraron $count registros para eliminar.\n";

    if ($count > 0) {
        $stmt = $conn->prepare("DELETE FROM horarios_formacion WHERE id_instructor = ?");
        $stmt->execute([$id]);
        echo "Registros eliminados exitosamente.\n";
    } else {
        echo "No había registros para eliminar.\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
