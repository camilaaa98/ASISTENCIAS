<?php
require_once __DIR__ . '/api/config/Database.php';

echo "=== DIAGNÓSTICO DE INSTRUCTORES ===\n";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // 1. Ver Estructura
    echo "\n1. Estructura de tabla 'instructores':\n";
    $stm = $conn->query("PRAGMA table_info(instructores)");
    $cols = $stm->fetchAll(PDO::FETCH_ASSOC);
    foreach ($cols as $c) {
        echo "   - {$c['name']} ({$c['type']})\n";
    }
    
    // 2. Ver Usuarios Instructores vs Tabla Instructores
    echo "\n2. Relación Usuarios -> Instructores:\n";
    
    // Buscar usuarios con rol instructor
    $uStm = $conn->query("SELECT id_usuario, nombre, apellido, correo FROM usuarios WHERE rol = 'instructor'");
    $instructoresUsers = $uStm->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($instructoresUsers as $u) {
        echo "   Usuario: {$u['nombre']} {$u['apellido']} (ID: {$u['id_usuario']})\n";
        
        // Buscar en tabla instructores
        $iStm = $conn->prepare("SELECT * FROM instructores WHERE id_usuario = ?");
        $iStm->execute([$u['id_usuario']]);
        $data = $iStm->fetch(PDO::FETCH_ASSOC);
        
        if ($data) {
            echo "     ✅ Datos Instructor encontrados (ID Local: {$data['id_instructor']})\n";
        } else {
            echo "     ❌ ALERTA: Sin datos en tabla 'instructores'.\n";
            // Auto-fix attempt
            echo "        -> Intentando crear registro vacío...\n";
            $ins = $conn->prepare("INSERT INTO instructores (id_usuario, especialidad) VALUES (?, 'General')");
            try {
                $ins->execute([$u['id_usuario']]);
                echo "        ✅ Registro creado/corregido.\n";
            } catch (Exception $e) {
                echo "        ❌ Falló creación: " . $e->getMessage() . "\n";
            }
        }
    }

} catch (Exception $e) {
    echo "ERROR FATAL: " . $e->getMessage();
}
?>
