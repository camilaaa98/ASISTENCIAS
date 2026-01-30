<?php
try {
    $db = new PDO('sqlite:database/Asistnet.db');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $db->query("
        SELECT i.id_usuario, i.nombres, i.apellidos, u.correo 
        FROM instructores i 
        JOIN usuarios u ON i.id_usuario = u.id_usuario
        ORDER BY i.nombres
    ");
    $instructores = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $md = "# Credenciales de Instructores\n\n";
    $md .= "Total: " . count($instructores) . " instructores\n\n";
    $md .= "| ID | Nombre | Usuario (Correo) | Contraseña |\n";
    $md .= "|---|---|---|---|\n";

    foreach ($instructores as $inst) {
        $nombreCompleto = $inst['nombres'] . ' ' . $inst['apellidos'];
        $md .= "| {$inst['id_usuario']} | {$nombreCompleto} | {$inst['correo']} | 123456 |\n";
    }

    file_put_contents('C:/Users/Maria/.gemini/antigravity/brain/b4079097-46d4-4280-9ed9-8057c61fe438/instructores_credentials.md', $md);
    echo "Reporte generado exitosamente.";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
