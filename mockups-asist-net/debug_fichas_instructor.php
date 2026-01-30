<?php
// test_fichas_debug.php
require_once 'api/config/Database.php';

echo "<h2>Diagnóstico de Fichas de Instructor</h2>";

// 1. Probar conexión
try {
    $database = new Database();
    $conn = $database->getConnection();
    echo "Conexión BD: EXITOSA<br>";
} catch(Exception $e) {
    die("Error Conexión: " . $e->getMessage());
}

// 2. Buscar un instructor válido (Maria Alejandra o cualquiera)
$sql = "SELECT i.id_usuario, u.nombre, u.apellido 
        FROM instructores i 
        JOIN usuarios u ON i.id_usuario = u.id_usuario 
        LIMIT 1";
$stmt = $conn->query($sql);
$instructor = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$instructor) {
    die("No se encontraron instructores en la base de datos.<br>");
}

$id_usuario = $instructor['id_usuario'];
echo "Instructor encontrado: " . $instructor['nombre'] . " " . $instructor['apellido'] . " (ID: $id_usuario)<br>";

// 3. Simular llamada a la API interna
// Simplemente ejecutamos la query que usa la API
$diaSemana = date('N');
echo "Día semana actual: $diaSemana<br>";

$sql_api = "SELECT DISTINCT f.*, 
        (SELECT COUNT(*) FROM aprendices WHERE numero_ficha = f.numero_ficha) as total_aprendices,
        h.hora_inicio, h.hora_fin, h.jornada
        FROM fichas f
        INNER JOIN asignacion_instructores ai ON f.numero_ficha = ai.numero_ficha
        LEFT JOIN horarios_formacion h ON f.numero_ficha = h.numero_ficha 
            AND h.id_instructor = :id_usuario 
        WHERE ai.id_usuario = :id_usuario
        ORDER BY f.numero_ficha DESC";

try {
    $stmt = $conn->prepare($sql_api);
    $stmt->execute([':id_usuario' => $id_usuario]);
    $fichas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Resultados Query:</h3>";
    echo "Fichas encontradas: " . count($fichas) . "<br>";
    
    if (count($fichas) > 0) {
        echo "<pre>";
        print_r($fichas);
        echo "</pre>";
    } else {
        echo "<b>ADVERTENCIA:</b> El instructor tiene asignaciones en 'asignacion_instructores'? Consultemos eso...<br>";
        
        $sql_check = "SELECT * FROM asignacion_instructores WHERE id_usuario = :id";
        $stmt_check = $conn->prepare($sql_check);
        $stmt_check->execute([':id' => $id_usuario]);
        $asignaciones = $stmt_check->fetchAll(PDO::FETCH_ASSOC);
        
        echo "Asignaciones directas en tabla 'asignacion_instructores': " . count($asignaciones) . "<br>";
        if(count($asignaciones) > 0) {
            echo "<pre>";
            print_r($asignaciones);
            echo "</pre>";
        }
    }

} catch (Exception $e) {
    echo "Error ejecutando query: " . $e->getMessage();
}
?>
