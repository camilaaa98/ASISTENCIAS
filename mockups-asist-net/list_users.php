<?php
require_once 'api/config/Database.php';
$db = new Database();
$stmt = $db->getConnection()->query("SELECT id_usuario, nombre, apellido, correo, rol, estado FROM usuarios LIMIT 10");
echo "Usuarios en la base de datos:\n";
foreach($stmt->fetchAll(PDO::FETCH_ASSOC) as $u) {
    echo "  - ID: {$u['id_usuario']} | {$u['nombre']} {$u['apellido']}\n";
    echo "    Correo: {$u['correo']}\n";
    echo "    Rol: {$u['rol']} | Estado: {$u['estado']}\n";
    echo "    ---\n";
}
?>
