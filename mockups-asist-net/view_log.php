<?php
$logFile = __DIR__ . '/login_debug.log';
if (file_exists($logFile)) {
    echo "<h1>Debug Log</h1><pre>" . htmlspecialchars(file_get_contents($logFile)) . "</pre>";
} else {
    echo "<h1>Debug Log</h1><p>No log file found yet.</p>";
}
?>
