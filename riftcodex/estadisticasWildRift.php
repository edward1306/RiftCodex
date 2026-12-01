<?php
require_once 'servicios/autorizacion.php';
require_once 'servicios/estadisticas_wild_rift.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store, no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');

$admin = isset($_SESSION['user_id']) && is_admin();
if ($admin && empty($_SESSION['wildrift_stats_csrf'])) $_SESSION['wildrift_stats_csrf'] = bin2hex(random_bytes(32));
$csrf = $admin ? $_SESSION['wildrift_stats_csrf'] : null;
$method = $_SERVER['REQUEST_METHOD'];
$input = $method === 'POST' ? $_POST : $_GET;
$role = $input['rol'] ?? 'top';
$rank = $input['rango'] ?? 'all';
$fallback = $input['fallback'] ?? 'none';
$force = false;

function wr_stats_send($payload, $status) {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    wr_stats_send(['status' => 'unavailable', 'message' => 'Metodo no permitido.'], 405);
}
if (!is_string($role) || !is_string($rank) || !is_string($fallback) || ($role !== 'todos' && !isset(wr_stats_roles()[$role])) || !in_array($rank, wr_stats_ranks(), true) || !in_array($fallback, ['none', 'nearest'], true)) wr_stats_send(['status' => 'unavailable', 'message' => 'Selecciona una posicion, un rango y un modo de datos validos.'], 400);
if ($method === 'POST') {
    if (!$admin) wr_stats_send(['status' => 'unavailable', 'message' => 'Necesitas permisos de administrador para forzar una actualizacion.'], 403);
    $token = is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : '';
    if (!hash_equals($csrf, $token)) wr_stats_send(['status' => 'unavailable', 'message' => 'La sesion del formulario ha caducado. Recarga la pagina.'], 403);
    if (($_POST['action'] ?? '') !== 'refresh') wr_stats_send(['status' => 'unavailable', 'message' => 'Accion no valida.'], 400);
    $force = true;
}
// No bloquear otras paginas del mismo visitante durante la consulta HTTPS.
session_write_close();
try {
    require 'conexion.php';
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $result = wr_stats_get($conn, $role, $rank, $force, null, null, $fallback);
    $result['can_refresh'] = $admin;
    $result['csrf'] = $csrf;
    if (!empty($result['refresh_throttled'])) {
        header('Retry-After: 60');
        wr_stats_send($result, 429);
    }
    wr_stats_send($result, $result['status'] === 'unavailable' ? 503 : 200);
} catch (Throwable $error) {
    error_log('Rift Codex statistics: ' . $error->getMessage());
    wr_stats_send(['status' => 'unavailable', 'source' => ['name' => 'Wild Rift China', 'url' => WR_STATS_URL, 'region' => 'China'], 'source_date' => null, 'fetched_at' => null, 'last_checked_at' => null, 'warning' => 'Estadisticas no disponibles. No se pudo consultar el almacenamiento local.', 'rank' => $rank, 'role' => $role, 'fallback' => $fallback, 'champions' => [], 'can_refresh' => $admin, 'csrf' => $csrf], 503);
}
