<?php
/**
 * Diagnóstico Específico: Ficha 3064079 e Instructor id_usuario=20
 */

require_once 'api/config/Database.php';

echo "<h1>Diagnóstico de Ficha y Asignación</h1>";
echo "<style>body { font-family: Arial; padding: 20px; } table { border-collapse: collapse; width: 100%; margin: 20px 0; } th, td { border: 1px solid #ddd; padding: 8px; text-align: left; } th { background: #4CAF50; color: white; } .error { color: red; font-weight: bold; } .success { color: green; font-weight: bold; } .warning { color: orange; font-weight: bold; }</style>";

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    $idUsuario = 20;
    $numeroFicha = '3064079';
    
    // ========== 1. VERIFICAR USUARIO ==========
    echo "<h2>1. Verificar Instructor (id_usuario = $idUsuario)</h2>";
    $sqlUsuario = "SELECT id_usuario, nombre, apellido, correo, rol FROM usuarios WHERE id_usuario = :id";
    $stmtUsuario = $conn->prepare($sqlUsuario);
    $stmtUsuario->execute([':id' => $idUsuario]);
    $usuario = $stmtUsuario->fetch(PDO::FETCH_ASSOC);
    
    if ($usuario) {
        echo "<p class='success'>✅ Usuario encontrado</p>";
        echo "<table><tr><th>Campo</th><th>Valor</th></tr>";
        foreach ($usuario as $key => $value) {
            echo "<tr><td><strong>$key</strong></td><td>$value</td></tr>";
        }
        echo "</table>";
    } else {
        echo "<p class='error'>❌ Usuario no encontrado con id_usuario = $idUsuario</p>";
    }
    
    // ========== 2. VERIFICAR ASIGNACIONES ==========
    echo "<h2>2. Verificar Asignaciones (id_usuario = $idUsuario)</h2>";
    $sqlAsignaciones = "SELECT * FROM asignacion_instructores WHERE id_usuario = :id";
    $stmtAsig = $conn->prepare($sqlAsignaciones);
    $stmtAsig->execute([':id' => $idUsuario]);
    $asignaciones = $stmtAsig->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($asignaciones) > 0) {
        echo "<p class='success'>✅ Asignaciones encontradas: " . count($asignaciones) . "</p>";
        echo "<table>";
        echo "<tr><th>id_asignacion</th><th>id_usuario</th><th>numero_ficha</th><th>fecha_asignacion</th><th>jornada</th><th>horario</th></tr>";
        foreach ($asignaciones as $asig) {
            echo "<tr>";
            echo "<td>{$asig['id_asignacion']}</td>";
            echo "<td>{$asig['id_usuario']}</td>";
            echo "<td>{$asig['numero_ficha']}</td>";
            echo "<td>{$asig['fecha_asignacion']}</td>";
            echo "<td>" . ($asig['jornada'] ?? 'NULL') . "</td>";
            echo "<td>" . ($asig['horario'] ?? 'NULL') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Obtener fichas únicas
        $fichasAsignadas = array_unique(array_column($asignaciones, 'numero_ficha'));
        echo "<p>Fichas únicas asignadas: <strong>" . implode(', ', $fichasAsignadas) . "</strong></p>";
        
    } else {
        echo "<p class='error'>❌ No se encontraron asignaciones</p>";
    }
    
    // ========== 3. VERIFICAR SI LA FICHA EXISTE EN TABLA FICHAS ==========
    echo "<h2>3. ¿Existe la ficha $numeroFicha en la tabla 'fichas'?</h2>";
    $sqlFicha = "SELECT * FROM fichas WHERE numero_ficha = :ficha";
    $stmtFicha = $conn->prepare($sqlFicha);
    $stmtFicha->execute([':ficha' => $numeroFicha]);
    $ficha = $stmtFicha->fetch(PDO::FETCH_ASSOC);
    
    if ($ficha) {
        echo "<p class='success'>✅ SÍ, la ficha existe en la tabla 'fichas'</p>";
        echo "<table><tr><th>Campo</th><th>Valor</th></tr>";
        foreach ($ficha as $key => $value) {
            echo "<tr><td><strong>$key</strong></td><td>$value</td></tr>";
        }
        echo "</table>";
    } else {
        echo "<p class='error'>❌ NO, la ficha $numeroFicha NO existe en la tabla 'fichas'</p>";
        echo "<p class='warning'>⚠️ ESTE ES EL PROBLEMA: La API hace un INNER JOIN entre 'asignacion_instructores' y 'fichas'. Si la ficha no existe en 'fichas', el JOIN no retorna nada.</p>";
        
        echo "<h3>SOLUCIÓN:</h3>";
        echo "<p>Debe crear la ficha $numeroFicha en la tabla 'fichas' desde el panel de administrador:</p>";
        echo "<ol>";
        echo "<li>Ir a <strong>admin-programas.html</strong></li>";
        echo "<li>Click en <strong>Nueva Ficha</strong></li>";
        echo "<li>Ingresar número de ficha: <strong>$numeroFicha</strong></li>";
        echo "<li>Completar programa, jornada, nivel, etc.</li>";
        echo "<li>Guardar</li>";
        echo "</ol>";
        
        echo "<p>O ejecutar este SQL directamente en la base de datos:</p>";
        echo "<pre>INSERT INTO fichas (numero_ficha, nombre_programa, jornada, nivel) 
VALUES ('$numeroFicha', 'Nombre del Programa', 'Diurna', 'Tecnólogo');</pre>";
    }
    
    // ========== 4. SIMULAR LA CONSULTA DE LA API ==========
    echo "<h2>4. Simulación de la consulta API (instructor-fichas.php)</h2>";
    $sqlAPI = "SELECT f.*, 
               (SELECT COUNT(*) FROM aprendices WHERE numero_ficha = f.numero_ficha) as total_aprendices
               FROM fichas f
               INNER JOIN asignacion_instructores ai ON f.numero_ficha = ai.numero_ficha
               WHERE ai.id_usuario = :id_usuario
               ORDER BY f.numero_ficha DESC";
    
    $stmtAPI = $conn->prepare($sqlAPI);
    $stmtAPI->execute([':id_usuario' => $idUsuario]);
    $resultadosAPI = $stmtAPI->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p>Resultados de la consulta: <strong>" . count($resultadosAPI) . "</strong></p>";
    
    if (count($resultadosAPI) > 0) {
        echo "<p class='success'>✅ La API retornaría estas fichas:</p>";
        echo "<table>";
        echo "<tr><th>numero_ficha</th><th>nombre_programa</th><th>jornada</th><th>total_aprendices</th></tr>";
        foreach ($resultadosAPI as $r) {
            echo "<tr>";
            echo "<td>{$r['numero_ficha']}</td>";
            echo "<td>{$r['nombre_programa']}</td>";
            echo "<td>{$r['jornada']}</td>";
            echo "<td>{$r['total_aprendices']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p class='error'>❌ La API NO retorna ninguna ficha</p>";
        echo "<p>Esto confirma el problema: la ficha está asignada pero no existe en la tabla 'fichas'.</p>";
    }
    
    // ========== 5. MOSTRAR TODAS LAS FICHAS DISPONIBLES ==========
    echo "<h2>5. Fichas existentes en la tabla 'fichas'</h2>";
    $sqlTodasFichas = "SELECT numero_ficha, nombre_programa, jornada FROM fichas LIMIT 20";
    $stmtTodasFichas = $conn->query($sqlTodasFichas);
    $todasFichas = $stmtTodasFichas->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($todasFichas) > 0) {
        echo "<p>Mostrando primeras 20 fichas:</p>";
        echo "<table>";
        echo "<tr><th>numero_ficha</th><th>nombre_programa</th><th>jornada</th></tr>";
        foreach ($todasFichas as $f) {
            echo "<tr>";
            echo "<td>{$f['numero_ficha']}</td>";
            echo "<td>{$f['nombre_programa']}</td>";
            echo "<td>{$f['jornada']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p class='warning'>⚠️ No hay fichas en la tabla 'fichas'</p>";
    }
    
} catch (Exception $e) {
    echo "<p class='error'>ERROR: " . $e->getMessage() . "</p>";
}
?>
