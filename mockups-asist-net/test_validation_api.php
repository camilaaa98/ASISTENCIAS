<?php
/**
 * Verificar que la API devuelve tiene_clase_hoy correctamente
 */

$_GET['id_usuario'] = 16;

echo "=== PRUEBA FINAL: TODAS LAS FICHAS CON VALIDACIÓN ===\n";
echo "ID Usuario: 16 (MARIA ALEJANDRA)\n";
echo "Día actual: " . date('N  ') . " (" . date('l') . ")\n\n";

ob_start();
require 'api/instructor-fichas.php';
$output = ob_get_clean();

$data = json_decode($output, true);

if ($data && $data['success']) {
    echo "✅ API funcionando correctamente\n\n";
    echo "Fichas devueltas: " . count($data['data']) . "\n\n";
    
    foreach ($data['data'] as $f) {
        echo "📋 Ficha: {$f['numero_ficha']} - {$f['nombre_programa']}\n";
        echo "   Tiene clase hoy: " . ($f['tiene_clase_hoy'] ? 'SÍ ✅' : 'NO ❌') . "\n";
        if ($f['tiene_clase_hoy']) {
            echo "   Horario: {$f['hora_inicio']} - {$f['hora_fin']} ({$f['jornada']})\n";
        }
        echo "\n";
    }
} else {
    echo "❌ Error en la API\n";
    print_r($data);
}
?>
