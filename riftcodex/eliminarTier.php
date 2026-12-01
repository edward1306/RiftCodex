<?php
require_once 'servicios/autorizacion.php';
require_admin('iniciarSesion.php');
include 'conexion.php';

$ajax = ($_POST['ajax'] ?? '') === '1';
$rolesValidos = ['todos', 'top', 'jungla', 'mid', 'adc', 'support'];
$rangosValidos = ['all', 'diamond_plus', 'master_plus', 'challenger_plus', 'super_server'];
$rolActual = $_POST['rol_actual'] ?? 'todos';
$rangoActual = $_POST['rango_actual'] ?? 'all';
$redirectRol = is_string($rolActual) && in_array($rolActual, $rolesValidos, true) ? $rolActual : 'todos';
$redirectRango = is_string($rangoActual) && in_array($rangoActual, $rangosValidos, true) ? $rangoActual : 'all';
$redirectBase = 'meta.php?vista=tiers&rol=' . urlencode($redirectRol) . '&rango=' . urlencode($redirectRango);

function tier_delete_reply($ok, $message, $redirectBase, $ajax, $status = 200) {
    if ($ajax) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok, 'message' => $message], JSON_UNESCAPED_UNICODE);
    } else {
        header('Location: ' . $redirectBase . '&' . ($ok ? 'ok=' : 'error=') . urlencode($message));
    }
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['tier_csrf']) || !is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['tier_csrf'], $_POST['csrf'])) {
    tier_delete_reply(false, 'Solicitud no valida. Recarga la pagina.', $redirectBase, $ajax, 403);
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    tier_delete_reply(false, 'ID invalido', $redirectBase, $ajax, 400);
}

$stmt = $conn->prepare('DELETE FROM meta_tierlist WHERE id = ?');
$stmt->bind_param('i', $id);
$ok = $stmt->execute() && $stmt->affected_rows === 1;
$stmt->close();
$conn->close();
tier_delete_reply($ok, $ok ? 'Campeon eliminado de esa linea' : 'No se pudo eliminar el registro', $redirectBase, $ajax, $ok ? 200 : 404);
