<?php
require_once 'api/config/Database.php';

echo "=== CREANDO HORARIOS PARA MARIA ALEJANDRA ===\n\n";

$db = new Database();
$conn = $db->getConnection();

// Ver fichas de MARIA ALEJANDRA
$stmt = $conn->prepare("SELECT numero_ficha FROM asignacion_instructores WHERE id_usuario = 16");
$stmt->execute();
$fichas = $stmt->fetchAll(PDO::FETCH_COLUMN);

echo "Fichas de MARIA ALEJANDRA (ID: 16):\n";
foreach ($fichas as $f) {
    echo "  - $f\n";
}

// Día actual (viernes = 5)
$diaHoy = 5; 

echo "\nCreando horarios para día $diaHoy (viernes)...\n\n";

foreach ($fichas as $ficha) {
    // Verificar si ya existe
    $stmt = $conn->prepare("SELECT COUNT(*) FROM horarios_formacion WHERE numero_ficha = ? AND id_instructor = 16 AND dia_semana = ?");
    $stmt->execute([$ficha, $diaHoy]);
    $existe = $stmt->fetchColumn();
    
    if ($existe) {
        echo "✓ Ya existe horario para ficha $ficha\n";
        continue;
    }
    
    // Crear horarios
    // Por defecto, crear jornada Diurna
    $stmt = $conn->prepare("INSERT INTO horarios_formacion (numero_ficha, id_instructor, dia_semana, hora_inicio, hora_fin, jornada) VALUES (?, 16, ?, '06:00', '12:00', 'Diurna')");
    $stmt->execute([$ficha, $diaHoy]);
    
    echo "✅ Creado horario Diurna para ficha $ficha\n";
}

echo "\n=== VERIFICANDO ===\n";
$stmt = $conn->prepare("SELECT * FROM horarios_formacion WHERE id_instructor = 16");
$stmt->execute();
$horarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($horarios as $h) {
    echo "Ficha {$h['numero_ficha']}: Día {$h['dia_semana']}, {$h['hora_inicio']}-{$h['hora_fin']} ({$h['jornada']})\n";
}
?>
