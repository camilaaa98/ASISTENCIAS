<?php
// Quick test of aprendices API
require_once 'api/config/Database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    echo "✓ Database connected successfully\n\n";
    
    // Test query
    $stmt = $conn->query("SELECT COUNT(*) as total FROM aprendices");
    $result = $stmt->fetch();
    
    echo "✓ Total aprendices in DB: " . $result['total'] . "\n\n";
    
    // Test API endpoint simulation
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_GET['page'] = 1;
    $_GET['limit'] = 10;
    
    ob_start();
    include 'api/aprendices.php';
    $output = ob_get_clean();
    
    echo "✓ API Response:\n";
    $json = json_decode($output, true);
    if ($json && isset($json['success']) && $json['success']) {
        echo "  - Success: true\n";
        echo "  - Records returned: " . count($json['data']) . "\n";
        echo "  - Total records: " . $json['pagination']['total'] . "\n";
        echo "  - Pages: " . $json['pagination']['pages'] . "\n";
    } else {
        echo "  - Error: " . ($json['message'] ?? 'Unknown error') . "\n";
    }
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
}
?>
