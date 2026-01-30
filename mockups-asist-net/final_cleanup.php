<?php
// Final Cleanup Script
$patterns = [
    'verify_*.php',
    'debug_*.php',
    'fix_*.php',
    'restore_*.php',
    'dump_*.php',
    'check_*.php',
    'global_password_reset.php',
    'emergency_reset.php',
    'view_log.php',
    '*.log',
    '*_temp.php'
];

echo "Limpiando entorno...\n";
foreach ($patterns as $p) {
    foreach (glob($p) as $file) {
        if (is_file($file)) {
            unlink($file);
            echo "Eliminado: $file\n";
        }
    }
}
echo "Limpieza completada.\n";
?>
