<?php
header('Content-Type: application/json');
require_once __DIR__ . '/controllers/AsistenciasController.php';
require_once __DIR__ . '/config/Database.php';

// Obtener datos del cuerpo de la petición
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data || !isset($data['registros']) || !is_array($data['registros'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Datos inválidos']);
    exit;
}


$registros = $data['registros'];
$id_usuario = $data['id_usuario'] ?? null;
// IMPORTANTE: Usar siempre la fecha del servidor (con zona horaria correcta)
$fecha = date('Y-m-d'); // Siempre usar fecha del servidor
$id_ficha = $data['id_ficha'] ?? null;

if (!$id_usuario) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID de usuario requerido']);
    exit;
}

if (!$id_ficha) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID de ficha requerido']);
    exit;
}

try {
    $db = new Database();
    $conn = $db->getConnection();

    $conn->beginTransaction();

    $stmt = $conn->prepare("INSERT INTO asistencias (id_aprendiz, id_usuario, id_ficha, fecha, hora_entrada, tipo, observaciones) 
                           VALUES (:id_aprendiz, :id_usuario, :id_ficha, :fecha, :hora_entrada, :tipo, :observaciones)");

    $count = 0;
    foreach ($registros as $registro) {
        $tipo = $registro['presente'] ? 'entrada' : 'falla';
        $hora_entrada = $registro['presente'] ? date('H:i:s') : null;

        $stmt->execute([
            ':id_aprendiz' => $registro['id'],
            ':id_usuario' => $id_usuario,
            ':id_ficha' => $id_ficha,
            ':fecha' => $fecha,
            ':hora_entrada' => $hora_entrada,
            ':tipo' => $tipo,
            ':observaciones' => $registro['observacion'] ?? null
        ]);
        $count++;
    }

    $conn->commit();

    echo json_encode([
        'success' => true,
        'message' => "Se registraron $count asistencias correctamente",
        'count' => $count
    ]);
} catch (Exception $e) {
    if (isset($conn)) {
        $conn->rollBack();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error al guardar: ' . $e->getMessage()]);
}
