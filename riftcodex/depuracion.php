<?php
// Habilitar reporte de errores para diagnóstico
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error_log.txt');

// Crear archivo de log si no existe
if (!file_exists(__DIR__ . '/error_log.txt')) {
    file_put_contents(__DIR__ . '/error_log.txt', "=== Log de Errores - " . date('Y-m-d H:i:s') . " ===\n");
}
?>
