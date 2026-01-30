<?php
require_once 'config/Database.php';

header('Content-Type: text/plain');

try {
    echo "--- Debugging Database from Web Server ---\n";
    
    $db = new Database();
    $conn = $db->getConnection();
    
    echo "Connection successful.\n";
    
    // Check DB file path
    $reflection = new ReflectionClass('Database');
    $property = $reflection->getProperty('db_file');
    $property->setAccessible(true);
    $dbFile = $property->getValue($db);
    echo "DB File Path: " . realpath($dbFile) . "\n";
    echo "File Size: " . filesize($dbFile) . " bytes\n";
    echo "File Permissions: " . substr(sprintf('%o', fileperms($dbFile)), -4) . "\n";
    
    // Check Users Table
    echo "\n--- Users Table Content ---\n";
    $stmt = $conn->query("SELECT id_usuario, nombre, correo, rol, estado, password_hash FROM usuarios");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($users)) {
        echo "NO USERS FOUND in 'usuarios' table.\n";
    } else {
        echo "Found " . count($users) . " users:\n";
        foreach ($users as $user) {
            echo "ID: {$user['id_usuario']} | Email: [{$user['correo']}] | State: {$user['estado']} | Hash: " . substr($user['password_hash'], 0, 10) . "...\n";
        }
    }
    
    // Check specific user query
    echo "\n--- Testing Query for admin@sena.edu.co ---\n";
    $email = 'admin@sena.edu.co';
    $stmt = $conn->prepare("SELECT * FROM usuarios WHERE correo = :correo");
    $stmt->execute([':correo' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        echo "User FOUND by specific query.\n";
    } else {
        echo "User NOT FOUND by specific query.\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
