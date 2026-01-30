<?php
/**
 * Diagnóstico Completo de Flujo: Usuario → Sesión → API
 */

session_start();
require_once 'api/config/Database.php';

echo "<h1>Diagnóstico Completo del Flujo de Instructor</h1>";
echo "<style>
body { font-family: Arial; padding: 20px; }
table { border-collapse: collapse; width: 100%; margin: 20px 0; }
th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
th { background: #4CAF50; color: white; }
.error { color: red; font-weight: bold; }
.success { color: green; font-weight: bold; }
.warning { color: orange; font-weight: bold; }
pre { background: #f4f4f4; padding: 10px; border-radius: 5px; overflow-x: auto; }
.info-box { background: #e3f2fd; padding: 15px; border-left: 4px solid #2196f3; margin: 20px 0; }
</style>";

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    // ========== 1. VERIFICAR SESIÓN ACTUAL ==========
    echo "<h2>1. Estado de la Sesión PHP</h2>";
    echo "<table>";
    echo "<tr><th>Variable</th><th>Valor</th></tr>";
    echo "<tr><td>Session ID</td><td>" . session_id() . "</td></tr>";
    echo "<tr><td>Usuario en sesión</td><td>" . (isset($_SESSION['usuario']) ? "✅ Sí" : "❌ No") . "</td></tr>";
    
    if (isset($_SESSION['usuario'])) {
        echo "<tr><td>Datos de sesión</td><td><pre>" . htmlspecialchars(json_encode($_SESSION['usuario'], JSON_PRETTY_PRINT)) . "</pre></td></tr>";
    }
    echo "</table>";
    
    // ========== 2. VERIFICAR USUARIO "JOSE JAIBER DIAZ" ==========
    echo "<h2>2. Buscar Instructor 'JOSE JAIBER DIAZ'</h2>";
    $sqlBuscar = "SELECT * FROM usuarios WHERE (nombre LIKE '%JOSE%' AND apellido LIKE '%DIAZ%') OR correo LIKE '%jose%'";
    $stmtBuscar = $conn->query($sqlBuscar);
    $instructores = $stmtBuscar->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($instructores) > 0) {
        echo "<p class='success'>✅ Instructores encontrados: " . count($instructores) . "</p>";
        echo "<table>";
        echo "<tr><th>id_usuario</th><th>nombre</th><th>apellido</th><th>correo</th><th>rol</th></tr>";
        foreach ($instructores as $inst) {
            echo "<tr>";
            echo "<td><strong>{$inst['id_usuario']}</strong></td>";
            echo "<td>{$inst['nombre']}</td>";
            echo "<td>{$inst['apellido']}</td>";
            echo "<td>{$inst['correo']}</td>";
            echo "<td>{$inst['rol']}</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Usar el primero encontrado para las pruebas
        $instructor = $instructores[0];
        $idUsuario = $instructor['id_usuario'];
        
        echo "<div class='info-box'>";
        echo "<strong>📌 Usando para pruebas:</strong> {$instructor['nombre']} {$instructor['apellido']} (ID: $idUsuario)";
        echo "</div>";
        
    } else {
        echo "<p class='error'>❌ No se encontró ningún instructor con ese nombre</p>";
        exit;
    }
    
    // ========== 3. VERIFICAR ASIGNACIONES ==========
    echo "<h2>3. Asignaciones del Instructor (id_usuario = $idUsuario)</h2>";
    $sqlAsig = "SELECT * FROM asignacion_instructores WHERE id_usuario = :id";
    $stmtAsig = $conn->prepare($sqlAsig);
    $stmtAsig->execute([':id' => $idUsuario]);
    $asignaciones = $stmtAsig->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p>Cantidad de asignaciones: <strong>" . count($asignaciones) . "</strong></p>";
    
    if (count($asignaciones) > 0) {
        echo "<table>";
        echo "<tr><th>id_asignacion</th><th>numero_ficha</th><th>fecha_asignacion</th><th>jornada</th></tr>";
        foreach ($asignaciones as $asig) {
            echo "<tr>";
            echo "<td>{$asig['id_asignacion']}</td>";
            echo "<td><strong>{$asig['numero_ficha']}</strong></td>";
            echo "<td>{$asig['fecha_asignacion']}</td>";
            echo "<td>" . ($asig['jornada'] ?? 'NULL') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // ========== 4. PROBAR API DIRECTAMENTE ==========
    echo "<h2>4. Prueba Directa de API instructor-fichas.php</h2>";
    
    // Simular la consulta exacta de la API
    $sqlAPI = "SELECT f.*, 
               (SELECT COUNT(*) FROM aprendices WHERE numero_ficha = f.numero_ficha) as total_aprendices
               FROM fichas f
               INNER JOIN asignacion_instructores ai ON f.numero_ficha = ai.numero_ficha
               WHERE ai.id_usuario = :id_usuario
               ORDER BY f.numero_ficha DESC";
    
    $stmtAPI = $conn->prepare($sqlAPI);
    $stmtAPI->execute([':id_usuario' => $idUsuario]);
    $fichasAPI = $stmtAPI->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p>Fichas retornadas por la consulta SQL: <strong>" . count($fichasAPI) . "</strong></p>";
    
    if (count($fichasAPI) > 0) {
        echo "<p class='success'>✅ La consulta SQL retorna fichas correctamente</p>";
        echo "<table>";
        echo "<tr><th>numero_ficha</th><th>nombre_programa</th><th>jornada</th><th>nivel</th><th>total_aprendices</th></tr>";
        foreach ($fichasAPI as $ficha) {
            echo "<tr>";
            echo "<td>{$ficha['numero_ficha']}</td>";
            echo "<td>{$ficha['nombre_programa']}</td>";
            echo "<td>{$ficha['jornada']}</td>";
            echo "<td>{$ficha['nivel']}</td>";
            echo "<td>{$ficha['total_aprendices']}</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Probar con CURL
        echo "<h3>4.2 Prueba con CURL (simulando llamada AJAX)</h3>";
        $urlAPI = "http://localhost/YanguasEjercicios/mockups-asist-net/mockups-asist-net/api/instructor-fichas.php?id_usuario=" . $idUsuario;
        echo "<p>URL: <code>$urlAPI</code></p>";
        
        $ch = curl_init($urlAPI);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $responseAPI = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        echo "<p>Código HTTP: <strong>$httpCode</strong></p>";
        echo "<p>Respuesta de la API:</p>";
        echo "<pre>" . htmlspecialchars($responseAPI) . "</pre>";
        
        $jsonData = json_decode($responseAPI, true);
        if ($jsonData && isset($jsonData['success']) && $jsonData['success']) {
            echo "<p class='success'>✅ API responde correctamente</p>";
            echo "<p>Fichas en la respuesta: <strong>" . count($jsonData['data']) . "</strong></p>";
        } else {
            echo "<p class='error'>❌ API no responde exitosamente</p>";
        }
        
    } else {
        echo "<p class='error'>❌ La consulta SQL no retorna ninguna ficha</p>";
        echo "<p>Esto indica que hay un problema en el JOIN entre las tablas.</p>";
        
        // Diagnóstico adicional
        echo "<h3>Diagnóstico Adicional</h3>";
        
        // Verificar fichas en tabla fichas
        $fichasAsignadas = array_unique(array_column($asignaciones, 'numero_ficha'));
        echo "<p>Fichas asignadas al instructor: " . implode(', ', $fichasAsignadas) . "</p>";
        
        foreach ($fichasAsignadas as $numFicha) {
            $sqlCheckFicha = "SELECT numero_ficha, nombre_programa FROM fichas WHERE numero_ficha = :num";
            $stmtCheck = $conn->prepare($sqlCheckFicha);
            $stmtCheck->execute([':num' => $numFicha]);
            $fichaExiste = $stmtCheck->fetch(PDO::FETCH_ASSOC);
            
            if ($fichaExiste) {
                echo "<p class='success'>✅ Ficha $numFicha existe en tabla fichas: {$fichaExiste['nombre_programa']}</p>";
            } else {
                echo "<p class='error'>❌ Ficha $numFicha NO existe en tabla fichas (esto causa el problema del JOIN)</p>";
            }
        }
    }
    
    // ========== 5. VERIFICAR JAVASCRIPT authSystem ==========
    echo "<h2>5. Información para Debug del Frontend</h2>";
    echo "<div class='info-box'>";
    echo "<p><strong>Para verificar en el navegador:</strong></p>";
    echo "<ol>";
    echo "<li>Abrir DevTools (F12)</li>";
    echo "<li>Ir a la consola</li>";
    echo "<li>Ejecutar: <code>authSystem.getCurrentUser()</code></li>";
    echo "<li>Verificar que <code>id_usuario</code> sea: <strong>$idUsuario</strong></li>";
    echo "<li>Si no coincide, cerrar sesión y volver a iniciar con: <strong>{$instructor['correo']}</strong></li>";
    echo "</ol>";
    echo "</div>";
    
    echo "<h3>Datos esperados en localStorage:</h3>";
    echo "<pre>";
    echo json_encode([
        'id_usuario' => $idUsuario,
        'nombre' => $instructor['nombre'],
        'apellido' => $instructor['apellido'],
        'correo' => $instructor['correo'],
        'rol' => $instructor['rol']
    ], JSON_PRETTY_PRINT);
    echo "</pre>";
    
} catch (Exception $e) {
    echo "<p class='error'>ERROR: " . $e->getMessage() . "</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}
?>
