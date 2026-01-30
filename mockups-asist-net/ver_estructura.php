<?php
require_once 'api/config/Database.php';

$db = new Database();
$c = $db->getConnection();

echo "=== ESTRUCTURA DE INSTRUCTORES ===\n";
$r = $c->query('PRAGMA table_info(instructores)');
while($row = $r->fetch()) {
    echo "{$row['name']} ({$row['type']})" . ($row['pk'] ? ' [PK]' : '') . "\n";
}

echo "\n=== EJEMPLO DE REGISTRO ===\n";
$inst = $c->query('SELECT * FROM instructores LIMIT 1')->fetch();
foreach ($inst as $k => $v) {
    if (!is_numeric($k)) {
        echo "$k: $v\n";
    }
}

echo "\n=== HORARIOS_FORMACION ===\n";
$check = $c->query("SELECT name FROM sqlite_master WHERE type='table' AND name='horarios_formacion'")->fetch();
if ($check) {
    echo "Tabla existe\n";
    $r = $c->query('PRAGMA table_info(horarios_formacion)');
    while($row = $r->fetch()) {
        echo "{$row['name']} ({$row['type']})\n";
    }
} else {
    echo "Tabla NO existe\n";
}
?>
