<?php
header('Content-Type: application/json');
require_once __DIR__ . '/config/Database.php';

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Obtener parámetros
    $numero_ficha = $_GET['numero_ficha'] ?? null;
    $id_instructor = $_GET['id_instructor'] ?? null;
    
    if (!$numero_ficha || !$id_instructor) {
        echo json_encode([
            'success' => false,
            'message' => 'Parámetros requeridos: numero_ficha e id_instructor'
        ]);
        exit;
    }
    
    // Obtener el día de la semana actual (1=Lunes, 7=Domingo)
    $dia_actual = date('N');
    
    // Verificar si existe asignación para este día
    $query = "SELECT COUNT(*) as count 
              FROM horarios_formacion 
              WHERE numero_ficha = ? 
              AND id_instructor = ? 
              AND dia_semana = ?";
    
    $stmt = $conn->prepare($query);
    $stmt->execute([$numero_ficha, $id_instructor, $dia_actual]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $asignada = ($result['count'] > 0);
    
    echo json_encode([
        'success' => true,
        'asignada' => $asignada,
        'dia_semana' => $dia_actual,
        'message' => $asignada 
            ? 'Ficha asignada para el día de hoy' 
            : 'Ficha no asignada el día de hoy'
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error al verificar asignación: ' . $e->getMessage()
    ]);
}
?>
