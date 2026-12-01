<?php
require_once __DIR__ . '/servicios/sesion.php';
require_once __DIR__ . '/servicios/estadisticas_wild_rift.php';
require_once __DIR__ . '/servicios/sugerencias_veto_enfrentamiento.php';
include __DIR__ . '/conexion.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');
$rolesValidos = ['top' => 'Top', 'jungla' => 'JG', 'mid' => 'Mid', 'adc' => 'ADC', 'support' => 'Support'];
$rol = isset($_GET['rol']) && is_string($_GET['rol']) ? strtolower(trim($_GET['rol'])) : '';
if (!isset($rolesValidos[$rol])) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Selecciona una posicion valida.'], JSON_UNESCAPED_UNICODE);
    exit();
}

$userId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
session_write_close();
$respuesta = [
    'ok' => true,
    'rol' => $rol,
    'label' => $rolesValidos[$rol],
    'authenticated' => $userId !== null,
    'perdidas' => [],
    'meta' => [],
    'stats_status' => 'unavailable',
    'stats_warning' => 'Win Rate no disponible.',
    'tier_warning' => null
];

if ($userId !== null) {
    $sqlPerdidas = "SELECT c.id, c.nombre,
                          COALESCE(NULLIF(c.imagen_icono, ''), c.imagen) AS imagen,
                          COUNT(DISTINCT hm.id) AS derrotas
                   FROM historial_matchups hm
                   INNER JOIN historial_matchup_campeones hmc ON hmc.matchup_id = hm.id
                   INNER JOIN campeones c ON c.id = hmc.campeon_id
                   WHERE hm.user_id = ? AND hm.resultado = 'perdiste' AND hmc.team = 'enemigo'
                     AND FIND_IN_SET(?, REPLACE(LOWER(c.rol), ' ', '')) > 0
                   GROUP BY c.id, c.nombre, c.imagen_icono, c.imagen
                   ORDER BY derrotas DESC, c.nombre ASC LIMIT 3";
    $stmt = $conn->prepare($sqlPerdidas);
    $stmt->bind_param('is', $userId, $rol);
    $stmt->execute();
    $rows = $stmt->get_result();
    while ($row = $rows->fetch_assoc()) {
        $respuesta['perdidas'][] = ['id' => (int) $row['id'], 'nombre' => $row['nombre'], 'imagen' => $row['imagen'] ?? '', 'derrotas' => (int) $row['derrotas']];
    }
    $stmt->close();
}

$tierRows = [];
try {
    $stmt = $conn->prepare("SELECT c.id, c.nombre, COALESCE(NULLIF(c.imagen_icono, ''), c.imagen) AS imagen, mt.tier
                            FROM meta_tierlist mt INNER JOIN campeones c ON c.id = mt.campeon_id WHERE mt.rol = ?");
    $stmt->bind_param('s', $rol);
    $stmt->execute();
    $rows = $stmt->get_result();
    while ($row = $rows->fetch_assoc()) $tierRows[] = $row;
    $stmt->close();
} catch (Throwable $error) {
    error_log('Rift Codex matchup Ban tiers: ' . $error->getMessage());
    $respuesta['tier_warning'] = 'Tier list no disponible. Falta aplicar la migracion 013.';
}

$statsRows = [];
try {
    $stats = wr_stats_get($conn, $rol, 'all', false, null, null, 'none');
    if (in_array($stats['status'], ['fresh', 'stale'], true)) {
        $statsRows = $stats['champions'];
        $respuesta['stats_status'] = $stats['status'];
        $respuesta['stats_warning'] = $stats['status'] === 'stale' ? 'Win Rate basado en datos desactualizados de China.' : null;
    }
} catch (Throwable $error) {
    error_log('Rift Codex matchup Ban stats: ' . $error->getMessage());
}

$selection = matchup_ban_select($tierRows, $statsRows);
$respuesta['meta'] = $selection['meta'];
$respuesta['top_tier_count'] = $selection['top_tier_count'];
$respuesta['top_win_count'] = $selection['top_win_count'];
echo json_encode($respuesta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
$conn->close();
