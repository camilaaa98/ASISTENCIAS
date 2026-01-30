<?php
/**
 * Script de verificación de registros biométricos en SQLite
 */

header('Content-Type: text/html; charset=utf-8');

require_once __DIR__ . '/api/config/Database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    echo "<!DOCTYPE html>";
    echo "<html><head><meta charset='UTF-8'><title>Verificación Biometría</title>";
    echo "<style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { background: white; padding: 30px; border-radius: 8px; max-width: 1200px; margin: 0 auto; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        h1 { color: #2c3e50; border-bottom: 3px solid #10b981; padding-bottom: 10px; }
        h2 { color: #34495e; margin-top: 30px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #10b981; color: white; }
        tr:hover { background: #f8f9fa; }
        .success { color: #10b981; font-weight: bold; }
        .error { color: #ef4444; font-weight: bold; }
        .info { background: #e3f2fd; padding: 15px; border-left: 4px solid #2196f3; margin: 20px 0; }
        .code { background: #f5f5f5; padding: 10px; border-radius: 4px; font-family: monospace; margin: 10px 0; }
    </style></head><body>";
    
    echo "<div class='container'>";
    echo "<h1>🔍 Verificación de Registros Biométricos</h1>";
    
    // 1. Verificar estructura de la tabla
    echo "<h2>1. Estructura de Tablas Biométricas</h2>";
    
    $tables = ['biometria_usuarios', 'biometria_aprendices'];
    
    foreach ($tables as $table) {
        echo "<h3>Tabla: $table</h3>";
        
        try {
            $sql = "PRAGMA table_info($table)";
            $stmt = $conn->prepare($sql);
            $stmt->execute();
            $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (empty($columns)) {
                echo "<p class='error'>❌ La tabla $table NO EXISTE</p>";
                
                // Intentar crear la tabla
                if ($table === 'biometria_aprendices') {
                    echo "<p>Creando tabla biometria_aprendices...</p>";
                    $conn->exec("CREATE TABLE IF NOT EXISTS biometria_aprendices (
                        id_biometria INTEGER PRIMARY KEY AUTOINCREMENT,
                        documento TEXT NOT NULL UNIQUE,
                        embedding BLOB NOT NULL,
                        fecha_registro DATETIME DEFAULT CURRENT_TIMESTAMP
                    )");
                    echo "<p class='success'>✓ Tabla creada</p>";
                } else {
                    echo "<p>Creando tabla biometria_usuarios...</p>";
                    $conn->exec("CREATE TABLE IF NOT EXISTS biometria_usuarios (
                        id_biometria INTEGER PRIMARY KEY AUTOINCREMENT,
                        id_usuario INTEGER NOT NULL UNIQUE,
                        embedding BLOB NOT NULL,
                        fecha_registro DATETIME DEFAULT CURRENT_TIMESTAMP
                    )");
                    echo "<p class='success'>✓ Tabla creada</p>";
                }
            } else {
                echo "<p class='success'>✓ Tabla existe con " . count($columns) . " columnas</p>";
                echo "<table><tr><th>Columna</th><th>Tipo</th><th>Not Null</th><th>Default</th></tr>";
                foreach ($columns as $col) {
                    echo "<tr>";
                    echo "<td>{$col['name']}</td>";
                    echo "<td>{$col['type']}</td>";
                    echo "<td>" . ($col['notnull'] ? 'SI' : 'NO') . "</td>";
                    echo "<td>" . ($col['dflt_value'] ?: 'NULL') . "</td>";
                    echo "</tr>";
                }
                echo "</table>";
            }
        } catch (Exception $e) {
            echo "<p class='error'>Error: " . $e->getMessage() . "</p>";
        }
    }
    
    // 2. Contar registros
    echo "<h2>2. Registros Almacenados</h2>";
    
    foreach ($tables as $table) {
        try {
            $sql = "SELECT COUNT(*) as total FROM $table";
            $stmt = $conn->prepare($sql);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $total = $result['total'];
            
            if ($total > 0) {
                echo "<p class='success'>✓ $table: $total registros biométricos guardados</p>";
            } else {
                echo "<p class='info'>ℹ $table: Sin registros (vacía)</p>";
            }
        } catch (Exception $e) {
            echo "<p class='error'>Error consultando $table: " . $e->getMessage() . "</p>";
        }
    }
    
    // 3. Mostrar últimos 10 registros de aprendices
    echo "<h2>3. Últimos Registros de Aprendices</h2>";
    
    try {
        $sql = "SELECT 
                    ba.id_biometria,
                    ba.documento,
                    a.nombre || ' ' || a.apellido as nombre_completo,
                    LENGTH(ba.embedding_facial) as tamaño_embedding,
                    ba.fecha_registro
                FROM biometria_aprendices ba
                LEFT JOIN aprendices a ON ba.documento = a.documento
                ORDER BY ba.fecha_registro DESC
                LIMIT 10";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($registros)) {
            echo "<p class='info'>ℹ No hay registros biométricos de aprendices aún</p>";
            echo "<div class='info'>";
            echo "<strong>Para probar el registro biométrico:</strong><br>";
            echo "1. Vaya a <code>admin-aprendices.html</code><br>";
            echo "2. Click en el botón de cámara de un aprendiz EN FORMACION<br>";
            echo "3. Permita acceso a la cámara<br>";
            echo "4. Espere a que el círculo se ponga VERDE<br>";
            echo "5. Click en 'Capturar Rostro'<br>";
            echo "6. Recargue esta página para ver el registro";
            echo "</div>";
        } else {
            echo "<table>";
            echo "<tr>";
            echo "<th>ID</th>";
            echo "<th>Documento</th>";
            echo "<th>Nombre</th>";
            echo "<th>Tamaño Embedding (bytes)</th>";
            echo "<th>Fecha Registro</th>";
            echo "</tr>";
            
            foreach ($registros as $reg) {
                echo "<tr>";
                echo "<td>{$reg['id_biometria']}</td>";
                echo "<td>{$reg['documento']}</td>";
                echo "<td>{$reg['nombre_completo']}</td>";
                echo "<td class='success'>{$reg['tamaño_embedding']} bytes</td>";
                echo "<td>{$reg['fecha_registro']}</td>";
                echo "</tr>";
            }
            echo "</table>";
            
            echo "<p class='success'><strong>✓ Los registros biométricos se están guardando correctamente en SQLite</strong></p>";
        }
    } catch (Exception $e) {
        echo "<p class='error'>Error: " . $e->getMessage() . "</p>";
    }
    
    // 4. Verificar API
    echo "<h2>4. Verificación de API</h2>";
    
    $apiFile = __DIR__ . '/api/biometria.php';
    if (file_exists($apiFile)) {
        echo "<p class='success'>✓ API biometria.php existe</p>";
        echo "<p>Ubicación: <code>$apiFile</code></p>";
    } else {
        echo "<p class='error'>❌ API biometria.php NO EXISTE</p>";
        echo "<p>Se esperaba en: <code>$apiFile</code></p>";
    }
    
    echo "<h2>5. Instrucciones</h2>";
    echo "<div class='info'>";
    echo "<strong>Ruta de la base de datos:</strong> <code>" . __DIR__ . "/database/Asistnet.db</code><br><br>";
    echo "<strong>Para ver registros en tiempo real:</strong><br>";
    echo "1. Registre la biometría de un aprendiz desde admin-aprendices.html<br>";
    echo "2. Recargue esta página (F5)<br>";
    echo "3. Verifique que aparece en la tabla de 'Últimos Registros'";
    echo  "</div>";
    
    echo "</div></body></html>";
    
} catch (Exception $e) {
    echo "<div style='padding: 20px; background: #fee; color: #c00;'>";
    echo "<h2>Error de Conexión</h2>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}
?>
