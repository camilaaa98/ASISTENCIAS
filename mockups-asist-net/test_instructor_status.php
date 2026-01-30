<?php
require_once 'api/config/Database.php';

$database = new Database();
$conn = $database->getConnection();

// 1. Crear un instructor de prueba
$id_prueba = '999999';
echo "Creando instructor de prueba ($id_prueba)...\n";

try {
    $conn->beginTransaction();
    
    // Limpiar si existe
    $conn->exec("DELETE FROM instructores WHERE id_usuario = '$id_prueba'");
    $conn->exec("DELETE FROM usuarios WHERE id_usuario = '$id_prueba'");
    
    // Insertar usuario
    $sql = "INSERT INTO usuarios (id_usuario, nombre, apellido, correo, password_hash, rol, estado) 
            VALUES ('$id_prueba', 'Test', 'Instructor', 'test@test.com', 'hash', 'instructor', 'activo')";
    $conn->exec($sql);
    
    // Insertar instructor
    $sql2 = "INSERT INTO instructores (id_usuario, nombres, apellidos, correo, estado) 
             VALUES ('$id_prueba', 'Test', 'Instructor', 'test@test.com', 'activo')";
    $conn->exec($sql2);
    
    $conn->commit();
    echo "Instructor creado. Estado inicial: ACTIVO\n";
    
} catch (Exception $e) {
    $conn->rollBack();
    die("Error creando instructor: " . $e->getMessage());
}

// 2. Simular llamada a la API para cambiar estado (PUT)
echo "\nProbando actualización de estado a INACTIVO...\n";

// URL local para la prueba
$url = "http://localhost/YanguasEjercicios/mockups-asist-net/mockups-asist-net/api/usuarios.php?id=$id_prueba";
$data = json_encode(['estado' => 'inactivo']);

$options = [
    'http' => [
        'header'  => "Content-type: application/json\r\n",
        'method'  => 'PUT',
        'content' => $data,
    ],
];
$context  = stream_context_create($options);
$result = file_get_contents($url, false, $context);

echo "Respuesta API: $result\n";

// 3. Verificar en base de datos
echo "\nVerificando en base de datos...\n";

$stmt = $conn->query("SELECT estado FROM usuarios WHERE id_usuario = '$id_prueba'");
$estadoUsuario = $stmt->fetchColumn();
echo "Estado en tabla USUARIOS: $estadoUsuario\n";

$stmt2 = $conn->query("SELECT estado FROM instructores WHERE id_usuario = '$id_prueba'");
$estadoInstructor = $stmt2->fetchColumn();
echo "Estado en tabla INSTRUCTORES: $estadoInstructor\n";

if ($estadoUsuario === 'inactivo' && $estadoInstructor === 'inactivo') {
    echo "\n✅ PRUEBA EXITOSA: El estado se actualizó en ambas tablas.\n";
} else {
    echo "\n❌ PRUEBA FALLIDA: El estado no se actualizó correctamente.\n";
}

// Limpieza
$conn->exec("DELETE FROM instructores WHERE id_usuario = '$id_prueba'");
$conn->exec("DELETE FROM usuarios WHERE id_usuario = '$id_prueba'");
?>
