<?php
// Script Maestro de Verificación del Sistema
require_once __DIR__ . '/api/config/Database.php';

echo "=== INICIANDO VERIFICACIÓN INTEGRAL DE SISTEMA ===\n\n";

try {
    $dbClass = new Database();
    $conn = $dbClass->getConnection();
    echo "1. [OK] Conexión a Base de Datos establecida.\n";

    // 2. Verificar Tablas Críticas
    $tablas = ['usuarios', 'fichas', 'asignacion_instructores', 'programas_formacion', 'aprendices', 'logs'];
    echo "\n2. Verificando Existencia de Tablas:\n";
    foreach ($tablas as $tabla) {
        try {
            $count = $conn->query("SELECT COUNT(*) FROM $tabla")->fetchColumn();
            echo "   - [OK] Tabla '$tabla' existe (Registros: $count)\n";
        } catch (Exception $e) {
            echo "   - [ERROR] Tabla '$tabla' NO ACCESIBLE: " . $e->getMessage() . "\n";
        }
    }

    // 3. Verificar Integridad Relacional (Fichas -> Instructores)
    echo "\n3. Verificando Relaciones Críticas:\n";
    $fichas = $conn->query("SELECT f.numero_ficha, u.nombre, u.apellido 
                           FROM fichas f 
                           LEFT JOIN usuarios u ON f.instructor_lider = u.id_usuario")->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($fichas) > 0) {
        foreach ($fichas as $f) {
            $instructor = $f['nombre'] ? "{$f['nombre']} {$f['apellido']}" : "[HUERFANA - SIN INSTRUCTOR]";
            echo "   - Ficha {$f['numero_ficha']} asignada a: $instructor\n";
        }
    } else {
        echo "   - [WARN] No hay fichas para verificar relaciones.\n";
    }

    // 4. Verificar Usuarios Clave
    echo "\n4. Verificando Accesos Clave:\n";
    $roles = ['admin', 'instructor'];
    foreach ($roles as $rol) {
        $stmt = $conn->prepare("SELECT correo FROM usuarios WHERE rol = ? AND estado = 'activo'");
        $stmt->execute([$rol]);
        $users = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if (count($users) > 0) {
            echo "   - [OK] Rol '$rol' tiene usuarios activos: " . implode(", ", $users) . "\n";
        } else {
            echo "   - [CRITICO] NO hay usuarios activos para el rol '$rol'\n";
        }
    }

    echo "\n=== VERIFICACIÓN COMPLETADA ===\n";

} catch (Exception $e) {
    echo "\n[ERROR FATAL] Fallo en la verificación: " . $e->getMessage() . "\n";
}
?>
