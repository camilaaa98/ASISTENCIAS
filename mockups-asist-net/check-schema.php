<?php
require_once 'api/config/Database.php';

$db = new Database();
$conn = $db->getConnection();

$output = "";

$output .= "=== SCHEMA DE instructores ===\n";
$stmt = $conn->query("SELECT sql FROM sqlite_master WHERE type='table' AND name='instructores'");
$result = $stmt->fetch();
$output .= ($result ? $result['sql'] : 'No existe') . "\n\n";

$output .= "=== SCHEMA DE asignacion_instructores ===\n";
$stmt = $conn->query("SELECT sql FROM sqlite_master WHERE type='table' AND name='asignacion_instructores'");
$result = $stmt->fetch();
$output .= ($result ? $result['sql'] : 'No existe') . "\n\n";

$output .= "=== SCHEMA DE biometria ===\n";
$stmt = $conn->query("SELECT sql FROM sqlite_master WHERE type='table' AND name='biometria'");
$result = $stmt->fetch();
$output .= ($result ? $result['sql'] : 'No existe') . "\n\n";

$output .= "=== SCHEMA DE asistencias ===\n";
$stmt = $conn->query("SELECT sql FROM sqlite_master WHERE type='table' AND name='asistencias'");
$result = $stmt->fetch();
$output .= ($result ? $result['sql'] : 'No existe') . "\n\n";

file_put_contents('schema-output.txt', $output);
echo "Schema guardado en schema-output.txt\n";
?>
