<?php
/**
 * Script para crear credenciales de instructores
 * Contraseña: 123456 para todos
 */

require_once 'api/config/Database.php';

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Credenciales de Instructores</title>";
echo "<style>body{font-family:Arial;margin:40px;background:#f5f5f5;} h1{color:#39A900;} table{border-collapse:collapse;width:100%;background:white;margin:20px 0;box-shadow:0 2px 4px rgba(0,0,0,0.1);} th,td{border:1px solid #ddd;padding:12px;text-align:left;} th{background:#39A900;color:white;} .success{color:green;} .info{background:#e3f2fd;padding:15px;border-left:4px solid #2196F3;margin:20px 0;}</style>";
echo "</head><body>";

echo "<h1>🔐 AsistNet - Credenciales del Sistema</h1><hr>";

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    $password = '123456';
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    
    // 1. Obtener todos los instructores
    echo "<h2>1. Actualizando Credenciales de Instructores</h2>";
    $stmt = $conn->query("SELECT id_usuario, nombre, apellido, correo FROM instructores");
    $instructores = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $updated = 0;
    $created = 0;
    
    foreach ($instructores as $instructor) {
        // Verificar si ya existe usuario
        $stmt = $conn->prepare("SELECT id_usuario FROM usuarios WHERE id_usuario = ?");
        $stmt->execute([$instructor['id_usuario']]);
        $existe = $stmt->fetch();
        
        if ($existe) {
            // Actualizar contraseña
            $stmt = $conn->prepare("UPDATE usuarios SET password_hash = ?, estado = 'activo' WHERE id_usuario = ?");
            $stmt->execute([$passwordHash, $instructor['id_usuario']]);
            $updated++;
        } else {
            // Crear usuario
            $stmt = $conn->prepare("INSERT INTO usuarios (id_usuario, nombre, apellido, correo, password_hash, rol, estado) VALUES (?, ?, ?, ?, ?, 'instructor', 'activo')");
            $stmt->execute([
                $instructor['id_usuario'],
                $instructor['nombre'],
                $instructor['apellido'],
                $instructor['correo'],
                $passwordHash
            ]);
            $created++;
        }
    }
    
    echo "<p class='success'>✅ Instructores actualizados: {$updated}</p>";
    echo "<p class='success'>✅ Instructores creados: {$created}</p>";
    
    // 2. Listar TODAS las credenciales
    echo "<h2>2. Credenciales de Acceso al Sistema</h2>";
    echo "<div class='info'><strong>📌 Contraseña para todos los instructores:</strong> <code>123456</code></div>";
    
    $stmt = $conn->query("SELECT id_usuario, nombre, apellido, correo, rol, estado FROM usuarios ORDER BY rol DESC, nombre ASC");
    $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table>";
    echo "<tr><th>ID</th><th>Nombre Completo</th><th>Usuario (Correo)</th><th>Contraseña</th><th>Rol</th><th>Estado</th></tr>";
    
    foreach ($usuarios as $u) {
        $bgColor = $u['rol'] === 'admin' ? 'background:#fff3cd;' : '';
        $pwd = $u['rol'] === 'instructor' ? '123456' : '(verificar en BD)';
        echo "<tr style='{$bgColor}'>";
        echo "<td>{$u['id_usuario']}</td>";
        echo "<td><strong>{$u['nombre']} {$u['apellido']}</strong></td>";
        echo "<td><code>{$u['correo']}</code></td>";
        echo "<td><strong>{$pwd}</strong></td>";
        echo "<td>" . strtoupper($u['rol']) . "</td>";
        echo "<td>{$u['estado']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // 3. Estadísticas finales
    echo "<h2>3. Estadísticas del Sistema</h2>";
    
    $stmt = $conn->query("SELECT COUNT(*) as total FROM aprendices");
    $totalAprendices = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $stmt = $conn->query("SELECT COUNT(*) as total FROM fichas");
    $totalFichas = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $stmt = $conn->query("SELECT COUNT(*) as total FROM programas_formacion");
    $totalProgramas = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    echo "<ul>";
    echo "<li><strong>Aprendices:</strong> {$totalAprendices}</li>";
    echo "<li><strong>Fichas:</strong> {$totalFichas}</li>";
    echo "<li><strong>Programas:</strong> {$totalProgramas}</li>";
    echo "<li><strong>Usuarios:</strong> " . count($usuarios) . "</li>";
    echo "</ul>";
    
    echo "<hr>";
    echo "<p><a href='login.html' style='background:#39A900;color:white;padding:15px 30px;text-decoration:none;border-radius:5px;font-size:18px;'>🚀 Ir al Login</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color:red;'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "</body></html>";
?>
