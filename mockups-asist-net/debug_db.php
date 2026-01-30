<?php
require_once __DIR__ . '/api/config/Database.php';

try {
    $db = new Database();
    $conn = $db->getConnection();

    echo "=== BUSCANDO INSTRUCTOR ===\n";
    $stmt = $conn->query("SELECT id_usuario, nombre, apellido FROM usuarios WHERE nombre LIKE '%LUIS%' OR apellido LIKE '%GUEVARA%'");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    print_r($users);

    if (!empty($users)) {
        $id = $users[0]['id_usuario'];
        echo "\n=== HORARIOS PARA ID: $id ===\n";
        $stmtH = $conn->prepare("SELECT * FROM horarios_formacion WHERE id_instructor = ?");
        $stmtH->execute([$id]);
        $horarios = $stmtH->fetchAll(PDO::FETCH_ASSOC);
        print_r($horarios);
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
