<?php
/**
 * Verificación Completa del Sistema
 */
require_once 'api/config/Database.php';

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Verificación del Sistema</title>";
echo "<style>body{font-family:Arial;margin:40px;} h1{color:#39A900;} .success{color:green;} .error{color:red;} .info{color:#00324D;} table{border-collapse:collapse;width:100%;margin:20px 0;} th,td{border:1px solid #ddd;padding:8px;text-align:left;} th{background:#39A900;color:white;}</style>";
echo "</head><body>";

echo "<h1>✅ AsistNet - Verificación del Sistema</h1>";
echo "<p><em>Generado: " . date('Y-m-d H:i:s') . "</em></p><hr>";

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    // 1. Verificar Aprendices
    echo "<h2>1. Tabla Aprendices</h2>";
    $stmt = $conn->query("SELECT COUNT(*) as total FROM aprendices");
    $totalAprendices = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    echo "<p class='success'>✅ Total de aprendices: <strong>{$totalAprendices}</strong></p>";
    
    // Muestra de aprendices
    $stmt = $conn->query("SELECT * FROM aprendices LIMIT 5");
    $muestra = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<table><tr><th>Documento</th><th>Nombre</th><th>Apellido</th><th>Ficha</th><th>Estado</th></tr>";
    foreach ($muestra as $a) {
        echo "<tr><td>{$a['documento']}</td><td>{$a['nombre']}</td><td>{$a['apellido']}</td><td>{$a['numero_ficha']}</td><td>{$a['estado']}</td></tr>";
    }
    echo "</table>";
    
    // 2. Verificar Usuarios
    echo "<h2>2. Usuarios del Sistema</h2>";
    $stmt = $conn->query("SELECT id_usuario, nombre, apellido, correo, rol, estado FROM usuarios");
    $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<table><tr><th>ID</th><th>Nombre</th><th>Correo</th><th>Rol</th><th>Estado</th></tr>";
    foreach ($usuarios as $u) {
        $class = $u['rol'] === 'admin' ? 'success' : 'info';
        echo "<tr class='{$class}'><td>{$u['id_usuario']}</td><td>{$u['nombre']} {$u['apellido']}</td><td><strong>{$u['correo']}</strong></td><td>{$u['rol']}</td><td>{$u['estado']}</td></tr>";
    }
    echo "</table>";
    
    // 3. Verificar Fichas
    echo "<h2>3. Fichas</h2>";
    $stmt = $conn->query("SELECT COUNT(*) as total FROM fichas");
    $totalFichas = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    echo "<p class='info'>📊 Total de fichas: <strong>{$totalFichas}</strong></p>";
    
    // 4. Verificar Programas
    echo "<h2>4. Programas de Formación</h2>";
    $stmt = $conn->query("SELECT COUNT(*) as total FROM programas_formacion");
    $totalProgramas = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    echo "<p class='info'>📚 Total de programas: <strong>{$totalProgramas}</strong></p>";
    
    // 5. Resumen
    echo "<hr><h2>📊 Resumen del Sistema</h2>";
    echo "<ul>";
    echo "<li><strong>Aprendices:</strong> {$totalAprendices}</li>";
    echo "<li><strong>Fichas:</strong> {$totalFichas}</li>";
    echo "<li><strong>Programas:</strong> {$totalProgramas}</li>";
    echo "<li><strong>Usuarios:</strong> " . count($usuarios) . "</li>";
    echo "</ul>";
    
    echo "<hr>";
    echo "<h2>🔐 Credenciales de Acceso</h2>";
    echo "<p><strong>Para acceder al sistema, use las credenciales mostradas en la tabla de usuarios arriba.</strong></p>";
    echo "<p><a href='login.html' style='background:#39A900;color:white;padding:10px 20px;text-decoration:none;border-radius:5px;'>Ir al Login</a></p>";
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "</body></html>";
?>
