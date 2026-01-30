<?php
/**
 * Script Simple de Importación de Aprendices
 * Convierte XLSX a CSV y luego importa a SQLite
 */

require_once 'api/config/Database.php';

header('Content-Type: text/html; charset=utf-8');
set_time_limit(300);

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>Importar Aprendices</title></head><body>";
echo "<h1>AsistNet - Importación de Aprendices</h1><hr>";

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    // Paso 1: Limpiar tabla
    echo "<h2>Paso 1: Limpiando tabla aprendices...</h2>";
    $stmt = $conn->query("SELECT COUNT(*) as total FROM aprendices");
    $antes = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    echo "<p>Registros actuales: {$antes}</p>";
    
    $conn->exec("DELETE FROM aprendices");
    echo "<p>✅ Tabla limpiada</p>";
    
    // Paso 2: Instrucciones para el usuario
    echo "<h2>Paso 2: Convertir Excel a CSV</h2>";
    echo "<div style='background: #ffffcc; padding: 15px; border: 1px solid #ccc;'>";
    echo "<p><strong>INSTRUCCIONES:</strong></p>";
    echo "<ol>";
    echo "<li>Abra el archivo <code>database/Aprendices.xlsx</code> en Excel</li>";
    echo "<li>Guárdelo como <code>database/Aprendices.csv</code> (formato CSV UTF-8)</li>";
    echo "<li>Refresque esta página</li>";
    echo "</ol>";
    echo "</div>";
    
    // Paso 3: Intentar importar si existe CSV
    $csvFile = __DIR__ . '/database/Aprendices.csv';
    
    if (file_exists($csvFile)) {
        echo "<h2>Paso 3: Importando desde CSV...</h2>";
        
        $handle = fopen($csvFile, 'r');
        if (!$handle) {
            throw new Exception("No se pudo abrir el archivo CSV");
        }
        
        // Saltar encabezado
        fgetcsv($handle);
        
        $sql = "INSERT INTO aprendices (
            documento, tipo_identificacion, nombre, apellido, 
            correo, celular, numero_ficha, estado
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        
        $imported = 0;
        $errors = 0;
        
        while (($row = fgetcsv($handle)) !== FALSE) {
            if (empty($row[0])) continue;
            
            try {
                $stmt->execute([
                    $row[0] ?? '',  // documento
                    $row[1] ?? 'CC', // tipo_identificacion
                    $row[2] ?? '',  // nombre
                    $row[3] ?? '',  // apellido
                    $row[4] ?? '',  // correo
                    $row[5] ?? '',  // celular
                    $row[6] ?? '',  // numero_ficha
                    $row[7] ?? 'activo' // estado
                ]);
                $imported++;
                
                if ($imported % 500 == 0) {
                    echo "<p>Procesados: {$imported}...</p>";
                    flush();
                }
            } catch (Exception $e) {
                $errors++;
            }
        }
        
        fclose($handle);
        
        echo "<hr><h2>✅ Importación Completada</h2>";
        echo "<p><strong>Importados:</strong> {$imported}</p>";
        echo "<p><strong>Errores:</strong> {$errors}</p>";
        
        $stmt = $conn->query("SELECT COUNT(*) as total FROM aprendices");
        $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        echo "<p><strong>Total en BD:</strong> {$total} aprendices</p>";
        
        echo "<p><a href='admin-aprendices.html'>Ver Aprendices</a></p>";
    } else {
        echo "<p style='color: orange;'>⚠️ Archivo CSV no encontrado. Siga las instrucciones arriba.</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>Error:</strong> " . $e->getMessage() . "</p>";
}

echo "</body></html>";
?>
