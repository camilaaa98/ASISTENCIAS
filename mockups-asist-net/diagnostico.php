<?php
/**
 * Script de Diagnóstico y Mantenimiento de Base de Datos
 * Uso: Acceder vía navegador a este archivo
 */

require_once 'api/config/Database.php';

header('Content-Type: text/html; charset=utf-8');

echo "<h1>AsistNet - Diagnóstico del Sistema</h1>";
echo "<hr>";

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    // 1. Verificar usuario admin
    echo "<h2>1. Verificación de Usuario Administrador</h2>";
    $stmt = $conn->query("SELECT id_usuario, nombre, apellido, correo, rol, estado FROM usuarios WHERE correo LIKE '%admin%' LIMIT 5");
    $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($usuarios) > 0) {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Nombre</th><th>Apellido</th><th>Correo</th><th>Rol</th><th>Estado</th></tr>";
        foreach ($usuarios as $u) {
            echo "<tr>";
            echo "<td>{$u['id_usuario']}</td>";
            echo "<td>{$u['nombre']}</td>";
            echo "<td>{$u['apellido']}</td>";
            echo "<td>{$u['correo']}</td>";
            echo "<td><strong>{$u['rol']}</strong></td>";
            echo "<td>{$u['estado']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: red;'>⚠️ No se encontraron usuarios administradores</p>";
    }
    
    // 2. Contar aprendices
    echo "<h2>2. Estadísticas de Aprendices</h2>";
    $stmt = $conn->query("SELECT COUNT(*) as total FROM aprendices");
    $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    echo "<p><strong>Total de aprendices en la base de datos:</strong> {$total}</p>";
    
    // 3. Contar fichas
    echo "<h2>3. Estadísticas de Fichas</h2>";
    $stmt = $conn->query("SELECT COUNT(*) as total FROM fichas");
    $totalFichas = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    echo "<p><strong>Total de fichas:</strong> {$totalFichas}</p>";
    
    // 4. Contar programas
    echo "<h2>4. Estadísticas de Programas</h2>";
    $stmt = $conn->query("SELECT COUNT(*) as total FROM programas_formacion");
    $totalProgramas = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    echo "<p><strong>Total de programas:</strong> {$totalProgramas}</p>";
    
    // 5. Verificar estructura de tabla aprendices
    echo "<h2>5. Estructura de Tabla Aprendices</h2>";
    $stmt = $conn->query("PRAGMA table_info(aprendices)");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Campo</th><th>Tipo</th><th>Nulo</th><th>Default</th><th>PK</th></tr>";
    foreach ($columns as $col) {
        echo "<tr>";
        echo "<td>{$col['name']}</td>";
        echo "<td>{$col['type']}</td>";
        echo "<td>" . ($col['notnull'] ? 'NO' : 'SÍ') . "</td>";
        echo "<td>{$col['dflt_value']}</td>";
        echo "<td>" . ($col['pk'] ? 'SÍ' : 'NO') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<hr>";
    echo "<h2>✅ Diagnóstico Completado</h2>";
    echo "<p><a href='login.html'>Ir al Login</a> | <a href='admin-dashboard.html'>Ir al Dashboard Admin</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>Error:</strong> " . $e->getMessage() . "</p>";
}
?>
