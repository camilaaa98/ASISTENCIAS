<?php
require_once __DIR__ . '/api/config/Database.php';

try {
    $db = new Database();
    $conn = $db->getConnection();

    $id = 2;
    echo "=== CONTENIDO DE asignacion_instructores (ID $id) ===\n";
    $stmt = $conn->prepare("SELECT * FROM asignacion_instructores WHERE id_usuario = ?");
    $stmt->execute([$id]);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    print_r($data);

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
