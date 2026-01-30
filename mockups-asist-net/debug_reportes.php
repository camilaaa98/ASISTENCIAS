<?php
// debug_reportes.php
require_once __DIR__ . '/api/config/Database.php';

echo "=== DIAGNÓSTICO DE REPORTES ===\n";

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Test 1: Programas
    echo "1. Query Programas... ";
    try {
        $stmt = $conn->query("SELECT COUNT(*) as total FROM programas_formacion");
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "OK ({$res['total']})\n";
    } catch (Exception $e) { echo "FALLO: " . $e->getMessage() . "\n"; }

    // Test 2: Fichas
    echo "2. Query Fichas... ";
    try {
        $stmt = $conn->query("SELECT COUNT(*) as total FROM fichas");
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "OK ({$res['total']})\n";
    } catch (Exception $e) { echo "FALLO: " . $e->getMessage() . "\n"; }

    // Test 3: Aprendices
    echo "3. Query Aprendices... ";
    try {
        $stmt = $conn->query("SELECT COUNT(*) as total FROM aprendices");
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "OK ({$res['total']})\n";
    } catch (Exception $e) { echo "FALLO: " . $e->getMessage() . "\n"; }

} catch (Exception $e) {
    echo "FATAL DB ERROR: " . $e->getMessage();
}
?>
