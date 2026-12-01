<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit(); }
require dirname(__DIR__) . '/servicios/sugerencias_veto_enfrentamiento.php';

function check_ban($condition, $label) {
    if (!$condition) throw new RuntimeException($label);
    echo 'PASS ' . $label . PHP_EOL;
}

$tiers = [
    ['id' => 1, 'nombre' => 'Akali', 'imagen' => '', 'tier' => 'S+'],
    ['id' => 2, 'nombre' => 'Corki', 'imagen' => '', 'tier' => 'S+'],
    ['id' => 3, 'nombre' => 'Bardo', 'imagen' => '', 'tier' => 'S+'],
    ['id' => 4, 'nombre' => 'Nunu', 'imagen' => '', 'tier' => 'S'],
];
$stats = [
    ['campeon_id' => 1, 'nombre' => 'Akali', 'imagen' => '', 'win_rate' => 52.0],
    ['campeon_id' => 2, 'nombre' => 'Corki', 'imagen' => '', 'win_rate' => 60.0],
    ['campeon_id' => 3, 'nombre' => 'Bardo', 'imagen' => '', 'win_rate' => 54.0],
    ['campeon_id' => 5, 'nombre' => 'Ahri', 'imagen' => '', 'win_rate' => 58.0],
    ['campeon_id' => null, 'nombre' => 'Sin ficha', 'imagen' => '', 'win_rate' => 99.0],
];
$result = matchup_ban_select($tiers, $stats);
check_ban(array_column($result['meta'], 'id') === [2, 3, 1, 5], 'tier prioritario, desempate por Win Rate y union sin duplicados');
check_ban($result['top_tier_count'] === 3 && $result['top_win_count'] === 3, 'tres candidatos por cada fuente antes de unir');

$noStats = matchup_ban_select($tiers, []);
check_ban(array_column($noStats['meta'], 'id') === [1, 3, 2], 'sin estadisticas se conservan tiers y desempate alfabetico');
check_ban($noStats['top_win_count'] === 0, 'sin datos validos no se inventa Win Rate');

$lowerTier = matchup_ban_select([
    ['id' => 1, 'nombre' => 'Akali', 'imagen' => '', 'tier' => 'S+'],
    ['id' => 4, 'nombre' => 'Nunu', 'imagen' => '', 'tier' => 'S'],
    ['id' => 6, 'nombre' => 'Wukong', 'imagen' => '', 'tier' => 'A'],
    ['id' => 7, 'nombre' => 'Zyra', 'imagen' => '', 'tier' => 'C'],
], []);
check_ban(array_column($lowerTier['meta'], 'id') === [1, 4, 6], 'se completan tres tiers desde niveles inferiores');
