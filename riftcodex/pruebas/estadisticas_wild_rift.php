<?php
// Fixtures sinteticos: no contienen estadisticas reales ni se publican en la web.
// Ejecutar desde CLI. Todas las escrituras se realizan en una base aislada.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__);
chdir($root);
if (!is_file($root . '/servicios/estadisticas_wild_rift.php')) {
    fwrite(STDERR, "Falta wildrift_stats_service.php.\n");
    exit(1);
}
require_once $root . '/servicios/estadisticas_wild_rift.php';
require $root . '/conexion.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$qaDatabase = 'riftcodex_stats_qa_20261029_c6f2';
$qaCreated = false;
$qaFailed = false;
$qaAssertions = 0;
$qaNow = strtotime('2026-10-29T03:00:00Z');

function stats_qa_check($condition, $label) {
    global $qaAssertions;
    if (!$condition) throw new RuntimeException('FAIL ' . $label);
    $qaAssertions++;
    echo 'PASS ' . $label . "\n";
}

function stats_qa_throws($callback, $label) {
    try {
        $callback();
    } catch (Throwable $error) {
        stats_qa_check(true, $label);
        return;
    }
    throw new RuntimeException('FAIL ' . $label);
}

function stats_qa_stats($date = '2026-10-28T00:00:00Z') {
    $identities = stats_qa_identities();
    $document = ['date' => $date, 'data' => []];
    $ranks = ['all', 'diamond_plus', 'master_plus', 'challenger_plus', 'super_server'];
    $lanes = ['top', 'jungle', 'mid', 'ad', 'support'];
    foreach ($ranks as $rankIndex => $rank) {
        foreach ($lanes as $laneIndex => $lane) {
            $rows = [];
            foreach ($identities as $index => $identity) {
                $rows[] = [
                    'id' => $identity['id'],
                    'key' => (string) $identity['key'],
                    'hero_id' => (string) $identity['hero_id'],
                    'appear_rate_percent' => $index === 0 ? '0' : '1.53',
                    'appear_rate_bzc' => 2,
                    'forbid_rate_percent' => '0.00',
                    'forbid_rate_bzc' => 3,
                    'win_rate_percent' => number_format(50 + $rankIndex + $laneIndex + $index / 10, 2, '.', ''),
                    'win_rate_bzc' => 4,
                    'strength' => 1,
                    'strength_level' => 0,
                ];
            }
            $document['data'][$rank][$lane] = $rows;
        }
    }
    return $document;
}

function stats_qa_identities() {
    $values = [
        ['Ahri', 103, 10038, 'Ahri'],
        ['Nunu', 20, 10008, 'Nunu & Willump'],
        ['MonkeyKing', 62, 10009, 'Wukong'],
        ['MasterYi', 11, 10070, 'Master Yi'],
        ['Bard', 432, 10105, 'Bard'],
        ['Kaisa', 145, 10026, "Kai'Sa"],
        ['Zyra', 143, 10063, 'Zyra'],
    ];
    return array_map(function ($value) {
        return ['id' => $value[0], 'key' => $value[1], 'hero_id' => $value[2], 'name' => $value[3], 'is_wr' => true, 'lanes' => ['top'], 'roles' => ['mage']];
    }, $values);
}

function stats_qa_transport($document, &$calls, $statsStatus = 200, $error = null) {
    return function ($url, $headers) use ($document, &$calls, $statsStatus, $error) {
        $identity = strpos($url, 'Merged-Champion-Data') !== false;
        $key = $identity ? 'identities' : 'stats';
        if (!isset($calls[$key])) $calls[$key] = 0;
        $calls[$key]++;
        $calls[$key . '_headers'] = $headers;
        if (!$identity && $error !== null) throw new RuntimeException($error);
        return [
            'status' => $identity ? 200 : $statsStatus,
            'body' => $identity ? json_encode(stats_qa_identities()) : ($statsStatus === 304 ? '' : (is_string($document) ? $document : json_encode($document))),
            'headers' => ['etag' => '"qa-' . $key . '-v1"', 'last-modified' => 'Thu, 29 Oct 2026 02:00:00 GMT'],
        ];
    };
}

function stats_qa_reset_cache($conn) {
    $conn->query('DELETE FROM wildrift_stats_cache');
}

function stats_qa_champion($response, $externalId) {
    foreach ($response['champions'] as $champion) if ($champion['id'] === $externalId) return $champion;
    throw new RuntimeException('Falta el fixture ' . $externalId);
}

try {
    $fixture = stats_qa_stats();
    $validated = wr_stats_validate(json_encode($fixture));
    stats_qa_check(is_array($validated), 'Valida un documento con cinco rangos y cinco posiciones');
    $zero = $fixture;
    $zero['data']['all']['top'][0]['win_rate_percent'] = '0';
    stats_qa_check(is_array(wr_stats_validate(json_encode($zero))), 'Acepta porcentajes cero reales');
    $withSymbol = $fixture;
    $withSymbol['data']['all']['top'][0]['win_rate_percent'] = '50.00%';
    stats_qa_check(is_array(wr_stats_validate(json_encode($withSymbol))), 'Acepta el simbolo porcentual documentado');
    $missing = $fixture;
    unset($missing['data']['super_server']['ad']);
    stats_qa_throws(function () use ($missing) { wr_stats_validate(json_encode($missing)); }, 'Rechaza una combinacion de rango y posicion ausente');
    foreach (['-1', '100.01', 'abc', null] as $invalidRate) {
        $invalid = $fixture;
        $invalid['data']['all']['top'][0]['win_rate_percent'] = $invalidRate;
        stats_qa_throws(function () use ($invalid) { wr_stats_validate(json_encode($invalid)); }, 'Rechaza porcentaje invalido ' . json_encode($invalidRate));
    }
    $conflicting = $fixture;
    $conflicting['data']['all']['top'][0]['hero_id'] = '99999';
    stats_qa_throws(function () use ($conflicting) { wr_stats_validate(json_encode($conflicting)); }, 'Rechaza identidades contradictorias entre grupos');
    $missingRate = $fixture;
    unset($missingRate['data']['all']['top'][0]['win_rate_percent']);
    stats_qa_throws(function () use ($missingRate) { wr_stats_validate(json_encode($missingRate)); }, 'Un porcentaje ausente no se convierte en cero');
    $duplicate = $fixture;
    $duplicate['data']['all']['top'][] = $duplicate['data']['all']['top'][0];
    stats_qa_throws(function () use ($duplicate) { wr_stats_validate(json_encode($duplicate)); }, 'Rechaza campeones repetidos dentro de una misma posicion');
    stats_qa_throws(function () { wr_stats_validate('{broken'); }, 'Rechaza JSON invalido');
    stats_qa_check(is_array(wr_stats_validate_identities(json_encode(stats_qa_identities()))), 'Valida catalogo de identidades del proveedor');
    stats_qa_check(wr_stats_detect_identity('Ahrii', stats_qa_identities()) === null, 'No vincula nombres parecidos mediante coincidencia difusa');
    $ambiguousOptions = stats_qa_identities();
    $ambiguousOptions[6]['name'] = 'Ahri';
    stats_qa_check(wr_stats_detect_identity('Ahri', $ambiguousOptions) === null, 'Nombres de la fuente ambiguos quedan sin vincular');

    $china = ['result' => 0, 'data' => []];
    foreach (range(0, 4) as $rankNumber) foreach (range(1, 5) as $laneNumber) {
        $china['data'][$rankNumber][$laneNumber] = [[
            'hero_id' => 10038, 'dtstatdate' => '20261028',
            'win_rate_percent' => 50 + $rankNumber + $laneNumber / 10,
            'appear_rate_percent' => 0, 'forbid_rate_percent' => 2.5,
        ]];
    }
    $china['data'][0][2][] = ['hero_id' => 10166, 'dtstatdate' => '20261028', 'win_rate_percent' => 51, 'appear_rate_percent' => 1, 'forbid_rate_percent' => 0];
    $converted = wr_stats_validate(wr_stats_convert_china(json_encode($china)));
    stats_qa_check($converted['date'] === '2026-10-28T00:00:00Z' && $converted['data']['all']['top'][0]['id'] === 'Ahri' && $converted['data']['all']['top'][1]['id'] === 'Norra', 'Convierte la fuente china y conserva la posicion top');
    stats_qa_check($converted['data']['all']['top'][1]['key'] === null && $converted['data']['all']['mid'][0]['win_rate_percent'] == 50.1, 'Un exclusivo sin key Riot y los porcentajes reales quedan intactos');
    $unknownChina = $china;
    $unknownChina['data'][0][2][0]['hero_id'] = 99999;
    stats_qa_throws(function () use ($unknownChina) { wr_stats_convert_china(json_encode($unknownChina)); }, 'Rechaza un hero_id chino sin correspondencia verificada');
    $invalidChina = $china;
    $invalidChina['data'][0][2][0]['appear_rate_percent'] = 101;
    stats_qa_throws(function () use ($invalidChina) { wr_stats_convert_china(json_encode($invalidChina)); }, 'Rechaza porcentajes invalidos de la fuente china');
    $mixedDatesChina = $china;
    $mixedDatesChina['data'][0][2][0]['dtstatdate'] = '20261027';
    stats_qa_throws(function () use ($mixedDatesChina) { wr_stats_convert_china(json_encode($mixedDatesChina)); }, 'Rechaza fechas contradictorias de la fuente china');

    // CREATE sin IF NOT EXISTS evita reutilizar o borrar una base ajena.
    $conn->query('CREATE DATABASE `riftcodex_stats_qa_20261029_c6f2` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $qaCreated = true;
    $conn->select_db($qaDatabase);
    $conn->query('CREATE TABLE campeones (id INT PRIMARY KEY, nombre VARCHAR(100), rol VARCHAR(50), imagen VARCHAR(500), imagen_icono VARCHAR(500), imagen_fondo VARCHAR(500), actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB');
    $champions = [[13, 'Ahri'], [103, 'Nunu & Willump'], [164, 'Wukong'], [90, 'Maestro Yi'], [25, 'Bardo'], [65, "Kai'Sa"], [184, 'Campeon personalizado QA']];
    $insert = $conn->prepare("INSERT INTO campeones (id, nombre, rol, imagen, imagen_icono) VALUES (?, ?, 'mid', 'assets/logo.webp', 'assets/logo.webp')");
    foreach ($champions as $champion) {
        $insert->bind_param('is', $champion[0], $champion[1]);
        $insert->execute();
    }
    $insert->close();
    require_once $root . '/servicios/gestor_migraciones.php';
    $migrations = glob($root . '/base_de_datos/migraciones/012*.sql') ?: [];
    stats_qa_check(count($migrations) === 1, 'Existe una unica migracion 012 para estadisticas');
    run_sql_file($conn, $migrations[0]);
    stats_qa_check(wr_stats_schema_ready($conn), 'Esquema de cache y correspondencias listo');

    $calls = [];
    $transport = stats_qa_transport($fixture, $calls);
    $response = wr_stats_get($conn, 'top', 'all', false, $transport, $qaNow);
    stats_qa_check($response['status'] === 'fresh' && count($response['champions']) === 7, 'Primera consulta descarga y conserva todos los campeones');
    stats_qa_check(($calls['identities'] ?? 0) === 0, 'La primera solicitud no descarga dos fuentes externas a la vez');
    stats_qa_check(stats_qa_champion($response, 'Ahri')['pick_rate'] == 0 && stats_qa_champion($response, 'Ahri')['ban_rate'] == 0, 'El servicio no confunde porcentajes cero con datos ausentes');
    stats_qa_check(stats_qa_champion($response, 'Ahri')['campeon_id'] === 13 && stats_qa_champion($response, 'Nunu')['campeon_id'] === 103, 'IDs locales distintos de las keys externas: Ahri y Nunu');
    foreach (['MonkeyKing' => 164, 'MasterYi' => 90, 'Bard' => 25, 'Kaisa' => 65] as $externalId => $localId) {
        stats_qa_check(stats_qa_champion($response, $externalId)['campeon_id'] === $localId, 'Alias correcto ' . $externalId);
    }
    stats_qa_check(stats_qa_champion($response, 'Zyra')['campeon_id'] === null, 'Conserva campeon de la fuente sin inventar ficha local');
    $firstStatsCalls = $calls['stats'];
    wr_stats_get($conn, 'mid', 'all', false, $transport, $qaNow + 30);
    stats_qa_check($calls['stats'] === $firstStatsCalls, 'No vuelve a descargar dentro del TTL de una hora');
    stats_qa_check(($calls['identities'] ?? 0) === 1, 'El catalogo auxiliar se consulta en una visita posterior');
    foreach (['all', 'diamond_plus', 'master_plus', 'challenger_plus', 'super_server'] as $rankIndex => $rank) {
        foreach (['top', 'jungla', 'mid', 'adc', 'support'] as $roleIndex => $role) {
            $result = wr_stats_get($conn, $role, $rank, false, $transport, $qaNow + 40);
            $actual = stats_qa_champion($result, 'Ahri')['win_rate'];
            stats_qa_check(abs($actual - (50 + $rankIndex + $roleIndex)) < 0.00001, 'Filtro exacto ' . $rank . '/' . $role);
        }
    }
    stats_qa_check($calls['stats'] === $firstStatsCalls, 'Los 25 filtros reutilizan el mismo snapshot');

    $allRoles = wr_stats_get($conn, 'todos', 'diamond_plus', false, $transport, $qaNow + 40);
    stats_qa_check($allRoles['status'] === 'fresh' && count($allRoles['champions']) === 35, 'Todos devuelve las 35 filas originales de las cinco posiciones');
    $allRoleCounts = [];
    foreach ($allRoles['champions'] as $row) {
        $rowRole = $row['role'] ?? '';
        $allRoleCounts[$rowRole] = ($allRoleCounts[$rowRole] ?? 0) + 1;
    }
    $expectedRoles = ['top', 'jungla', 'mid', 'adc', 'support'];
    stats_qa_check(count($allRoleCounts) === 5 && !array_diff(array_keys($allRoleCounts), $expectedRoles), 'Cada fila de todos identifica una de las cinco posiciones internas');
    foreach ($expectedRoles as $roleIndex => $role) {
        $laneAhri = array_values(array_filter($allRoles['champions'], function ($row) use ($role) { return ($row['role'] ?? '') === $role && $row['id'] === 'Ahri'; }));
        stats_qa_check(($allRoleCounts[$role] ?? 0) === 7 && count($laneAhri) === 1 && abs($laneAhri[0]['win_rate'] - (51 + $roleIndex)) < 0.00001, 'Todos conserva valores y filas sin mezclar ni promediar ' . $role);
    }
    stats_qa_check($calls['stats'] === $firstStatsCalls, 'Todos reutiliza el mismo snapshot sin nuevas descargas');

    $notModifiedCalls = [];
    $notModifiedTransport = stats_qa_transport($fixture, $notModifiedCalls, 304);
    $notModified = wr_stats_get($conn, 'top', 'all', false, $notModifiedTransport, $qaNow + 3601);
    stats_qa_check($notModified['status'] === 'fresh' && count($notModified['champions']) === 7, '304 reutiliza el ultimo JSON valido');
    stats_qa_check(!empty($notModifiedCalls['stats_headers']), 'Envia validadores HTTP al renovar el cache');

    $failureCalls = [];
    $failureTransport = stats_qa_transport($fixture, $failureCalls, 200, 'Fallo SSL sintetico QA');
    $stale = wr_stats_get($conn, 'top', 'all', false, $failureTransport, $qaNow + 7202);
    stats_qa_check($stale['status'] === 'stale' && count($stale['champions']) === 7 && !empty($stale['warning']), 'Error SSL conserva datos validos e informa que estan desactualizados');
    wr_stats_get($conn, 'top', 'all', false, $failureTransport, $qaNow + 7210);
    stats_qa_check($failureCalls['stats'] === 1, 'No reintenta durante el backoff de 15 minutos');
    wr_stats_get($conn, 'top', 'all', false, $failureTransport, $qaNow + 8103);
    stats_qa_check($failureCalls['stats'] === 2, 'Reintenta cuando finalizan los 15 minutos');
    $recoveredCalls = [];
    $recovered = wr_stats_get($conn, 'top', 'all', false, stats_qa_transport($fixture, $recoveredCalls), $qaNow + 9004);
    stats_qa_check($recovered['status'] === 'fresh', 'Una respuesta valida limpia el fallo anterior');

    $olderCalls = [];
    $snapshotBeforeInvalid = $conn->query("SELECT payload FROM wildrift_stats_cache WHERE cache_key = 'stats'")->fetch_assoc()['payload'];
    $older = wr_stats_get($conn, 'top', 'all', false, stats_qa_transport(stats_qa_stats('2026-10-27T00:00:00Z'), $olderCalls), $qaNow + 12605);
    stats_qa_check($older['status'] === 'stale' && strtotime($older['source_date']) === strtotime($fixture['date']), 'No reemplaza el snapshot con datos anteriores');
    $invalidJsonCalls = [];
    $invalidJson = wr_stats_get($conn, 'top', 'all', false, stats_qa_transport('{broken', $invalidJsonCalls), $qaNow + 13506);
    stats_qa_check($invalidJson['status'] === 'stale' && count($invalidJson['champions']) === 7, 'JSON invalido no reemplaza el snapshot previo');
    $snapshotAfterInvalid = $conn->query("SELECT payload FROM wildrift_stats_cache WHERE cache_key = 'stats'")->fetch_assoc()['payload'];
    stats_qa_check($snapshotBeforeInvalid === $snapshotAfterInvalid, 'El payload persistido permanece intacto tras respuestas invalidas');

    wr_stats_mapping_save($conn, 184, 'Zyra');
    $customMapping = wr_stats_mapping_get($conn, 184);
    stats_qa_check($customMapping['external_id'] === 'Zyra' && $customMapping['mapping_source'] === 'manual', 'Permite vincular manualmente un campeon local');
    wr_stats_write_mapping($conn, 184, null, 'auto', true);
    $protectedMapping = wr_stats_mapping_get($conn, 184);
    stats_qa_check($protectedMapping['external_id'] === 'Zyra' && $protectedMapping['mapping_source'] === 'manual', 'Una escritura automatica preparada antes no sobrescribe el override manual');
    $manualCalls = [];
    $manualResponse = wr_stats_get($conn, 'top', 'all', false, stats_qa_transport($fixture, $manualCalls), $qaNow + 14407);
    stats_qa_check(stats_qa_champion($manualResponse, 'Zyra')['campeon_id'] === 184, 'Una actualizacion conserva la vinculacion manual');
    wr_stats_mapping_save($conn, 13, '');
    wr_stats_write_mapping($conn, 13, stats_qa_identities()[0], 'auto', true);
    stats_qa_check(wr_stats_mapping_get($conn, 13)['external_id'] === null, 'Protege tambien un desvinculado manual frente a escritura automatica');
    $unlinkedCalls = [];
    $unlinked = wr_stats_get($conn, 'top', 'all', false, stats_qa_transport($fixture, $unlinkedCalls), $qaNow + 14408);
    stats_qa_check(stats_qa_champion($unlinked, 'Ahri')['campeon_id'] === null, 'Sin vincular manualmente no se sobrescribe por coincidencia automatica');
    wr_stats_mapping_save($conn, 13, '__auto__');
    stats_qa_check(wr_stats_mapping_get($conn, 13)['external_id'] === 'Ahri', 'Puede restaurar la vinculacion automatica');

    $other = new mysqli($host, $user, $password, $qaDatabase, $port);
    $lockName = wr_stats_lock_name($other, 'stats');
    $lockStmt = $other->prepare('SELECT GET_LOCK(?, 0)');
    $lockStmt->bind_param('s', $lockName);
    $lockStmt->execute();
    $lockStmt->get_result()->free();
    $lockStmt->close();
    try {
        $lockCalls = [];
        $locked = wr_stats_get($conn, 'top', 'all', false, stats_qa_transport($fixture, $lockCalls), $qaNow + 18009);
        stats_qa_check($locked['status'] === 'stale' && empty($lockCalls['stats']), 'Una segunda conexion no duplica la descarga mientras hay bloqueo');
    } finally {
        $release = $other->prepare('SELECT RELEASE_LOCK(?)');
        $release->bind_param('s', $lockName);
        $release->execute();
        $release->close();
        $other->close();
    }

    stats_qa_reset_cache($conn);
    $emptyCalls = [];
    $empty = wr_stats_get($conn, 'top', 'all', false, stats_qa_transport($fixture, $emptyCalls, 503), $qaNow);
    stats_qa_check($empty['status'] === 'unavailable' && count($empty['champions']) === 0, 'Fallo sin cache no fabrica estadisticas');
    stats_qa_reset_cache($conn);
    $missingSourceCalls = [];
    $missingSource = wr_stats_get($conn, 'top', 'all', false, stats_qa_transport($fixture, $missingSourceCalls, 404), $qaNow);
    stats_qa_check($missingSource['status'] === 'unavailable' && strpos($missingSource['warning'], 'HTTP 404') !== false, 'Informa cuando la fuente retira el archivo y no hay cache');
    stats_qa_reset_cache($conn);
    $sourceRecoveryCalls = [];
    wr_stats_get($conn, 'top', 'all', false, stats_qa_transport($fixture, $sourceRecoveryCalls), $qaNow);
    $sourceUnavailable = wr_stats_get($conn, 'top', 'all', false, stats_qa_transport($fixture, $sourceRecoveryCalls, 404), $qaNow + 3601);
    stats_qa_check($sourceUnavailable['status'] === 'stale' && count($sourceUnavailable['champions']) === 7 && strpos($sourceUnavailable['warning'], 'HTTP 404') !== false, 'HTTP 404 conserva el ultimo snapshot valido y explica el fallo');
    stats_qa_reset_cache($conn);
    $empty304Calls = [];
    $empty304 = wr_stats_get($conn, 'top', 'all', false, stats_qa_transport($fixture, $empty304Calls, 304), $qaNow);
    stats_qa_check($empty304['status'] === 'unavailable', 'Una respuesta 304 sin snapshot no se acepta como datos');

    stats_qa_reset_cache($conn);
    $noLane = $fixture;
    $noLane['data']['all']['top'] = [];
    $noLaneCalls = [];
    $noLaneResult = wr_stats_get($conn, 'top', 'all', false, stats_qa_transport($noLane, $noLaneCalls), $qaNow);
    stats_qa_check($noLaneResult['status'] === 'fresh' && count($noLaneResult['champions']) === 0, 'Posicion sin registros no toma datos de otra posicion');
    $otherLaneResult = wr_stats_get($conn, 'mid', 'all', false, stats_qa_transport($noLane, $noLaneCalls), $qaNow + 1);
    stats_qa_check(count($otherLaneResult['champions']) === 7, 'Las demas posiciones conservan sus propios registros');

    stats_qa_reset_cache($conn);
    $oldSourceCalls = [];
    $oldSource = wr_stats_get($conn, 'top', 'all', false, stats_qa_transport(stats_qa_stats('2026-10-24T00:00:00Z'), $oldSourceCalls), $qaNow);
    stats_qa_check($oldSource['status'] === 'stale' && !empty($oldSource['warning']), 'Advierte cuando la referencia supera las 72 horas');
    stats_qa_throws(function () use ($conn, $fixture, $qaNow) { $calls = []; wr_stats_get($conn, 'inventado', 'all', false, stats_qa_transport($fixture, $calls), $qaNow); }, 'Rechaza filtros de posicion desconocidos');
    stats_qa_throws(function () use ($conn, $fixture, $qaNow) { $calls = []; wr_stats_get($conn, 'top', 'inventado', false, stats_qa_transport($fixture, $calls), $qaNow); }, 'Rechaza rangos desconocidos');

    stats_qa_reset_cache($conn);
    $metadataFailureTransport = function ($url, $headers) use ($fixture) {
        if (strpos($url, 'Merged-Champion-Data') !== false) throw new RuntimeException('Catalogo auxiliar no disponible QA');
        return ['status' => 200, 'body' => json_encode($fixture), 'headers' => ['etag' => '"qa-metadata-failure"']];
    };
    $metadataFailure = wr_stats_get($conn, 'top', 'all', false, $metadataFailureTransport, $qaNow);
    stats_qa_check($metadataFailure['status'] === 'fresh' && count($metadataFailure['champions']) === 7, 'Primera descarga de estadisticas funciona aunque falle el catalogo auxiliar');

    stats_qa_reset_cache($conn);
    $corruptIdentityCalls = [];
    $corruptIdentityTransport = stats_qa_transport($fixture, $corruptIdentityCalls);
    wr_stats_get($conn, 'top', 'all', false, $corruptIdentityTransport, $qaNow);
    $conn->query("UPDATE wildrift_stats_cache SET payload = '{broken' WHERE cache_key = 'identities'");
    $corruptIdentity = null;
    try { $corruptIdentity = wr_stats_get($conn, 'top', 'all', false, $metadataFailureTransport, $qaNow + 10); } catch (Throwable $error) {}
    stats_qa_check(is_array($corruptIdentity) && $corruptIdentity['status'] === 'fresh' && count($corruptIdentity['champions']) === 7, 'Un catalogo auxiliar corrupto no inutiliza estadisticas validas');

    stats_qa_reset_cache($conn);
    $corruptStatsCalls = [];
    $corruptStatsTransport = stats_qa_transport($fixture, $corruptStatsCalls);
    wr_stats_get($conn, 'top', 'all', false, $corruptStatsTransport, $qaNow);
    $conn->query("UPDATE wildrift_stats_cache SET payload = '{broken' WHERE cache_key = 'stats'");
    $corruptStats = wr_stats_get($conn, 'top', 'all', false, $corruptStatsTransport, $qaNow + 10);
    stats_qa_check($corruptStats['status'] === 'fresh' && count($corruptStats['champions']) === 7, 'Repara un snapshot corrupto aunque no haya vencido el TTL');
    $sentConditional = false;
    foreach (array_keys($corruptStatsCalls['stats_headers'] ?? []) as $header) if (strtolower($header) === 'if-none-match' || strtolower($header) === 'if-modified-since') $sentConditional = true;
    stats_qa_check(!$sentConditional, 'La reparacion no envia validadores de un snapshot corrupto');

    $conn->query('DELETE FROM champion_external_ids WHERE campeon_id = 13');
    $conn->query("INSERT INTO campeones (id, nombre, rol, imagen) VALUES (185, 'Ahri', 'mid', 'assets/logo.webp')");
    wr_stats_auto_map($conn);
    stats_qa_check(wr_stats_mapping_get($conn, 13) === null && wr_stats_mapping_get($conn, 185) === null, 'Dos campeones locales con el mismo nombre no reciben una vinculacion arbitraria');
    $conn->query('DELETE FROM campeones WHERE id = 185');
    wr_stats_auto_map($conn);
    stats_qa_check(wr_stats_mapping_get($conn, 13)['external_id'] === 'Ahri', 'Vincula al resolver una ambiguedad local');

    $sparse = $fixture;
    $remove = function ($rank, $lane, $id) use (&$sparse) {
        $sparse['data'][$rank][$lane] = array_values(array_filter($sparse['data'][$rank][$lane], function ($row) use ($id) { return $row['id'] !== $id; }));
    };
    foreach (['diamond_plus', 'master_plus', 'challenger_plus'] as $rank) $remove($rank, 'top', 'Ahri');
    $remove('all', 'ad', 'Nunu');
    $remove('master_plus', 'mid', 'Bard');
    $remove('super_server', 'top', 'Kaisa');
    foreach (['all', 'diamond_plus', 'master_plus', 'challenger_plus'] as $rank) $remove($rank, 'support', 'Zyra');
    stats_qa_check(is_array(wr_stats_validate(json_encode($sparse))), 'Acepta listas parciales de campeones por posicion y rango');
    stats_qa_reset_cache($conn);
    $sparseCalls = [];
    $sparseTransport = stats_qa_transport($sparse, $sparseCalls);
    $exactTop = wr_stats_get($conn, 'top', 'diamond_plus', false, $sparseTransport, $qaNow, 'none');
    stats_qa_check(!array_filter($exactTop['champions'], function ($row) { return $row['id'] === 'Ahri'; }), 'Endpoint exacto no toma cifras de otro rango');
    $borrowedTop = wr_stats_get($conn, 'top', 'diamond_plus', false, $sparseTransport, $qaNow, 'nearest');
    $ahriTop = stats_qa_champion($borrowedTop, 'Ahri');
    stats_qa_check($ahriTop['data_rank'] === 'all' && $ahriTop['is_fallback'] && $ahriTop['role'] === 'top' && $ahriTop['win_rate'] == 50, 'Toma Top All cuando falta Top Diamond+');
    $adcAll = wr_stats_get($conn, 'adc', 'all', false, $sparseTransport, $qaNow, 'nearest');
    $nunuAdc = stats_qa_champion($adcAll, 'Nunu');
    stats_qa_check($nunuAdc['data_rank'] === 'diamond_plus' && $nunuAdc['is_fallback'] && $nunuAdc['role'] === 'adc' && $nunuAdc['win_rate'] == 54.1, 'Toma ADC Diamond+ cuando falta ADC All');
    $midAll = wr_stats_get($conn, 'mid', 'all', false, $sparseTransport, $qaNow, 'nearest');
    $ahriMid = stats_qa_champion($midAll, 'Ahri');
    stats_qa_check($ahriMid['data_rank'] === 'all' && !$ahriMid['is_fallback'] && $ahriMid['win_rate'] == 52, 'Prioriza un dato exacto de la misma posicion');
    $midMaster = wr_stats_get($conn, 'mid', 'master_plus', false, $sparseTransport, $qaNow, 'nearest');
    stats_qa_check(stats_qa_champion($midMaster, 'Bard')['data_rank'] === 'diamond_plus', 'En empate usa el rango inferior');
    $topSuper = wr_stats_get($conn, 'top', 'super_server', false, $sparseTransport, $qaNow, 'nearest');
    stats_qa_check(!array_filter($topSuper['champions'], function ($row) { return $row['id'] === 'Kaisa'; }), 'Super Server no toma datos de rangos ordinarios');
    $supportAll = wr_stats_get($conn, 'support', 'all', false, $sparseTransport, $qaNow, 'nearest');
    stats_qa_check(!array_filter($supportAll['champions'], function ($row) { return $row['id'] === 'Zyra'; }), 'Rangos ordinarios no toman datos de Super Server');
    $bulkFallback = wr_stats_get($conn, 'todos', 'diamond_plus', false, $sparseTransport, $qaNow, 'nearest');
    $ahriRows = array_values(array_filter($bulkFallback['champions'], function ($row) { return $row['id'] === 'Ahri'; }));
    stats_qa_check(count($ahriRows) === 5 && count(array_filter($ahriRows, function ($row) { return $row['role'] === 'top' && $row['is_fallback'] && $row['data_rank'] === 'all'; })) === 1 && count(array_filter($ahriRows, function ($row) { return $row['role'] === 'mid' && !$row['is_fallback']; })) === 1, 'Todos conserva filas exactas y prestadas por posicion');
    stats_qa_check($sparseCalls['stats'] === 1, 'Fallback reutiliza el mismo snapshot sin descargas adicionales');
    $staleFallback = wr_stats_get($conn, 'top', 'diamond_plus', false, stats_qa_transport($sparse, $sparseCalls, 200, 'Fallo de red QA'), $qaNow + 3601, 'nearest');
    stats_qa_check($staleFallback['status'] === 'stale' && stats_qa_champion($staleFallback, 'Ahri')['data_rank'] === 'all', 'Fallback conserva advertencia de cache desactualizado');

    echo 'OK: ' . $qaAssertions . " comprobaciones.\n";
} catch (Throwable $error) {
    $qaFailed = true;
    fwrite(STDERR, $error->getMessage() . "\n");
} finally {
    if ($qaCreated) {
        // Nombre literal de la unica base creada por este proceso.
        $conn->query('DROP DATABASE `riftcodex_stats_qa_20261029_c6f2`');
        echo "Base aislada de pruebas eliminada.\n";
    }
}
exit($qaFailed ? 1 : 0);
