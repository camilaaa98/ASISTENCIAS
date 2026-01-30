<?php
// Simulate a POST request to api/biometria.php
$url = 'http://localhost/YanguasEjercicios/mockups-asist-net/mockups-asist-net/api/biometria.php';

$data = [
    'action' => 'verificar',
    'tipo' => 'usuario',
    'id' => '99999', // Non-existent ID is fine, just checking for 404 vs 200
    'embedding' => array_fill(0, 128, 0.1)
];

$options = [
    'http' => [
        'header'  => "Content-type: application/json\r\n",
        'method'  => 'POST',
        'content' => json_encode($data),
        'ignore_errors' => true // Fetch content even on failure
    ]
];

$context  = stream_context_create($options);
$result = file_get_contents($url, false, $context);
$headers = $http_response_header;

echo "Response Headers:\n";
print_r($headers);
echo "\nResponse Body:\n";
echo $result;
?>
