<?php

require_once dirname(__DIR__) . '/servicios/analisis_campeon.php';

function champion_kit_normalize_abilities($rawAbilities) {
    $rawAbilities = is_array($rawAbilities) ? $rawAbilities : [];
    $normalized = [];
    $effectTypes = champion_effect_types();
    $effectApplications = champion_effect_applications();

    foreach (champion_ability_slots() as $slot => $label) {
        $raw = isset($rawAbilities[$slot]) && is_array($rawAbilities[$slot]) ? $rawAbilities[$slot] : [];
        $name = substr(trim((string) ($raw['nombre'] ?? '')), 0, 100);
        if ($name === '') {
            $normalized[$slot] = [
                'nombre' => '',
                'imagen' => '',
                'descripcion' => '',
                'movilidad' => 0,
                'antimovilidad' => 0,
                'effects' => []
            ];
            continue;
        }
        $image = trim((string) ($raw['imagen'] ?? ''));
        if ($image !== '') {
            $scheme = strtolower((string) parse_url($image, PHP_URL_SCHEME));
            if (!filter_var($image, FILTER_VALIDATE_URL) || !in_array($scheme, ['http', 'https'], true)) {
                $image = '';
            }
        }

        $effects = [];
        foreach ((array) ($raw['effects'] ?? []) as $rawEffect) {
            if (!is_array($rawEffect)) {
                continue;
            }
            $type = strtolower(trim((string) ($rawEffect['tipo'] ?? '')));
            if (!isset($effectTypes[$type])) {
                continue;
            }
            $application = strtolower(trim((string) ($rawEffect['aplicacion'] ?? '')));
            if (!isset($effectApplications[$application])) {
                $application = 'skillshot';
            }
            $conditional = !empty($rawEffect['es_condicional']) ? 1 : 0;
            $effects[] = [
                'tipo' => $type,
                'aplicacion' => $application,
                'es_condicional' => $conditional,
                'condicion' => $conditional ? substr(trim((string) ($rawEffect['condicion'] ?? '')), 0, 255) : '',
                'dificultad' => $conditional ? max(1, min(3, (int) ($rawEffect['dificultad'] ?? 2))) : 0
            ];
        }

        $normalized[$slot] = [
            'nombre' => $name,
            'imagen' => substr($image, 0, 500),
            'descripcion' => $slot === 'p' ? substr(trim((string) ($raw['descripcion'] ?? '')), 0, 4000) : '',
            'movilidad' => champion_analysis_level($raw['movilidad'] ?? 0),
            'antimovilidad' => !empty($raw['antimovilidad']) ? 1 : 0,
            'effects' => $effects
        ];
    }

    return $normalized;
}

function champion_kits_load($conn, $championId) {
    $kits = [];
    $championId = (int) $championId;
    $stmt = $conn->prepare('SELECT id, nombre, habilidades_json, orden FROM champion_ability_kits WHERE campeon_id = ? ORDER BY orden ASC, id ASC');
    $stmt->bind_param('i', $championId);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $decoded = json_decode((string) $row['habilidades_json'], true);
        $row['abilities'] = champion_kit_normalize_abilities(is_array($decoded) ? $decoded : []);
        unset($row['habilidades_json']);
        $kits[] = $row;
    }
    $stmt->close();
    return $kits;
}

function champion_kit_find($conn, $championId, $kitId) {
    $championId = (int) $championId;
    $kitId = (int) $kitId;
    $stmt = $conn->prepare('SELECT id, nombre, habilidades_json, orden FROM champion_ability_kits WHERE id = ? AND campeon_id = ?');
    $stmt->bind_param('ii', $kitId, $championId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$row) {
        return null;
    }
    $decoded = json_decode((string) $row['habilidades_json'], true);
    $row['abilities'] = champion_kit_normalize_abilities(is_array($decoded) ? $decoded : []);
    unset($row['habilidades_json']);
    return $row;
}

function champion_kit_save($conn, $championId, $kitId, $name, $rawAbilities) {
    $championId = (int) $championId;
    $kitId = (int) $kitId;
    $name = substr(trim((string) $name), 0, 100);
    if ($championId <= 0 || $name === '') {
        return 0;
    }
    $json = json_encode(champion_kit_normalize_abilities($rawAbilities), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    if ($kitId > 0) {
        $existing = champion_kit_find($conn, $championId, $kitId);
        if (!$existing) {
            return 0;
        }
        $stmt = $conn->prepare('UPDATE champion_ability_kits SET nombre = ?, habilidades_json = ? WHERE id = ? AND campeon_id = ?');
        $stmt->bind_param('ssii', $name, $json, $kitId, $championId);
        $stmt->execute();
        $stmt->close();
        return $kitId;
    }

    $stmtOrder = $conn->prepare('SELECT COALESCE(MAX(orden), 0) + 1 AS siguiente FROM champion_ability_kits WHERE campeon_id = ?');
    $stmtOrder->bind_param('i', $championId);
    $stmtOrder->execute();
    $order = (int) ($stmtOrder->get_result()->fetch_assoc()['siguiente'] ?? 1);
    $stmtOrder->close();

    $stmt = $conn->prepare('INSERT INTO champion_ability_kits (campeon_id, nombre, habilidades_json, orden) VALUES (?, ?, ?, ?)');
    $stmt->bind_param('issi', $championId, $name, $json, $order);
    $stmt->execute();
    $newId = (int) $conn->insert_id;
    $stmt->close();
    return $newId;
}
