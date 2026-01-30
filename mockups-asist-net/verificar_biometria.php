<?php
require_once 'api/config/Database.php';

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Consultar usuarios con biometría
    $stmt = $conn->query('SELECT id_usuario, fecha_registro FROM biometria_usuarios');
    $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "=== USUARIOS CON BIOMETRÍA REGISTRADA ===\n";
    echo "Total: " . count($usuarios) . " usuario(s)\n\n";
    
    if (count($usuarios) > 0) {
        foreach($usuarios as $u) {
            echo "- ID Usuario: " . $u['id_usuario'] . " | Fecha registro: " . $u['fecha_registro'] . "\n";
        }
    } else {
        echo "No hay usuarios con biometría registrada.\n";
    }
    
    // Consultar aprendices con biometría
    echo "\n=== APRENDICES CON BIOMETRÍA REGISTRADA ===\n";
    $stmt2 = $conn->query('SELECT documento, fecha_registro FROM biometria_aprendices');
    $aprendices = $stmt2->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Total: " . count($aprendices) . " aprendiz(es)\n\n";
    
    if (count($aprendices) > 0) {
        foreach($aprendices as $a) {
            echo "- Documento: " . $a['documento'] . " | Fecha registro: " . $a['fecha_registro'] . "\n";
        }
    } else {
        echo "No hay aprendices con biometría registrada.\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
