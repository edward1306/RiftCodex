<?php
require_once 'servicios/autorizacion.php';
require_admin('iniciarSesion.php');
include 'conexion.php';

$ajax = ($_POST['ajax'] ?? '') === '1';
$rolesValidos = ['top', 'jungla', 'mid', 'adc', 'support'];
$tiersValidos = ['S+', 'S', 'A', 'B', 'C'];
$rangosValidos = ['all', 'diamond_plus', 'master_plus', 'challenger_plus', 'super_server'];
$rolActual = $_POST['rol_actual'] ?? 'todos';
$rangoActual = $_POST['rango_actual'] ?? 'all';
$redirectRol = is_string($rolActual) && in_array($rolActual, array_merge(['todos'], $rolesValidos), true) ? $rolActual : 'todos';
$redirectRango = is_string($rangoActual) && in_array($rangoActual, $rangosValidos, true) ? $rangoActual : 'all';
$redirectBase = 'meta.php?vista=tiers&rol=' . urlencode($redirectRol) . '&rango=' . urlencode($redirectRango);

function tier_save_reply($ok, $message, $redirectBase, $ajax, $status = 200) {
    if ($ajax) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok, 'message' => $message], JSON_UNESCAPED_UNICODE);
    } else {
        header('Location: ' . $redirectBase . '&' . ($ok ? 'ok=' : 'error=') . urlencode($message));
    }
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') tier_save_reply(false, 'Metodo no permitido', $redirectBase, $ajax, 405);
$csrf = $_POST['csrf'] ?? '';
if (!is_string($csrf) || !isset($_SESSION['tier_csrf']) || !hash_equals($_SESSION['tier_csrf'], $csrf)) tier_save_reply(false, 'La sesion ha caducado. Recarga la pagina.', $redirectBase, $ajax, 403);

$campeonId = filter_var($_POST['campeon_id'] ?? null, FILTER_VALIDATE_INT);
$rol = $_POST['rol'] ?? '';
$tier = $_POST['tier'] ?? '';
if (!$campeonId || $campeonId <= 0 || !is_string($rol) || !in_array($rol, $rolesValidos, true) || !is_string($tier) || !in_array($tier, $tiersValidos, true)) {
    tier_save_reply(false, 'Selecciona un campeon, una linea y un tier validos.', $redirectBase, $ajax, 400);
}

$stmt = $conn->prepare('SELECT nombre FROM campeones WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $campeonId);
$stmt->execute();
$campeon = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$campeon) tier_save_reply(false, 'Campeon no encontrado', $redirectBase, $ajax, 404);

try {
    $stmt = $conn->prepare('INSERT INTO meta_tierlist (campeon_id, rol, tier) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE tier = VALUES(tier)');
    $stmt->bind_param('iss', $campeonId, $rol, $tier);
    $stmt->execute();
    $stmt->close();
    tier_save_reply(true, $campeon['nombre'] . ' guardado en ' . ucfirst($rol) . ' · ' . $tier, $redirectBase, $ajax);
} catch (Throwable $error) {
    error_log('Rift Codex tier save: ' . $error->getMessage());
    tier_save_reply(false, 'No se pudo guardar el tier. Comprueba que aplicaste la migracion 013.', $redirectBase, $ajax, 500);
}
