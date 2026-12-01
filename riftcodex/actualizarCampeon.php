<?php
require_once 'servicios/autorizacion.php';
require_admin('iniciarSesion.php');
include 'conexion.php';
require_once 'servicios/posiciones_imagen_campeon.php';
require_once 'servicios/analisis_campeon.php';
require_once 'servicios/imagenes_tarjeta_campeon.php';
require_once 'servicios/estadisticas_wild_rift.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: campeones.php");
    exit;
}

function normalizar_ids($values) {
    if (!is_array($values)) {
        return [];
    }

    return array_values(array_unique(array_filter(array_map('intval', $values), function ($id) {
        return $id > 0;
    })));
}

function normalizar_roles($rawRoles, $fallbackRol) {
    $validos = ['top', 'jungla', 'mid', 'adc', 'support'];
    $roles = is_array($rawRoles) ? $rawRoles : explode(',', (string) $fallbackRol);
    $roles = array_map(function ($rol) {
        return strtolower(trim($rol));
    }, $roles);

    $roles = array_values(array_unique(array_intersect($roles, $validos)));
    return implode(',', $roles);
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$nombre = trim($_POST['nombre'] ?? '');
$rol = normalizar_roles($_POST['roles'] ?? [], $_POST['rol'] ?? '');
$imagen = trim($_POST['imagen'] ?? '');
$imagenIcono = trim($_POST['imagen_icono'] ?? '');
$imagenFondo = trim($_POST['imagen_fondo'] ?? '');
$countersDebiles = normalizar_ids($_POST['counter_debil'] ?? []);
$countersFuertes = normalizar_ids($_POST['counter_fuerte'] ?? []);
$items = normalizar_ids($_POST['items'] ?? []);
$posicionImagen = champion_image_position_normalize(
    $_POST['imagen_pos_x'] ?? 50,
    $_POST['imagen_pos_y'] ?? 50,
    $_POST['imagen_zoom'] ?? 1
);

if ($id <= 0 || $nombre === '' || $rol === '') {
    header("Location: campeones.php?error=Datos invalidos para actualizar campeon");
    exit;
}

try {
    $current = $conn->prepare('SELECT nombre FROM campeones WHERE id = ?');
    $current->bind_param('i', $id);
    $current->execute();
    $existing = $current->get_result()->fetch_assoc();
    $current->close();
    if (!$existing) throw new RuntimeException('El campeon no existe.');
    $imagen = champion_card_image_resolve($existing['nombre'], $_POST, $_FILES);
} catch (Throwable $e) {
    header('Location: editarCampeon.php?id=' . $id . '&error=' . rawurlencode($e->getMessage()));
    exit;
}

$conn->begin_transaction();

try {
    $stmt = $conn->prepare("UPDATE campeones SET nombre = ?, rol = ?, imagen = ?, imagen_icono = NULLIF(?, ''), imagen_fondo = NULLIF(?, ''), actualizado_en = CURRENT_TIMESTAMP WHERE id = ?");
    $stmt->bind_param("sssssi", $nombre, $rol, $imagen, $imagenIcono, $imagenFondo, $id);
    $stmt->execute();
    $stmt->close();

    $stmtDeleteCounters = $conn->prepare("DELETE FROM campeon_counters WHERE campeon_id = ?");
    $stmtDeleteCounters->bind_param("i", $id);
    $stmtDeleteCounters->execute();
    $stmtDeleteCounters->close();

    $stmtDeleteFuertes = $conn->prepare("DELETE FROM campeon_fuertes WHERE campeon_id = ?");
    $stmtDeleteFuertes->bind_param("i", $id);
    $stmtDeleteFuertes->execute();
    $stmtDeleteFuertes->close();

    $stmtDeleteItems = $conn->prepare("DELETE FROM campeon_items WHERE campeon_id = ?");
    $stmtDeleteItems->bind_param("i", $id);
    $stmtDeleteItems->execute();
    $stmtDeleteItems->close();

    $stmtDebil = $conn->prepare("INSERT INTO campeon_counters (campeon_id, counter_id) VALUES (?, ?)");
    foreach ($countersDebiles as $counterId) {
        if ($counterId === $id) {
            continue;
        }
        $stmtDebil->bind_param("ii", $id, $counterId);
        $stmtDebil->execute();
    }
    $stmtDebil->close();

    $stmtFuerte = $conn->prepare("INSERT INTO campeon_fuertes (campeon_id, fuerte_id) VALUES (?, ?)");
    foreach ($countersFuertes as $counterId) {
        if ($counterId === $id) {
            continue;
        }
        $stmtFuerte->bind_param("ii", $id, $counterId);
        $stmtFuerte->execute();
    }
    $stmtFuerte->close();

    $stmtItem = $conn->prepare("INSERT INTO campeon_items (campeon_id, item_id) VALUES (?, ?)");
    foreach ($items as $itemId) {
        $stmtItem->bind_param("ii", $id, $itemId);
        $stmtItem->execute();
    }
    $stmtItem->close();

    champion_analysis_save(
        $conn,
        $id,
        $_POST['traits'] ?? [],
        $_POST['abilities'] ?? []
    );

    if (($_POST['stats_mapping_present'] ?? '') === '1' && wr_stats_schema_ready($conn)) {
        $statsExternalId = $_POST['stats_external_id'] ?? '__auto__';
        if (!is_string($statsExternalId)) throw new RuntimeException('La vinculacion de estadisticas no es valida.');
        wr_stats_mapping_save($conn, $id, $statsExternalId);
    }

    $conn->commit();
    champion_image_position_save(
        $id,
        $posicionImagen['x'],
        $posicionImagen['y'],
        $posicionImagen['zoom']
    );
    header("Location: campeones.php?ok=Campeon actualizado correctamente&retorno=edicion");
    exit;
} catch (Throwable $e) {
    $conn->rollback();
    header("Location: editarCampeon.php?id=" . $id . "&error=No se pudo actualizar el campeon");
    exit;
}
