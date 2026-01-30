<?php
require_once __DIR__ . '/api/config/Database.php';

try {
    $db = new Database();
    $conn = $db->getConnection();

    $id = 2;
    echo "=== DIAS DE FORMACION ===\n";
    $stmt = $conn->prepare("SELECT dias_formacion FROM asignacion_instructores WHERE id_usuario = ?");
    $stmt->execute([$id]);
    $dias = $stmt->fetchAll(PDO::FETCH_COLUMN);
    print_r($dias);

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
