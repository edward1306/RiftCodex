<?php
require_once 'servicios/autorizacion.php';
require_admin('iniciarSesion.php');
include 'conexion.php';
require_once 'servicios/posiciones_imagen_campeon.php';
require_once 'servicios/analisis_campeon.php';
require_once 'servicios/imagenes_tarjeta_campeon.php';
require_once 'servicios/estadisticas_wild_rift.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: agregarCampeon.php");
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

$nombre = trim($_POST['nombre'] ?? '');
$rol = normalizar_roles($_POST['roles'] ?? [], $_POST['rol'] ?? '');
$imagen = trim($_POST['imagen'] ?? '');
$imagenIcono = trim($_POST['imagen_icono'] ?? '');
$imagenFondo = trim($_POST['imagen_fondo'] ?? '');
$counters = normalizar_ids($_POST['counters'] ?? []);
$fuertes = normalizar_ids($_POST['fuertes'] ?? []);
$items = normalizar_ids($_POST['items'] ?? []);
$posicionImagen = champion_image_position_normalize(
    $_POST['imagen_pos_x'] ?? 50,
    $_POST['imagen_pos_y'] ?? 50,
    $_POST['imagen_zoom'] ?? 1
);

if ($nombre === '' || $rol === '') {
    header("Location: agregarCampeon.php?error=Completa nombre, roles e imagen");
    exit;
}

try {
    $imagen = champion_card_image_resolve($nombre, $_POST, $_FILES);
    champion_card_directory($nombre);
} catch (Throwable $e) {
    header('Location: agregarCampeon.php?error=' . rawurlencode($e->getMessage()));
    exit;
}

$conn->begin_transaction();

try {
    $stmt = $conn->prepare("INSERT INTO campeones(nombre, rol, imagen, imagen_icono, imagen_fondo) VALUES(?, ?, ?, NULLIF(?, ''), NULLIF(?, ''))");
    $stmt->bind_param("sssss", $nombre, $rol, $imagen, $imagenIcono, $imagenFondo);
    $stmt->execute();
    $campeonId = (int) $conn->insert_id;
    $stmt->close();

    $stmtCounter = $conn->prepare("INSERT INTO campeon_counters(campeon_id, counter_id) VALUES(?, ?)");
    foreach ($counters as $counter) {
        if ($counter === $campeonId) {
            continue;
        }
        $stmtCounter->bind_param("ii", $campeonId, $counter);
        $stmtCounter->execute();
    }
    $stmtCounter->close();

    $stmtFuerte = $conn->prepare("INSERT INTO campeon_fuertes(campeon_id, fuerte_id) VALUES(?, ?)");
    foreach ($fuertes as $fuerte) {
        if ($fuerte === $campeonId) {
            continue;
        }
        $stmtFuerte->bind_param("ii", $campeonId, $fuerte);
        $stmtFuerte->execute();
    }
    $stmtFuerte->close();

    $stmtItem = $conn->prepare("INSERT INTO campeon_items(campeon_id, item_id) VALUES(?, ?)");
    foreach ($items as $item) {
        $stmtItem->bind_param("ii", $campeonId, $item);
        $stmtItem->execute();
    }
    $stmtItem->close();

    champion_analysis_save(
        $conn,
        $campeonId,
        $_POST['traits'] ?? [],
        $_POST['abilities'] ?? []
    );

    if (($_POST['stats_mapping_present'] ?? '') === '1' && wr_stats_schema_ready($conn)) {
        $statsExternalId = $_POST['stats_external_id'] ?? '__auto__';
        if (!is_string($statsExternalId)) throw new RuntimeException('La vinculacion de estadisticas no es valida.');
        wr_stats_mapping_save($conn, $campeonId, $statsExternalId);
    }

    $conn->commit();
    champion_image_position_save(
        $campeonId,
        $posicionImagen['x'],
        $posicionImagen['y'],
        $posicionImagen['zoom']
    );
    header("Location: campeones.php?ok=Campeon agregado correctamente");
    exit;
} catch (Throwable $e) {
    $conn->rollback();
    header("Location: agregarCampeon.php?error=No se pudo guardar el campeon");
    exit;
}
