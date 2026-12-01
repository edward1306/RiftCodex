<?php
include __DIR__ . '/conexion.php';
require_once __DIR__ . '/componentes/iconos_roles.php';
header('Content-Type: application/json; charset=utf-8');

$campeonId = isset($_GET['campeon_id']) ? (int) $_GET['campeon_id'] : 0;
if ($campeonId <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Campeon invalido']);
    exit;
}

$stmtChampion = $conn->prepare('SELECT nombre FROM campeones WHERE id = ?');
$stmtChampion->bind_param('i', $campeonId);
$stmtChampion->execute();
$champion = $stmtChampion->get_result()->fetch_assoc();
$stmtChampion->close();
if (!$champion) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'message' => 'Campeon no encontrado']);
    exit;
}

$builds = [];
$positions = [];
$stmtBuilds = $conn->prepare('SELECT id, nombre, rol FROM champion_builds WHERE campeon_id = ? ORDER BY actualizado_en DESC, id DESC');
$stmtBuilds->bind_param('i', $campeonId);
$stmtBuilds->execute();
$resultBuilds = $stmtBuilds->get_result();
while ($build = $resultBuilds->fetch_assoc()) {
    $build['id'] = (int) $build['id'];
    $build['items'] = [];
    $build['alternatives'] = 0;
    $build['role_icons'] = build_role_icon_keys($build['rol'] ?? '');
    $positions[$build['id']] = count($builds);
    $builds[] = $build;
}
$stmtBuilds->close();

if (!empty($builds)) {
    $stmtItems = $conn->prepare('SELECT bi.build_id, bi.orden, i.nombre, i.imagen
                                 FROM champion_build_items bi
                                 INNER JOIN champion_builds b ON b.id = bi.build_id
                                 INNER JOIN items i ON i.id = bi.item_id
                                 WHERE b.campeon_id = ?
                                 ORDER BY bi.build_id ASC, bi.orden ASC');
    $stmtItems->bind_param('i', $campeonId);
    $stmtItems->execute();
    $resultItems = $stmtItems->get_result();
    while ($item = $resultItems->fetch_assoc()) {
        $buildId = (int) $item['build_id'];
        if (isset($positions[$buildId])) {
            unset($item['build_id']);
            $item['orden'] = (int) $item['orden'];
            $builds[$positions[$buildId]]['items'][] = $item;
        }
    }
    $stmtItems->close();

    $stmtAlternatives = $conn->prepare('SELECT bia.build_id, COUNT(*) AS total
                                        FROM champion_build_item_alternatives bia
                                        INNER JOIN champion_builds b ON b.id = bia.build_id
                                        WHERE b.campeon_id = ?
                                        GROUP BY bia.build_id');
    $stmtAlternatives->bind_param('i', $campeonId);
    $stmtAlternatives->execute();
    $resultAlternatives = $stmtAlternatives->get_result();
    while ($row = $resultAlternatives->fetch_assoc()) {
        $buildId = (int) $row['build_id'];
        if (isset($positions[$buildId])) {
            $builds[$positions[$buildId]]['alternatives'] = (int) $row['total'];
        }
    }
    $stmtAlternatives->close();
}

echo json_encode([
    'ok' => true,
    'champion' => ['id' => $campeonId, 'nombre' => $champion['nombre']],
    'builds' => $builds
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
