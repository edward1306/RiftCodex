<?php

function champion_image_positions_file() {
    return dirname(__DIR__) . '/config/posiciones-imagenes-campeones.json';
}

function champion_image_position_default() {
    return ['x' => 50, 'y' => 50, 'zoom' => 1.0];
}

function champion_image_positions_load() {
    $file = champion_image_positions_file();
    if (!is_file($file)) {
        return [];
    }

    $decoded = json_decode((string) file_get_contents($file), true);
    return is_array($decoded) ? $decoded : [];
}

function champion_image_position_normalize($x, $y, $zoom) {
    return [
        'x' => max(0, min(100, (int) round((float) $x))),
        'y' => max(0, min(100, (int) round((float) $y))),
        'zoom' => max(1, min(2, round((float) $zoom, 2)))
    ];
}

function champion_image_position_get($championId, $positions = null) {
    if (!is_array($positions)) {
        $positions = champion_image_positions_load();
    }

    $key = (string) (int) $championId;
    $position = isset($positions[$key]) && is_array($positions[$key])
        ? $positions[$key]
        : champion_image_position_default();

    return champion_image_position_normalize(
        $position['x'] ?? 50,
        $position['y'] ?? 50,
        $position['zoom'] ?? 1
    );
}

function champion_image_positions_write($positions) {
    $file = champion_image_positions_file();
    $directory = dirname($file);

    if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
        return false;
    }

    ksort($positions, SORT_NATURAL);
    $payload = empty($positions) ? new stdClass() : $positions;
    $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    return $json !== false && file_put_contents($file, $json . PHP_EOL, LOCK_EX) !== false;
}

function champion_image_position_save($championId, $x, $y, $zoom) {
    $championId = (int) $championId;
    if ($championId <= 0) {
        return false;
    }

    $positions = champion_image_positions_load();
    $positions[(string) $championId] = champion_image_position_normalize($x, $y, $zoom);
    return champion_image_positions_write($positions);
}

function champion_image_position_remove($championId) {
    $positions = champion_image_positions_load();
    $key = (string) (int) $championId;

    if (!isset($positions[$key])) {
        return true;
    }

    unset($positions[$key]);
    return champion_image_positions_write($positions);
}

function champion_image_position_style($position) {
    $position = champion_image_position_normalize(
        $position['x'] ?? 50,
        $position['y'] ?? 50,
        $position['zoom'] ?? 1
    );
    $hoverZoom = min(2.08, $position['zoom'] + 0.05);

    return '--image-x:' . $position['x'] . '%;'
        . '--image-y:' . $position['y'] . '%;'
        . '--image-zoom:' . $position['zoom'] . ';'
        . '--image-hover-zoom:' . $hoverZoom . ';';
}
