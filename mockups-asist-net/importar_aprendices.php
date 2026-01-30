<?php
/**
 * Script de Importación de Aprendices
 * Importa datos desde database/Aprendices.xlsx a la tabla aprendices
 */

require_once 'api/config/Database.php';
require_once 'vendor/autoload.php'; // PhpSpreadsheet

use PhpOffice\PhpSpreadsheet\IOFactory;

header('Content-Type: text/html; charset=utf-8');
set_time_limit(300); // 5 minutos

echo "<h1>AsistNet - Importación de Aprendices</h1>";
echo "<hr>";

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    $excelFile = __DIR__ . '/database/Aprendices.xlsx';
    
    if (!file_exists($excelFile)) {
        throw new Exception("No se encuentra el archivo: $excelFile");
    }
    
    echo "<h2>1. Limpiando tabla aprendices...</h2>";
    $stmt = $conn->query("DELETE FROM aprendices");
    $deletedCount = $stmt->rowCount();
    echo "<p>✅ Eliminados {$deletedCount} registros anteriores</p>";
    
    echo "<h2>2. Cargando archivo Excel...</h2>";
    $spreadsheet = IOFactory::load($excelFile);
    $worksheet = $spreadsheet->getActiveSheet();
    $rows = $worksheet->toArray();
    
    echo "<p>✅ Archivo cargado: " . count($rows) . " filas encontradas</p>";
    
    echo "<h2>3. Importando aprendices...</h2>";
    
    // Preparar statement
    $sql = "INSERT INTO aprendices (
        documento, tipo_identificacion, nombre, apellido, 
        correo, celular, numero_ficha, estado
    ) VALUES (
        :documento, :tipo_identificacion, :nombre, :apellido,
        :correo, :celular, :numero_ficha, :estado
    )";
    
    $stmt = $conn->prepare($sql);
    
    $imported = 0;
    $errors = 0;
    $skipped = 0;
    
    // Saltar encabezado (fila 0)
    for ($i = 1; $i < count($rows); $i++) {
        $row = $rows[$i];
        
        // Validar que tenga datos
        if (empty($row[0])) {
            $skipped++;
            continue;
        }
        
        try {
            $stmt->execute([
                ':documento' => $row[0] ?? '',
                ':tipo_identificacion' => $row[1] ?? 'CC',
                ':nombre' => $row[2] ?? '',
                ':apellido' => $row[3] ?? '',
                ':correo' => $row[4] ?? '',
                ':celular' => $row[5] ?? '',
                ':numero_ficha' => $row[6] ?? '',
                ':estado' => $row[7] ?? 'activo'
            ]);
            $imported++;
            
            if ($imported % 100 == 0) {
                echo "<p>Procesados: {$imported} registros...</p>";
                flush();
            }
        } catch (Exception $e) {
            $errors++;
            if ($errors < 10) {
                echo "<p style='color: orange;'>⚠️ Error en fila {$i}: " . $e->getMessage() . "</p>";
            }
        }
    }
    
    echo "<hr>";
    echo "<h2>✅ Importación Completada</h2>";
    echo "<ul>";
    echo "<li><strong>Registros importados:</strong> {$imported}</li>";
    echo "<li><strong>Errores:</strong> {$errors}</li>";
    echo "<li><strong>Omitidos:</strong> {$skipped}</li>";
    echo "</ul>";
    
    // Verificar total
    $stmt = $conn->query("SELECT COUNT(*) as total FROM aprendices");
    $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    echo "<p><strong>Total en base de datos:</strong> {$total} aprendices</p>";
    
    echo "<p><a href='admin-dashboard.html'>Ir al Dashboard</a> | <a href='admin-aprendices.html'>Ver Aprendices</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>Error Fatal:</strong> " . $e->getMessage() . "</p>";
    echo "<p><strong>Solución alternativa:</strong> Si PhpSpreadsheet no está instalado, use el script manual de importación.</p>";
}
?>
