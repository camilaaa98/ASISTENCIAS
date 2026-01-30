<?php
require_once __DIR__ . '/api/config/Database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();

    $email = 'instructor@sena.edu.co';
    
    // Check if user exists
    $stmt = $conn->prepare("SELECT * FROM usuarios WHERE correo = :email");
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        echo "User found:\n";
        print_r($user);
        
        // Update password to a known one for testing (e.g., '123456')
        // Assuming simple hashing or plain text for now based on previous context, 
        // but better to check how login works. 
        // Let's just print info first.
    } else {
        echo "User '$email' not found. Creating...\n";
        
        // Create user
        $sql = "INSERT INTO usuarios (nombre, apellido, correo, password_hash, rol, estado, documento) 
                VALUES (:nombre, :apellido, :correo, :pass, :rol, :estado, :doc)";
        
        // Using a simple hash or plain text depending on what the system uses. 
        // I'll assume password_hash() default for now, or check login.php logic first.
        // For safety, I'll check login.php before inserting to know the hash method.
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
