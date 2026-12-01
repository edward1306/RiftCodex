<?php

function champion_trait_definitions() {
    return [
        'engage' => 'Engage',
        'poke' => 'Poke',
        'frontline' => 'Frontline',
        'curacion' => 'Curacion',
        'dano_fisico' => 'Dano fisico',
        'dano_magico' => 'Dano magico',
        'escalado' => 'Escalado',
        'control' => 'Control'
    ];
}

function champion_ability_slots() {
    return ['p' => 'Pasiva', 'q' => 'Q', 'w' => 'W', 'e' => 'E', 'r' => 'R'];
}

function champion_effect_types() {
    return [
        'stun' => ['label' => 'Stun', 'category' => 'hard'],
        'root' => ['label' => 'Root', 'category' => 'hard'],
        'knockup' => ['label' => 'Knock-up', 'category' => 'hard'],
        'miedo' => ['label' => 'Miedo', 'category' => 'hard'],
        'encanto' => ['label' => 'Encanto', 'category' => 'hard'],
        'provocacion' => ['label' => 'Provocacion', 'category' => 'hard'],
        'supresion' => ['label' => 'Supresion', 'category' => 'hard'],
        'desplazamiento' => ['label' => 'Desplazamiento', 'category' => 'hard'],
        'silencio' => ['label' => 'Silencio', 'category' => 'soft'],
        'slow' => ['label' => 'Ralentizacion', 'category' => 'soft'],
        'otro_fuerte' => ['label' => 'Otro control fuerte', 'category' => 'hard'],
        'otro_suave' => ['label' => 'Otro control suave', 'category' => 'soft']
    ];
}

function champion_effect_applications() {
    return [
        'objetivo' => 'Objetivo directo',
        'area' => 'Area',
        'skillshot' => 'Skillshot'
    ];
}

function champion_effect_difficulties() {
    return [1 => 'Facil', 2 => 'Media', 3 => 'Dificil'];
}

function champion_mobility_descriptions() {
    return [
        0 => 'No tiene movilidad.',
        1 => 'Aumenta su velocidad de movimiento.',
        2 => 'Tiene un desplazamiento corto o suficiente para saltar algunos muros.',
        3 => 'Tiene varios desplazamientos o puede recorrer distancias largas.'
    ];
}

function champion_analysis_defaults() {
    $traits = ['revisado' => 0];
    foreach (champion_trait_definitions() as $key => $label) {
        $traits[$key] = 0;
    }

    $abilities = [];
    foreach (champion_ability_slots() as $slot => $label) {
        $abilities[$slot] = [
            'nombre' => '',
            'imagen' => '',
            'descripcion' => '',
            'control_objetivo' => 0,
            'control_area' => 0,
            'control_suave' => 0,
            'movilidad' => 0,
            'antimovilidad' => 0,
            'effects' => []
        ];
    }

    return ['traits' => $traits, 'abilities' => $abilities];
}

function champion_analysis_level($value) {
    return max(0, min(3, (int) $value));
}

function champion_analysis_load($conn, $championId) {
    $analysis = champion_analysis_defaults();
    $championId = (int) $championId;

    $stmtTraits = $conn->prepare('SELECT engage, poke, frontline, curacion, dano_fisico, dano_magico, escalado, control, revisado FROM champion_traits WHERE campeon_id = ?');
    $stmtTraits->bind_param('i', $championId);
    $stmtTraits->execute();
    $traitsRow = $stmtTraits->get_result()->fetch_assoc();
    $stmtTraits->close();
    if ($traitsRow) {
        $analysis['traits'] = array_merge($analysis['traits'], $traitsRow);
    }

    $stmtAbilities = $conn->prepare('SELECT slot, nombre, imagen, descripcion, control_objetivo, control_area, control_suave, movilidad, antimovilidad FROM champion_abilities WHERE campeon_id = ?');
    $stmtAbilities->bind_param('i', $championId);
    $stmtAbilities->execute();
    $resultAbilities = $stmtAbilities->get_result();
    while ($ability = $resultAbilities->fetch_assoc()) {
        $slot = strtolower($ability['slot'] ?? '');
        if (isset($analysis['abilities'][$slot])) {
            $analysis['abilities'][$slot] = array_merge($analysis['abilities'][$slot], $ability);
        }
    }
    $stmtAbilities->close();

    $stmtEffects = $conn->prepare('SELECT ca.slot, cae.id, cae.tipo, cae.categoria, cae.aplicacion, cae.es_condicional, cae.condicion, cae.dificultad
        FROM champion_ability_effects cae
        INNER JOIN champion_abilities ca ON ca.id = cae.habilidad_id
        WHERE ca.campeon_id = ?
        ORDER BY ca.id ASC, cae.id ASC');
    $stmtEffects->bind_param('i', $championId);
    $stmtEffects->execute();
    $resultEffects = $stmtEffects->get_result();
    while ($effect = $resultEffects->fetch_assoc()) {
        $slot = strtolower($effect['slot'] ?? '');
        if (isset($analysis['abilities'][$slot])) {
            $analysis['abilities'][$slot]['effects'][] = $effect;
        }
    }
    $stmtEffects->close();

    return $analysis;
}

function champion_analysis_save($conn, $championId, $rawTraits, $rawAbilities) {
    $championId = (int) $championId;
    $rawTraits = is_array($rawTraits) ? $rawTraits : [];
    $rawAbilities = is_array($rawAbilities) ? $rawAbilities : [];

    $engage = champion_analysis_level($rawTraits['engage'] ?? 0);
    $poke = champion_analysis_level($rawTraits['poke'] ?? 0);
    $frontline = champion_analysis_level($rawTraits['frontline'] ?? 0);
    $curacion = champion_analysis_level($rawTraits['curacion'] ?? 0);
    $danoFisico = champion_analysis_level($rawTraits['dano_fisico'] ?? 0);
    $danoMagico = champion_analysis_level($rawTraits['dano_magico'] ?? 0);
    $escalado = champion_analysis_level($rawTraits['escalado'] ?? 0);
    $control = champion_analysis_level($rawTraits['control'] ?? 0);
    $revisado = !empty($rawTraits['revisado']) ? 1 : 0;

    $stmtTraits = $conn->prepare('INSERT INTO champion_traits
        (campeon_id, engage, poke, frontline, curacion, dano_fisico, dano_magico, escalado, control, revisado)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE engage = VALUES(engage), poke = VALUES(poke), frontline = VALUES(frontline),
        curacion = VALUES(curacion), dano_fisico = VALUES(dano_fisico), dano_magico = VALUES(dano_magico),
        escalado = VALUES(escalado), control = VALUES(control), revisado = VALUES(revisado)');
    $stmtTraits->bind_param('iiiiiiiiii', $championId, $engage, $poke, $frontline, $curacion, $danoFisico, $danoMagico, $escalado, $control, $revisado);
    $stmtTraits->execute();
    $stmtTraits->close();

    $stmtAbility = $conn->prepare('INSERT INTO champion_abilities
        (campeon_id, slot, nombre, imagen, descripcion, control_objetivo, control_area, control_suave, movilidad, antimovilidad)
        VALUES (?, ?, NULLIF(?, \'\'), NULLIF(?, \'\'), NULLIF(?, \'\'), ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), imagen = VALUES(imagen), descripcion = VALUES(descripcion), control_objetivo = VALUES(control_objetivo),
        control_area = VALUES(control_area), control_suave = VALUES(control_suave),
        movilidad = VALUES(movilidad), antimovilidad = VALUES(antimovilidad), id = LAST_INSERT_ID(id)');

    $stmtDeleteEffects = $conn->prepare('DELETE FROM champion_ability_effects WHERE habilidad_id = ?');
    $stmtInsertEffect = $conn->prepare('INSERT INTO champion_ability_effects
        (habilidad_id, tipo, categoria, aplicacion, es_condicional, condicion, dificultad)
        VALUES (?, ?, ?, ?, ?, NULLIF(?, \'\'), ?)');
    $effectTypes = champion_effect_types();
    $effectApplications = champion_effect_applications();

    foreach (champion_ability_slots() as $slot => $label) {
        $ability = isset($rawAbilities[$slot]) && is_array($rawAbilities[$slot]) ? $rawAbilities[$slot] : [];
        $name = trim((string) ($ability['nombre'] ?? ''));
        if ($name === '') {
            $ability = [];
        }
        $image = trim((string) ($ability['imagen'] ?? ''));
        if ($image !== '') {
            $imageScheme = strtolower((string) parse_url($image, PHP_URL_SCHEME));
            if (!filter_var($image, FILTER_VALIDATE_URL) || !in_array($imageScheme, ['http', 'https'], true)) {
                $image = '';
            }
        }
        $description = $slot === 'p' ? trim((string) ($ability['descripcion'] ?? '')) : '';
        $image = substr($image, 0, 500);
        $description = substr($description, 0, 4000);
        $mobility = champion_analysis_level($ability['movilidad'] ?? 0);
        $antiMobility = !empty($ability['antimovilidad']) ? 1 : 0;
        $normalizedEffects = [];
        $targetControl = 0;
        $areaControl = 0;
        $softControl = 0;

        $rawEffects = isset($ability['effects']) && is_array($ability['effects']) ? $ability['effects'] : [];
        foreach ($rawEffects as $rawEffect) {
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

            $category = $effectTypes[$type]['category'];
            $conditional = !empty($rawEffect['es_condicional']) ? 1 : 0;
            $condition = $conditional ? trim((string) ($rawEffect['condicion'] ?? '')) : '';
            $difficulty = $conditional ? max(1, min(3, (int) ($rawEffect['dificultad'] ?? 2))) : 0;

            if ($category === 'hard' && $application === 'objetivo') $targetControl = 1;
            if ($category === 'hard' && $application === 'area') $areaControl = 1;
            if ($category === 'soft') $softControl = 1;

            $normalizedEffects[] = [
                'tipo' => $type,
                'categoria' => $category,
                'aplicacion' => $application,
                'es_condicional' => $conditional,
                'condicion' => $condition,
                'dificultad' => $difficulty
            ];
        }

        $stmtAbility->bind_param('issssiiiii', $championId, $slot, $name, $image, $description, $targetControl, $areaControl, $softControl, $mobility, $antiMobility);
        $stmtAbility->execute();
        $abilityId = (int) $conn->insert_id;

        $stmtDeleteEffects->bind_param('i', $abilityId);
        $stmtDeleteEffects->execute();

        foreach ($normalizedEffects as $effect) {
            $stmtInsertEffect->bind_param(
                'isssisi',
                $abilityId,
                $effect['tipo'],
                $effect['categoria'],
                $effect['aplicacion'],
                $effect['es_condicional'],
                $effect['condicion'],
                $effect['dificultad']
            );
            $stmtInsertEffect->execute();
        }
    }
    $stmtAbility->close();
    $stmtDeleteEffects->close();
    $stmtInsertEffect->close();
}

function champion_team_analysis($conn, $championIds) {
    $championIds = array_values(array_unique(array_filter(array_map('intval', (array) $championIds), function ($id) {
        return $id > 0;
    })));

    $analysis = [
        'campeones' => count($championIds),
        'revisados' => 0,
        'engage' => 0,
        'poke' => 0,
        'frontline' => 0,
        'curacion' => 0,
        'dano_fisico' => 0,
        'dano_magico' => 0,
        'escalado' => 0,
        'control' => 0,
        'control_objetivo' => 0,
        'control_area' => 0,
        'control_suave' => 0,
        'control_directo' => 0,
        'control_condicional' => 0,
        'control_skillshot' => 0,
        'control_ponderado' => 0,
        'habilidades_control' => 0,
        'habilidades_movilidad' => 0,
        'campeones_movilidad' => 0,
        'movilidad_total' => 0,
        'antimovilidad' => 0
    ];

    if (empty($championIds)) {
        return $analysis;
    }

    $idList = implode(',', $championIds);
    $traitsResult = $conn->query("SELECT
        COALESCE(SUM(revisado), 0) AS revisados,
        COALESCE(SUM(engage), 0) AS engage,
        COALESCE(SUM(poke), 0) AS poke,
        COALESCE(SUM(frontline), 0) AS frontline,
        COALESCE(SUM(curacion), 0) AS curacion,
        COALESCE(SUM(dano_fisico), 0) AS dano_fisico,
        COALESCE(SUM(dano_magico), 0) AS dano_magico,
        COALESCE(SUM(escalado), 0) AS escalado,
        COALESCE(SUM(control), 0) AS control
        FROM champion_traits WHERE campeon_id IN ({$idList})");
    if ($traitsResult && $traitsRow = $traitsResult->fetch_assoc()) {
        foreach ($traitsRow as $key => $value) {
            $analysis[$key] = (int) $value;
        }
    }

    $abilitiesResult = $conn->query("SELECT
        COALESCE(SUM(CASE WHEN movilidad > 0 THEN 1 ELSE 0 END), 0) AS habilidades_movilidad,
        COALESCE(COUNT(DISTINCT CASE WHEN movilidad > 0 THEN campeon_id END), 0) AS campeones_movilidad,
        COALESCE(SUM(movilidad), 0) AS movilidad_total,
        COALESCE(SUM(antimovilidad), 0) AS antimovilidad
        FROM champion_abilities WHERE campeon_id IN ({$idList})");
    if ($abilitiesResult && $abilitiesRow = $abilitiesResult->fetch_assoc()) {
        foreach ($abilitiesRow as $key => $value) {
            $analysis[$key] = (int) $value;
        }
    }

    $effectsResult = $conn->query("SELECT
        COALESCE(SUM(CASE WHEN cae.categoria = 'hard' AND cae.aplicacion = 'objetivo' THEN 1 ELSE 0 END), 0) AS control_objetivo,
        COALESCE(SUM(CASE WHEN cae.categoria = 'hard' AND cae.aplicacion = 'area' THEN 1 ELSE 0 END), 0) AS control_area,
        COALESCE(SUM(CASE WHEN cae.categoria = 'soft' THEN 1 ELSE 0 END), 0) AS control_suave,
        COALESCE(SUM(CASE WHEN cae.es_condicional = 0 THEN 1 ELSE 0 END), 0) AS control_directo,
        COALESCE(SUM(CASE WHEN cae.es_condicional = 1 THEN 1 ELSE 0 END), 0) AS control_condicional,
        COALESCE(SUM(CASE WHEN cae.aplicacion = 'skillshot' THEN 1 ELSE 0 END), 0) AS control_skillshot,
        COALESCE(SUM(CASE
            WHEN cae.es_condicional = 0 THEN 1.00
            WHEN cae.dificultad = 1 THEN 0.75
            WHEN cae.dificultad = 2 THEN 0.50
            ELSE 0.25
        END), 0) AS control_ponderado,
        COALESCE(COUNT(DISTINCT cae.habilidad_id), 0) AS habilidades_control
        FROM champion_ability_effects cae
        INNER JOIN champion_abilities ca ON ca.id = cae.habilidad_id
        WHERE ca.campeon_id IN ({$idList})");
    if ($effectsResult && $effectsRow = $effectsResult->fetch_assoc()) {
        foreach ($effectsRow as $key => $value) {
            $analysis[$key] = $key === 'control_ponderado' ? (float) $value : (int) $value;
        }
    }

    return $analysis;
}

function champion_team_conditional_effects($conn, $championIds) {
    $championIds = array_values(array_unique(array_filter(array_map('intval', (array) $championIds), function ($id) {
        return $id > 0;
    })));
    if (empty($championIds)) {
        return [];
    }

    $idList = implode(',', $championIds);
    $result = $conn->query("SELECT c.nombre AS campeon, ca.slot, ca.nombre AS habilidad,
        cae.tipo, cae.condicion, cae.dificultad
        FROM champion_ability_effects cae
        INNER JOIN champion_abilities ca ON ca.id = cae.habilidad_id
        INNER JOIN campeones c ON c.id = ca.campeon_id
        WHERE ca.campeon_id IN ({$idList}) AND cae.es_condicional = 1
        ORDER BY c.nombre ASC, ca.slot ASC, cae.id ASC");

    $effects = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $effects[] = $row;
        }
    }
    return $effects;
}

function champion_control_level($analysis) {
    if (($analysis['revisados'] ?? 0) === 0) {
        return 'Sin datos';
    }

    $controlScore = (float) ($analysis['control_ponderado'] ?? 0);
    if ($controlScore <= 0) return 'Bajo';
    if ($controlScore <= 1.5) return 'Medio';
    if ($controlScore <= 3.5) return 'Alto';
    return 'Muy alto';
}

function champion_mobility_level($analysis) {
    if (($analysis['revisados'] ?? 0) === 0) {
        return 'Sin datos';
    }

    $mobility = (int) ($analysis['movilidad_total'] ?? 0);
    if ($mobility === 0) return 'Baja';
    if ($mobility <= 3) return 'Media';
    if ($mobility <= 7) return 'Alta';
    return 'Muy alta';
}

function champion_composition_highlights($analysis) {
    if (($analysis['revisados'] ?? 0) === 0) {
        return ['Sin rasgos clasificados'];
    }

    $styleLabels = [
        'engage' => 'Composicion de engage',
        'poke' => 'Composicion de poke',
        'frontline' => 'Frontline resistente',
        'curacion' => 'Alta curacion',
        'escalado' => 'Buen escalado',
        'control' => 'Mucho control'
    ];
    $styleValues = [];
    foreach ($styleLabels as $key => $label) {
        $styleValues[$key] = (int) ($analysis[$key] ?? 0);
    }

    $highlights = [];
    $maxStyle = max($styleValues);
    if ($maxStyle > 0) {
        foreach ($styleValues as $key => $value) {
            if ($value === $maxStyle) {
                $highlights[] = $styleLabels[$key];
            }
            if (count($highlights) >= 2) {
                break;
            }
        }
    }

    $physicalDamage = (int) ($analysis['dano_fisico'] ?? 0);
    $magicDamage = (int) ($analysis['dano_magico'] ?? 0);
    if ($physicalDamage > 0 || $magicDamage > 0) {
        if ($physicalDamage === $magicDamage) {
            $highlights[] = 'Dano mixto';
        } elseif ($physicalDamage > $magicDamage) {
            $highlights[] = 'Mucho dano fisico';
        } else {
            $highlights[] = 'Mucho dano magico';
        }
    }

    return !empty($highlights) ? $highlights : ['Sin rasgos destacados'];
}
