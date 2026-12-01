<?php
require_once 'servicios/autorizacion.php';
require_admin('iniciarSesion.php');
include 'conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: campeones.php');
    exit;
}

$campeonId = isset($_POST['campeon_id']) ? (int) $_POST['campeon_id'] : 0;
$buildId = isset($_POST['build_id']) ? (int) $_POST['build_id'] : 0;
$nombre = trim($_POST['nombre'] ?? '');
$rol = trim($_POST['rol'] ?? '');
$descripcion = trim($_POST['descripcion'] ?? '');
$items = isset($_POST['items']) && is_array($_POST['items']) ? $_POST['items'] : [];
$alternatives = isset($_POST['alternatives']) && is_array($_POST['alternatives']) ? $_POST['alternatives'] : [];
$itemIds = [];
$alternativeIds = [];
$usedItems = [];
for ($orden = 1; $orden <= 6; $orden++) {
    $itemId = (int) ($items[$orden] ?? 0);
    if ($itemId > 0 && !in_array($itemId, $usedItems, true)) {
        $itemIds[$orden] = $itemId;
        $usedItems[] = $itemId;
    }
    $alternativeId = (int) ($alternatives[$orden] ?? 0);
    if (isset($itemIds[$orden]) && $alternativeId > 0 && $alternativeId !== $itemIds[$orden]) {
        $alternativeIds[$orden] = $alternativeId;
    }
}

if ($campeonId <= 0 || $nombre === '' || empty($itemIds)) {
    header('Location: gestionarConfiguraciones.php?campeon_id=' . $campeonId . '&error=Completa nombre y al menos un item');
    exit;
}

if ($buildId > 0) {
    $stmtOwnedBuild = $conn->prepare('SELECT id FROM champion_builds WHERE id = ? AND campeon_id = ?');
    $stmtOwnedBuild->bind_param('ii', $buildId, $campeonId);
    $stmtOwnedBuild->execute();
    $ownedBuild = $stmtOwnedBuild->get_result()->fetch_assoc();
    $stmtOwnedBuild->close();
    if (!$ownedBuild) {
        header('Location: gestionarConfiguraciones.php?campeon_id=' . $campeonId . '&error=Build no encontrada');
        exit;
    }
}

$conn->begin_transaction();

try {
    if ($buildId > 0) {
        $stmt = $conn->prepare("UPDATE champion_builds SET nombre = ?, rol = ?, descripcion = ? WHERE id = ? AND campeon_id = ?");
        $stmt->bind_param("sssii", $nombre, $rol, $descripcion, $buildId, $campeonId);
        $stmt->execute();
        $stmt->close();

        $stmtDeleteAlternatives = $conn->prepare('DELETE FROM champion_build_item_alternatives WHERE build_id = ?');
        $stmtDeleteAlternatives->bind_param('i', $buildId);
        $stmtDeleteAlternatives->execute();
        $stmtDeleteAlternatives->close();

        $stmtDeleteItems = $conn->prepare('DELETE FROM champion_build_items WHERE build_id = ?');
        $stmtDeleteItems->bind_param('i', $buildId);
        $stmtDeleteItems->execute();
        $stmtDeleteItems->close();
    } else {
        $stmt = $conn->prepare("INSERT INTO champion_builds (campeon_id, nombre, rol, descripcion) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $campeonId, $nombre, $rol, $descripcion);
        $stmt->execute();
        $buildId = (int) $conn->insert_id;
        $stmt->close();
    }

    $stmtItem = $conn->prepare("INSERT INTO champion_build_items (build_id, item_id, orden) VALUES (?, ?, ?)");
    foreach ($itemIds as $orden => $itemId) {
        $stmtItem->bind_param("iii", $buildId, $itemId, $orden);
        $stmtItem->execute();
    }
    $stmtItem->close();

    if (!empty($alternativeIds)) {
        $stmtAlternative = $conn->prepare('INSERT INTO champion_build_item_alternatives (build_id, item_id, orden) VALUES (?, ?, ?)');
        foreach ($alternativeIds as $orden => $itemId) {
            $stmtAlternative->bind_param('iii', $buildId, $itemId, $orden);
            $stmtAlternative->execute();
        }
        $stmtAlternative->close();
    }

    $conn->commit();
    header('Location: gestionarConfiguraciones.php?campeon_id=' . $campeonId . '&edit_id=' . $buildId . '&ok=Build guardada correctamente');
    exit;
} catch (Throwable $e) {
    $conn->rollback();
    header('Location: gestionarConfiguraciones.php?campeon_id=' . $campeonId . '&error=No se pudo guardar la build');
    exit;
}
