<?php
// Simular sesión iniciada
session_start();
$_SESSION['user_id'] = 16; // Luis Alberto Guevara

// Simular llamada SIN parámetro GET
$_GET = []; // Vaciar GET

echo "=== TEST SESSION FALLBACK ===\n";
echo "Session User ID: " . $_SESSION['user_id'] . "\n";

ob_start();
try {
    include 'api/instructor-fichas.php';
} catch (Exception $e) {
    echo "Excepción: " . $e->getMessage();
}
$output = ob_get_clean();

echo "API Output:\n" . $output . "\n";

$json = json_decode($output, true);
if ($json && $json['success']) {
    echo "✅ ÉXITO: La API respondió usando la sesión.\n";
} else {
    echo "❌ FALLO: La API no usó la sesión correctamente.\n";
}
?>
