<?php
require_once __DIR__ . '/api/config/Database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();

    $email = 'instructor@sena.edu.co';
    $password = '123456'; // Contraseña para pruebas
    
    // Verificar si existe
    $stmt = $conn->prepare("SELECT * FROM usuarios WHERE correo = :email");
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        echo "Usuario existente:\n";
        print_r($user);
        
        // Actualizar contraseña
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $update = $conn->prepare("UPDATE usuarios SET password_hash = :hash, rol = 'instructor', estado = 'activo' WHERE correo = :email");
        $update->execute([':hash' => $hash, ':email' => $email]);
        echo "Contraseña actualizada a: $password\n";
        
    } else {
        echo "Creando usuario...\n";
        $hash = password_hash($password, PASSWORD_DEFAULT);
        // Asumiendo documento aleatorio para pruebas
        $doc = '99887766'; 
        
        $sql = "INSERT INTO usuarios (nombre, apellido, correo, password_hash, rol, estado, documento) 
                VALUES ('Instructor', 'SENA', :email, :hash, 'instructor', 'activo', :doc)";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':email' => $email,
            ':hash' => $hash,
            ':doc' => $doc
        ]);
        echo "Usuario creado con ID: " . $conn->lastInsertId() . "\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
