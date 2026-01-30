<?php
require_once 'api/config/Database.php';

$db = new Database();
$conn = $db->getConnection();

echo "=== DEBUG COMPLETO ===\n\n";

// 1. Usuario
$correo = 'maria.alejandra@sena.edu.co';
$stmt = $conn->prepare("SELECT * FROM usuarios WHERE correo = :correo");
$stmt->execute([':correo' => $correo]);
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

echo "USUARIO:\n";
echo "id_usuario: " . $usuario['id_usuario'] . "\n";
echo "nombre: " . $usuario['nombre'] . " " . $usuario['apellido'] . "\n\n";

// 2. Asignaciones usando id_instructor
$stmt = $conn->prepare("SELECT * FROM asignacion_instructores WHERE id_instructor = :id");
$stmt->execute([':id' => $usuario['id_usuario']]);
$asignaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "ASIGNACIONES (usando id_instructor = " . $usuario['id_usuario'] . "):\n";
echo "Total: " . count($asignaciones) . "\n\n";

if (count($asignaciones) > 0) {
    foreach ($asignaciones as $asig) {
        echo "Ficha: " . $asig['numero_ficha'] . "\n";
        echo "Estado: " . $asig['estado'] . "\n";
        echo "Fecha inicio: " . $asig['fecha_inicio'] . "\n\n";
    }
} else {
    echo "NO HAY ASIGNACIONES\n\n";
}

// 3. Probar la query exacta que usa instructor-fichas.php
echo "=== PRUEBA DE QUERY EXACTA ===\n\n";
$sql = "SELECT f.*, 
        (SELECT COUNT(*) FROM aprendices WHERE numero_ficha = f.numero_ficha) as total_aprendices
        FROM fichas f
        INNER JOIN asignacion_instructores ai ON f.numero_ficha = ai.numero_ficha
        WHERE ai.id_instructor = :id_usuario
        AND ai.estado = 'activa'
        ORDER BY f.numero_ficha DESC";

$stmt = $conn->prepare($sql);
$stmt->execute([':id_usuario' => $usuario['id_usuario']]);
$fichas = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "FICHAS ENCONTRADAS: " . count($fichas) . "\n\n";

if (count($fichas) > 0) {
    foreach ($fichas as $ficha) {
        echo "Ficha: " . $ficha['numero_ficha'] . "\n";
        echo "Programa: " . $ficha['nombre_programa'] . "\n";
        echo "Aprendices: " . $ficha['total_aprendices'] . "\n\n";
    }
} else {
    echo "NO SE ENCONTRARON FICHAS\n";
}
