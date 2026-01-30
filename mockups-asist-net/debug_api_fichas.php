<?php
require_once __DIR__ . '/api/config/Database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    $id_usuario = 67; // ID del instructor de prueba
    
    echo "Testing API logic for user ID: $id_usuario\n";

    // Query exacta de api/instructor-fichas.php (ACTUALIZADA)
    $sql = "SELECT DISTINCT f.*, 
            (SELECT COUNT(*) FROM aprendices WHERE numero_ficha = f.numero_ficha) as total_aprendices
            FROM fichas f
            INNER JOIN asignacion_instructores ai ON f.numero_ficha = ai.numero_ficha
            WHERE ai.id_usuario = :id_usuario
            ORDER BY f.numero_ficha DESC";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute([':id_usuario' => $id_usuario]);
    $fichas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Found " . count($fichas) . " fichas:\n";
    print_r($fichas);

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
