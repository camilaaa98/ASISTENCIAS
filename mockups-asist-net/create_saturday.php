<?php
require_once 'api/config/Database.php';

$db = new Database();
$conn = $db->getConnection();

echo "=== CREANDO HORARIO PARA SÁBADO ===\n\n";

// Crear una nueva ficha de prueba o usar una existente
// Para este ejemplo, usaré ficha 3370223 (que ya existe pero sin horario para sábado)

$ficha = '3370223';
$diaSabado = 6;

// Verificar si existe
$stmt = $conn->prepare("SELECT COUNT(*) FROM horarios_formacion WHERE numero_ficha = ? AND id_instructor = 16 AND dia_semana = ?");
$stmt->execute([$ficha, $diaSabado]);
$existe = $stmt->fetchColumn();

if ($existe) {
    echo "✓ Ya existe horario para sábado\n";
} else {
    $stmt = $conn->prepare("INSERT INTO horarios_formacion (numero_ficha, id_instructor, dia_semana, hora_inicio, hora_fin, jornada) VALUES (?, 16, ?, '06:00', '12:00', 'Diurna')");
    $stmt->execute([$ficha, $diaSabado]);
    echo "✅ Creado horario para ficha $ficha el sábado (día 6)\n";
}

// Asignar la ficha a MARIA ALEJANDRA si no está asignada
$stmt = $conn->prepare("SELECT COUNT(*) FROM asignacion_instructores WHERE id_usuario = 16 AND numero_ficha = ?");
$stmt->execute([$ficha]);
$asignada = $stmt->fetchColumn();

if (!$asignada) {
    $stmt = $conn->prepare("INSERT INTO asignacion_instructores (id_usuario, numero_ficha) VALUES (16, ?)");
    $stmt->execute([$ficha]);
    echo "✅ Ficha $ficha asignada a MARIA ALEJANDRA\n";
}

echo "\n=== RESULTADO ===\n";
echo "MARIA ALEJANDRA ahora tiene:\n";
echo "- Fichas para HOY (viernes): 2\n";
echo "- Fichas para MAÑANA (sábado): 1 (ficha $ficha)\n";
?>
