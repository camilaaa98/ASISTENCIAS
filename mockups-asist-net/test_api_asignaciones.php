<?php
require_once 'api/config/Database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    // Obtener un instructor y una ficha
    $instructor = $conn->query("SELECT id_usuario FROM usuarios WHERE rol='instructor' LIMIT 1")->fetchColumn();
    $ficha = $conn->query("SELECT numero_ficha FROM fichas LIMIT 1")->fetchColumn();
    
    if (!$instructor || !$ficha) {
        die("Error: No se encontraron datos de prueba (instructor o ficha)\n");
    }
    
    echo "Datos de prueba: Instructor=$instructor, Ficha=$ficha\n";
    
    // Datos para la API
    $data = [
        'id_usuario' => $instructor,
        'numero_ficha' => $ficha,
        'fechas' => [date('Y-m-d')], // Fecha de hoy
        'hora_inicio' => '08:00',
        'hora_fin' => '12:00'
    ];
    
    // Simular llamada a la API usando curl local
    $url = 'http://localhost/YanguasEjercicios/mockups-asist-net/mockups-asist-net/api/asignaciones.php';
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    echo "Respuesta API (Código $httpCode):\n";
    echo $response . "\n";
    
    // Verificar si se guardó en BD
    $stmt = $conn->prepare("SELECT COUNT(*) FROM asignacion_instructores WHERE id_usuario = ? AND numero_ficha = ?");
    $stmt->execute([$instructor, $ficha]);
    $count = $stmt->fetchColumn();
    
    echo "Registros en BD después de la prueba: $count\n";
    
} catch (Exception $e) {
    echo "Excepción: " . $e->getMessage() . "\n";
}
?>
