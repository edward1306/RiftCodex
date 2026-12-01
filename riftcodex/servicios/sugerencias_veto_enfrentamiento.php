<?php
// Seleccion editorial y estadistica para la linea elegida. Las cifras vienen del cache validado.
function matchup_ban_select($tierRows, $statsRows) {
    $tierOrder = ['S+' => 0, 'S' => 1, 'A' => 2, 'B' => 3, 'C' => 4];
    $winById = [];
    $wins = [];
    foreach ($statsRows as $row) {
        $id = $row['campeon_id'] ?? null;
        $winRate = $row['win_rate'] ?? null;
        if (!is_int($id) || $id <= 0 || !is_numeric($winRate)) continue;
        $winRate = (float) $winRate;
        if ($winRate < 0 || $winRate > 100) continue;
        $winById[$id] = $winRate;
        $wins[] = ['id' => $id, 'nombre' => $row['nombre'], 'imagen' => $row['imagen'] ?? '', 'win_rate' => $winRate];
    }
    $byWin = function ($a, $b) {
        $compare = $b['win_rate'] <=> $a['win_rate'];
        return $compare ?: (strcasecmp($a['nombre'], $b['nombre']) ?: ($a['id'] <=> $b['id']));
    };
    usort($wins, $byWin);
    $wins = array_slice($wins, 0, 3);

    $tiers = [];
    foreach ($tierRows as $row) {
        if (!isset($tierOrder[$row['tier']])) continue;
        $id = (int) $row['id'];
        $tiers[] = ['id' => $id, 'nombre' => $row['nombre'], 'imagen' => $row['imagen'] ?? '', 'tier' => $row['tier'], 'win_rate' => $winById[$id] ?? null];
    }
    usort($tiers, function ($a, $b) use ($tierOrder) {
        $compare = $tierOrder[$a['tier']] <=> $tierOrder[$b['tier']];
        if ($compare) return $compare;
        if ($a['win_rate'] === null || $b['win_rate'] === null) {
            if ($a['win_rate'] === null && $b['win_rate'] !== null) return 1;
            if ($a['win_rate'] !== null && $b['win_rate'] === null) return -1;
        } else {
            $compare = $b['win_rate'] <=> $a['win_rate'];
            if ($compare) return $compare;
        }
        return strcasecmp($a['nombre'], $b['nombre']) ?: ($a['id'] <=> $b['id']);
    });
    $tiers = array_slice($tiers, 0, 3);

    $combined = [];
    $seen = [];
    foreach (array_merge($tiers, $wins) as $row) {
        if (isset($seen[$row['id']])) continue;
        $seen[$row['id']] = true;
        $combined[] = ['id' => $row['id'], 'nombre' => $row['nombre'], 'imagen' => $row['imagen']];
    }
    return ['meta' => $combined, 'top_tier_count' => count($tiers), 'top_win_count' => count($wins)];
}
