<?php
require_once __DIR__ . '/api/config/Database.php';

try {
    $db = new Database();
    $conn = $db->getConnection();

    $doc = 4870266; // ID del test anterior
    echo "=== LIMPIANDO TEST ===\n";
    
    $stmt = $conn->prepare("DELETE FROM aprendices WHERE documento = ?");
    $stmt->execute([$doc]);
    
    echo "Aprendiz de prueba eliminado.\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
