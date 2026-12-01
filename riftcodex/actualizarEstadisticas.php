<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Este actualizador solo se ejecuta desde la terminal.'); }
require_once 'servicios/estadisticas_wild_rift.php';
$arguments = array_slice($argv, 1);
if (in_array('--help', $arguments, true)) {
    echo "php actualizarEstadisticas.php           Actualiza si vencio el cache.\nphp actualizarEstadisticas.php --force   Solicita una consulta manual (minimo 60 s entre intentos).\n";
    exit(0);
}
foreach ($arguments as $argument) {
    if ($argument !== '--force') { fwrite(STDERR, "Opcion no valida. Usa --help.\n"); exit(1); }
}
try {
    require 'conexion.php';
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $result = wr_stats_get($conn, 'top', 'all', in_array('--force', $arguments, true));
    $linked = wr_stats_schema_ready($conn) ? (int) wr_stats_query($conn, 'SELECT COUNT(*) AS total FROM champion_external_ids WHERE external_id IS NOT NULL')->fetch_assoc()['total'] : 0;
    echo json_encode(['status' => $result['status'], 'source_date' => $result['source_date'], 'last_checked_at' => $result['last_checked_at'], 'linked_champions' => $linked, 'warning' => $result['warning']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
    exit($result['status'] === 'fresh' ? 0 : 1);
} catch (Throwable $error) {
    fwrite(STDERR, 'No se pudieron actualizar las estadisticas: ' . $error->getMessage() . "\n");
    exit(1);
}
