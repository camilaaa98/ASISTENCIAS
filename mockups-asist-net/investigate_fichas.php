<?php
require_once 'api/config/Database.php';

$db = new Database();
$conn = $db->getConnection();

echo "=== INVESTIGANDO PROBLEMA ===\n\n";

// Verificar asignaciones
echo "1. Asignaciones de MARIA ALEJANDRA:\n";
$stmt = $conn->query("SELECT * FROM asignacion_instructores WHERE id_usuario = 16");
foreach($stmt->fetchAll(PDO::FETCH_ASSOC) as $a) {
    print_r($a);
}

// Verificar horarios
echo "\n2. Horarios para esas fichas:\n";
$stmt = $conn->query("SELECT * FROM horarios_formacion WHERE id_instructor = 16 AND dia_semana = 5");
foreach($stmt->fetchAll(PDO::FETCH_ASSOC) as $h) {
    print_r($h);
}

// Probar la consulta exacta de la API
echo "\n3. Resultado de la consulta de la API:\n";
$diaSemana = 5;
$id_usuario = 16;

$sql = "SELECT DISTINCT f.*, 
        (SELECT COUNT(*) FROM aprendices WHERE numero_ficha = f.numero_ficha) as total_aprendices,
        h.hora_inicio, h.hora_fin, h.jornada
        FROM fichas f
        INNER JOIN asignacion_instructores ai ON f.numero_ficha = ai.numero_ficha
        LEFT JOIN horarios_formacion h ON f.numero_ficha = h.numero_ficha 
            AND h.id_instructor = :id_usuario 
            AND h.dia_semana = :dia_semana
        WHERE ai.id_usuario = :id_usuario
        ORDER BY f.numero_ficha DESC";

$stmt = $conn->prepare($sql);
$stmt->execute([':id_usuario' => $id_usuario, ':dia_semana' => $diaSemana]);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "Fichas encontradas: " . count($results) . "\n";
foreach($results as $r) {
    echo "  - Ficha: {$r['numero_ficha']}, Horario: {$r['hora_inicio']}-{$r['hora_fin']}\n";
}
?>
