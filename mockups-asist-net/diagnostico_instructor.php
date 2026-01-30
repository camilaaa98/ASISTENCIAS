<?php
/**
 * Script de Diagnóstico para Instructor
 * Verifica datos de usuario, asignaciones y APIs
 */

require_once 'api/config/Database.php';

echo "<h1>Diagnóstico de Instructor</h1>";
echo "<style>body { font-family: Arial; padding: 20px; } table { border-collapse: collapse; width: 100%; margin: 20px 0; } th, td { border: 1px solid #ddd; padding: 8px; text-align: left; } th { background: #4CAF50; color: white; } .error { color: red; } .success { color: green; }</style>";

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    // ========== 1. BUSCAR INSTRUCTOR POR NOMBRE ==========
    echo "<h2>1. Datos del Instructor</h2>";
    $nombre = 'JOSE JAIBER';
    
    $sql = "SELECT * FROM usuarios WHERE nombre LIKE :nombre OR apellido LIKE :apellido OR (nombre || ' ' || apellido) LIKE :nombreCompleto";
    $stmt = $conn->prepare($sql);
    $stmt->execute([
        ':nombre' => "%$nombre%",
        ':apellido' => "%$nombre%",
        ':nombreCompleto' => "%$nombre%"
    ]);
    $instructor = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($instructor) {
        echo "<p class='success'>✅ Instructor encontrado</p>";
        echo "<table>";
        echo "<tr><th>Campo</th><th>Valor</th></tr>";
        foreach ($instructor as $key => $value) {
            if ($key !== 'password') {
                echo "<tr><td><strong>$key</strong></td><td>$value</td></tr>";
            }
        }
        echo "</table>";
        
        $idUsuario = $instructor['id_usuario'];
        
        // ========== 2. VERIFICAR ASIGNACIONES ==========
        echo "<h2>2. Asignaciones en asignacion_instructores</h2>";
        $sqlAsignaciones = "SELECT * FROM asignacion_instructores WHERE id_usuario = :id";
        $stmtAsig = $conn->prepare($sqlAsignaciones);
        $stmtAsig->execute([':id' => $idUsuario]);
        $asignaciones = $stmtAsig->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($asignaciones) > 0) {
            echo "<p class='success'>✅ Asignaciones encontradas: " . count($asignaciones) . "</p>";
            echo "<table>";
            echo "<tr><th>ID</th><th>numero_ficha</th><th>id_usuario</th><th>jornada</th><th>horario</th><th>fecha_asignacion</th></tr>";
            foreach ($asignaciones as $asig) {
                echo "<tr>";
                foreach ($asig as $value) {
                    echo "<td>$value</td>";
                }
                echo "</tr>";
            }
            echo "</table>";
            
            // ========== 3. DETALLES DE LAS FICHAS ASIGNADAS ==========
            echo "<h2>3. Detalles de las Fichas Asignadas</h2>";
            $fichasAsignadas = array_column($asignaciones, 'numero_ficha');
            $placeholders = implode(',', array_fill(0, count($fichasAsignadas), '?'));
            
            $sqlFichas = "SELECT numero_ficha, nombre_programa, jornada, nivel, 
                          (SELECT COUNT(*) FROM aprendices WHERE numero_ficha = fichas.numero_ficha) as total_aprendices
                          FROM fichas WHERE numero_ficha IN ($placeholders)";
            $stmtFichas = $conn->prepare($sqlFichas);
            $stmtFichas->execute($fichasAsignadas);
            $fichas = $stmtFichas->fetchAll(PDO::FETCH_ASSOC);
            
            echo "<table>";
            echo "<tr><th>Número Ficha</th><th>Programa</th><th>Jornada</th><th>Nivel</th><th>Aprendices</th></tr>";
            foreach ($fichas as $ficha) {
                echo "<tr>";
                echo "<td>{$ficha['numero_ficha']}</td>";
                echo "<td>{$ficha['nombre_programa']}</td>";
                echo "<td>{$ficha['jornada']}</td>";
                echo "<td>{$ficha['nivel']}</td>";
                echo "<td>{$ficha['total_aprendices']}</td>";
                echo "</tr>";
            }
            echo "</table>";
            
        } else {
            echo "<p class='error'>❌ No se encontraron asignaciones para este instructor</p>";
        }
        
        // ========== 4. PROBAR API instructor-fichas.php ==========
        echo "<h2>4. Probar API instructor-fichas.php</h2>";
        $urlAPI = "http://localhost/YanguasEjercicios/mockups-asist-net/mockups-asist-net/api/instructor-fichas.php?id_usuario=" . $idUsuario;
        echo "<p>URL de prueba: <a href='$urlAPI' target='_blank'>$urlAPI</a></p>";
        
        $ch = curl_init($urlAPI);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        echo "<p>Código HTTP: $httpCode</p>";
        echo "<pre>" . htmlspecialchars($response) . "</pre>";
        
        // ========== 5. VERIFICAR BIOMETRÍA DEL INSTRUCTOR ==========
        echo "<h2>5. Estado Biométrico del Instructor</h2>";
        $sqlBio = "SELECT * FROM biometria_usuarios WHERE id_usuario = :id";
        $stmtBio = $conn->prepare($sqlBio);
        $stmtBio->execute([':id' => $idUsuario]);
        $biometria = $stmtBio->fetch(PDO::FETCH_ASSOC);
        
        if ($biometria) {
            echo "<p class='success'>✅ Biometría registrada</p>";
            echo "<table>";
            echo "<tr><th>Campo</th><th>Valor</th></tr>";
            echo "<tr><td>id_biometria</td><td>{$biometria['id_biometria']}</td></tr>";
            echo "<tr><td>id_usuario</td><td>{$biometria['id_usuario']}</td></tr>";
            echo "<tr><td>fecha_registro</td><td>{$biometria['fecha_registro']}</td></tr>";
            echo "<tr><td>ultima_actualizacion</td><td>{$biometria['ultima_actualizacion']}</td></tr>";
            echo "<tr><td>embedding_facial</td><td>" . (strlen($biometria['embedding_facial']) > 0 ? "Presente (" . strlen($biometria['embedding_facial']) . " bytes)" : "Ausente") . "</td></tr>";
            echo "</table>";
        } else {
            echo "<p class='error'>❌ No tiene biometría registrada</p>";
        }
        
    } else {
        echo "<p class='error'>❌ No se encontró un instructor con ese nombre</p>";
        echo "<p>Buscando por: $nombre</p>";
        
        // Mostrar todos los instructores
        echo "<h3>Instructores en el sistema:</h3>";
        $sqlTodos = "SELECT id_usuario, nombre, apellido, correo, rol FROM usuarios WHERE rol = 'instructor'";
        $stmtTodos = $conn->query($sqlTodos);
        $todos = $stmtTodos->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<table>";
        echo "<tr><th>ID</th><th>Nombre</th><th>Apellido</th><th>Correo</th></tr>";
        foreach ($todos as $inst) {
            echo "<tr>";
            echo "<td>{$inst['id_usuario']}</td>";
            echo "<td>{$inst['nombre']}</td>";
            echo "<td>{$inst['apellido']}</td>";
            echo "<td>{$inst['correo']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
} catch (Exception $e) {
    echo "<p class='error'>ERROR: " . $e->getMessage() . "</p>";
}
?>
