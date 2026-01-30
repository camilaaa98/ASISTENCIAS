<?php
/**
 * Verificar API de fichas para MARIA ALEJANDRA (ID: 16)
 */

$_GET['id_usuario'] = 16;

echo "=== SIMULANDO API instructor-fichas.php ===\n";
echo "ID Usuario: 16 (MARIA ALEJANDRA)\n";
echo "Día de la semana actual: " . date('N') . " (" . date('l') . ")\n\n";

ob_start();
require 'api/instructor-fichas.php';
$output = ob_get_clean();

$data = json_decode($output, true);

echo "Respuesta de la API:\n";
echo $output . "\n\n";

if ($data && $data['success']) {
    echo "Fichas encontradas: " . count($data['data']) . "\n\n";
    
    if (empty($data['data'])) {
        echo "⚠️ NO HAY FICHAS - Investigando...\n\n";
        
        // Verificar asignaciones
        require_once 'api/config/Database.php';
        $db = new Database();
        $conn = $db->getConnection();
        
        echo "Asignaciones de MARIA ALEJANDRA:\n";
        $stmt = $conn->prepare("SELECT * FROM asignacion_instructores WHERE id_usuario = 16");
        $stmt->execute();
        $asigs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($asigs as $a) {
            echo "  - Ficha: {$a['numero_ficha']}\n";
        }
        
        echo "\nHorarios en horarios_formacion para esas fichas:\n";
        $stmt2 = $conn->query("SELECT * FROM horarios_formacion WHERE numero_ficha IN (SELECT numero_ficha FROM asignacion_instructores WHERE id_usuario = 16)");
        $horarios = $stmt2->fetchAll(PDO::FETCH_ASSOC);
        if (empty($horarios)) {
            echo "  ⚠️ NO HAY HORARIOS REGISTRADOS\n";
        } else {
            foreach ($horarios as $h) {
                echo "  - Ficha {$h['numero_ficha']}: Día {$h['dia_semana']}, Instructor {$h['id_instructor']}\n";
            }
        }
    } else {
        foreach ($data['data'] as $f) {
            echo "✓ Ficha: {$f['numero_ficha']} - {$f['nombre_programa']}\n";
            echo "  Horario: {$f['hora_inicio']} - {$f['hora_fin']} ({$f['jornada']})\n";
        }
    }
} else {
    echo "❌ Error en la API\n";
}
?>
