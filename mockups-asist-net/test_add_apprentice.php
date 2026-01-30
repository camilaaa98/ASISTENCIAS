<?php
require_once __DIR__ . '/api/config/Database.php';

try {
    $db = new Database();
    $conn = $db->getConnection();

    echo "=== TEST: AGREGAR APRENDIZ ===\n";
    
    // 1. Obtener una ficha válida
    $stmt = $conn->query("SELECT numero_ficha FROM fichas LIMIT 1");
    $ficha = $stmt->fetchColumn();
    
    if (!$ficha) {
        die("Error: No hay fichas en la base de datos para probar.\n");
    }
    echo "Usando ficha: $ficha\n";

    // 2. Datos de prueba
    $doc = rand(1000000, 9999999);
    $data = [
        'tipo_identificacion' => 'CC',
        'documento' => $doc,
        'nombre' => 'Test',
        'apellido' => 'User ' . $doc,
        'correo' => "test$doc@example.com",
        'celular' => '3001234567',
        'numero_ficha' => $ficha,
        'estado' => 'EN FORMACION'
    ];

    // 3. Insertar
    $sql = "INSERT INTO aprendices (tipo_identificacion, documento, nombre, apellido, correo, celular, numero_ficha, estado) 
            VALUES (:tipo, :doc, :nombre, :apellido, :correo, :celular, :ficha, :estado)";
    
    $stmtInsert = $conn->prepare($sql);
    $stmtInsert->execute([
        ':tipo' => $data['tipo_identificacion'],
        ':doc' => $data['documento'],
        ':nombre' => $data['nombre'],
        ':apellido' => $data['apellido'],
        ':correo' => $data['correo'],
        ':celular' => $data['celular'],
        ':ficha' => $data['numero_ficha'],
        ':estado' => $data['estado']
    ]);
    
    echo "Aprendiz insertado correctamente con documento: $doc\n";

    // 4. Verificar
    $stmtCheck = $conn->prepare("SELECT * FROM aprendices WHERE documento = ?");
    $stmtCheck->execute([$doc]);
    $res = $stmtCheck->fetch(PDO::FETCH_ASSOC);
    print_r($res);
    
    // 5. Limpiar (Opcional, para no ensuciar)
    // $conn->exec("DELETE FROM aprendices WHERE documento = $doc");

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
