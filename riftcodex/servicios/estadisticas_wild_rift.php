<?php
// PHP 7.3+: snapshots completos y validados; nunca se generan estadisticas de relleno.
const WR_STATS_URL = 'https://mlol.qt.qq.com/go/lgame_battle_info/hero_rank_list_v2';
const WR_STATS_IDENTITIES_URL = 'https://ry2x.github.io/WildRift-Merged-Champion-Data/data_en_US.json';
const WR_STATS_TTL = 3600;
const WR_STATS_RETRY = 900;
const WR_STATS_MAX_AGE = 259200;

function wr_stats_roles() {
    return ['top' => 'top', 'jungla' => 'jungle', 'mid' => 'mid', 'adc' => 'ad', 'support' => 'support'];
}

function wr_stats_ranks() {
    return ['all', 'diamond_plus', 'master_plus', 'challenger_plus', 'super_server'];
}

function wr_stats_rows_for_lane($document, $lane, $rank, $fallback) {
    $rows = [];
    $seen = [];
    foreach ($document['data'][$rank][$lane] as $row) {
        $rows[] = ['row' => $row, 'data_rank' => $rank];
        $seen[$row['id']] = true;
    }
    if ($fallback !== 'nearest' || $rank === 'super_server') return $rows;

    // Super Server is a separate population, so it never lends or borrows rows.
    $ordinaryRanks = array_slice(wr_stats_ranks(), 0, 4);
    $requestedIndex = array_search($rank, $ordinaryRanks, true);
    $candidates = array_values(array_filter($ordinaryRanks, function ($candidate) use ($rank) { return $candidate !== $rank; }));
    usort($candidates, function ($left, $right) use ($ordinaryRanks, $requestedIndex) {
        $leftIndex = array_search($left, $ordinaryRanks, true);
        $rightIndex = array_search($right, $ordinaryRanks, true);
        $distance = abs($leftIndex - $requestedIndex) <=> abs($rightIndex - $requestedIndex);
        return $distance ?: ($leftIndex <=> $rightIndex);
    });
    foreach ($candidates as $candidate) {
        foreach ($document['data'][$candidate][$lane] as $row) {
            if (isset($seen[$row['id']])) continue;
            $rows[] = ['row' => $row, 'data_rank' => $candidate];
            $seen[$row['id']] = true;
        }
    }
    return $rows;
}

function wr_stats_query($conn, $sql) {
    $result = $conn->query($sql);
    if ($result === false) throw new RuntimeException('No se pudo consultar el almacenamiento de estadisticas.');
    return $result;
}

function wr_stats_schema_ready($conn) {
    $result = wr_stats_query($conn, "SELECT COUNT(*) AS total FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('wildrift_stats_cache', 'champion_external_ids')");
    return (int) $result->fetch_assoc()['total'] === 2;
}

function wr_stats_decode($raw) {
    if (!is_string($raw) || strlen($raw) > 2097152) throw new RuntimeException('La respuesta de la fuente supera el tamaño permitido.');
    $decoded = json_decode($raw, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) throw new RuntimeException('La fuente no devolvio un JSON valido.');
    return $decoded;
}

function wr_stats_date($value) {
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?Z$/D', $value)) throw new RuntimeException('La fecha de referencia de la fuente no es valida.');
    $date = new DateTimeImmutable($value, new DateTimeZone('UTC'));
    $errors = DateTimeImmutable::getLastErrors();
    if ($errors && ($errors['warning_count'] || $errors['error_count'])) throw new RuntimeException('La fecha de referencia no existe.');
    return $date->getTimestamp();
}

function wr_stats_percent($value) {
    if ((!is_string($value) && !is_int($value) && !is_float($value)) || !preg_match('/^\d+(?:\.\d+)?%?$/D', (string) $value)) throw new RuntimeException('La fuente contiene un porcentaje no valido.');
    $number = (float) rtrim((string) $value, '%');
    if (!is_finite($number) || $number < 0 || $number > 100) throw new RuntimeException('La fuente contiene porcentajes fuera de 0 a 100.');
    return $number;
}

function wr_stats_validate_identity($row, $allowZeroHero = false) {
    if (!is_array($row) || !isset($row['id'], $row['hero_id']) || !array_key_exists('key', $row) || !is_string($row['id']) || !preg_match('/^[A-Za-z][A-Za-z0-9]{0,63}$/D', $row['id'])) throw new RuntimeException('La fuente contiene identificadores incompletos.');
    foreach (['key', 'hero_id'] as $field) {
        $value = $row[$field];
        // Algunos campeones exclusivos de Wild Rift no tienen key de League of Legends.
        if ($field === 'key' && $value === null) continue;
        if ((!is_string($value) && !is_int($value)) || !preg_match('/^\d{1,20}$/D', (string) $value) || ((string) $value === '0' && ($field !== 'hero_id' || !$allowZeroHero))) throw new RuntimeException('La fuente contiene un identificador numerico no valido.');
    }
}

function wr_stats_validate($raw) {
    $document = wr_stats_decode($raw);
    wr_stats_date($document['date'] ?? null);
    if (!isset($document['data']) || !is_array($document['data'])) throw new RuntimeException('Faltan las estadisticas de la fuente.');
    $identities = [];
    $keys = [];
    $heroes = [];
    $total = 0;
    foreach (wr_stats_ranks() as $rank) {
        foreach (wr_stats_roles() as $lane) {
            if (!isset($document['data'][$rank][$lane]) || !is_array($document['data'][$rank][$lane])) throw new RuntimeException('La respuesta esta incompleta: falta un rango o posicion.');
            $laneRows = $document['data'][$rank][$lane];
            if ($laneRows && array_keys($laneRows) !== range(0, count($laneRows) - 1)) throw new RuntimeException('La posicion de la fuente no contiene una lista valida.');
            $seen = [];
            foreach ($document['data'][$rank][$lane] as $row) {
                wr_stats_validate_identity($row);
                foreach (['win_rate_percent', 'appear_rate_percent', 'forbid_rate_percent'] as $field) wr_stats_percent($row[$field] ?? null);
                $tuple = (string) $row['key'] . ':' . (string) $row['hero_id'];
                if (isset($seen[$row['id']]) || (isset($identities[$row['id']]) && $identities[$row['id']] !== $tuple) || ($row['key'] !== null && isset($keys[(string) $row['key']]) && $keys[(string) $row['key']] !== $row['id']) || (isset($heroes[(string) $row['hero_id']]) && $heroes[(string) $row['hero_id']] !== $row['id'])) throw new RuntimeException('La fuente contiene identidades duplicadas o contradictorias.');
                $seen[$row['id']] = true;
                $identities[$row['id']] = $tuple;
                if ($row['key'] !== null) $keys[(string) $row['key']] = $row['id'];
                $heroes[(string) $row['hero_id']] = $row['id'];
                $total++;
            }
        }
    }
    if (!$total) throw new RuntimeException('La fuente no contiene estadisticas.');
    return $document;
}

function wr_stats_validate_identities($raw) {
    $rows = wr_stats_decode($raw);
    if (!$rows || array_keys($rows) !== range(0, count($rows) - 1)) throw new RuntimeException('El catalogo de identidades no es una lista valida.');
    $seen = [];
    foreach ($rows as $row) {
        wr_stats_validate_identity($row, true);
        if (!isset($row['name']) || !is_string($row['name']) || trim($row['name']) === '' || isset($seen[$row['id']])) throw new RuntimeException('El catalogo contiene nombres o identidades no validos.');
        $seen[$row['id']] = true;
    }
    return $rows;
}

function wr_stats_bundled_identities() {
    $path = dirname(__DIR__) . '/config/mapa-identidades-wild-rift.json';
    if (!is_readable($path)) throw new RuntimeException('Falta el catalogo local de identidades de Wild Rift.');
    $rows = wr_stats_decode(file_get_contents($path));
    if (!$rows || array_keys($rows) !== range(0, count($rows) - 1)) throw new RuntimeException('El catalogo local no es valido.');
    $byHero = [];
    foreach ($rows as $row) {
        wr_stats_validate_identity($row);
        if (!isset($row['name']) || !is_string($row['name']) || trim($row['name']) === '' || isset($byHero[(string) $row['hero_id']])) throw new RuntimeException('El catalogo local contiene identidades duplicadas.');
        $byHero[(string) $row['hero_id']] = $row;
    }
    return $byHero;
}

function wr_stats_convert_china($raw) {
    $source = wr_stats_decode($raw);
    if (($source['result'] ?? null) !== 0 || !isset($source['data']) || !is_array($source['data'])) throw new RuntimeException('La fuente de China devolvio una estructura no valida.');
    $identities = wr_stats_bundled_identities();
    $rankNames = wr_stats_ranks();
    $laneNames = [1 => 'mid', 2 => 'top', 3 => 'ad', 4 => 'support', 5 => 'jungle'];
    $document = ['date' => null, 'data' => []];
    $dates = [];
    foreach ($rankNames as $rankNumber => $rankName) {
        $sourceRank = $source['data'][(string) $rankNumber] ?? null;
        if (!is_array($sourceRank)) throw new RuntimeException('Falta un rango en la fuente de China.');
        foreach ($laneNames as $laneNumber => $laneName) {
            $sourceRows = $sourceRank[(string) $laneNumber] ?? null;
            if (!is_array($sourceRows)) throw new RuntimeException('Falta una posicion en la fuente de China.');
            $rows = [];
            foreach ($sourceRows as $sourceRow) {
                if (!is_array($sourceRow) || !isset($sourceRow['hero_id'], $sourceRow['dtstatdate'])) throw new RuntimeException('La fuente de China contiene una fila incompleta.');
                $heroId = (string) $sourceRow['hero_id'];
                if (!isset($identities[$heroId])) throw new RuntimeException('El campeon ' . $heroId . ' no figura en el catalogo de identidades.');
                $date = (string) $sourceRow['dtstatdate'];
                if (!preg_match('/^\d{8}$/D', $date) || !checkdate((int) substr($date, 4, 2), (int) substr($date, 6, 2), (int) substr($date, 0, 4))) throw new RuntimeException('La fuente de China contiene una fecha no valida.');
                $dates[$date] = true;
                $identity = $identities[$heroId];
                $rows[] = [
                    'id' => $identity['id'], 'key' => $identity['key'], 'hero_id' => $heroId,
                    'win_rate_percent' => wr_stats_percent($sourceRow['win_rate_percent'] ?? null),
                    'appear_rate_percent' => wr_stats_percent($sourceRow['appear_rate_percent'] ?? null),
                    'forbid_rate_percent' => wr_stats_percent($sourceRow['forbid_rate_percent'] ?? null),
                ];
            }
            $document['data'][$rankName][$laneName] = $rows;
        }
    }
    if (count($dates) !== 1) throw new RuntimeException('La fuente de China contiene fechas de referencia contradictorias.');
    $date = array_keys($dates)[0];
    $document['date'] = substr($date, 0, 4) . '-' . substr($date, 4, 2) . '-' . substr($date, 6, 2) . 'T00:00:00Z';
    $json = json_encode($document, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) throw new RuntimeException('No se pudo guardar el JSON de estadisticas.');
    wr_stats_validate($json);
    return $json;
}

function wr_stats_china_transport($url, $headers) {
    // Los validadores guardados pueden proceder de la antigua fuente intermedia.
    $response = wr_stats_http($url, []);
    if ((int) $response['status'] === 200) {
        $response['body'] = wr_stats_convert_china($response['body']);
        $response['headers'] = [];
    }
    return $response;
}

function wr_stats_http($url, $headers = []) {
    if (!in_array($url, [WR_STATS_URL, WR_STATS_IDENTITIES_URL], true)) throw new RuntimeException('Fuente de estadisticas no permitida.');
    if (!function_exists('curl_init')) throw new RuntimeException('El servidor necesita la extension cURL de PHP.');
    $body = '';
    $responseHeaders = [];
    $tooLarge = false;
    $ch = curl_init($url);
    $requestHeaders = ['Accept: application/json'];
    foreach ($headers as $name => $value) $requestHeaders[] = $name . ': ' . str_replace(["\r", "\n"], '', $value);
    $options = [
        CURLOPT_HTTPHEADER => $requestHeaders,
        CURLOPT_USERAGENT => 'RiftCodex-Statistics/1.0',
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_ENCODING => '',
        CURLOPT_WRITEFUNCTION => function ($handle, $chunk) use (&$body, &$tooLarge) {
            if (strlen($body) + strlen($chunk) > 2097152) { $tooLarge = true; return 0; }
            $body .= $chunk;
            return strlen($chunk);
        },
        CURLOPT_HEADERFUNCTION => function ($handle, $line) use (&$responseHeaders) {
            $parts = explode(':', $line, 2);
            if (count($parts) === 2) $responseHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
            return strlen($line);
        },
    ];
    $ca = getenv('WR_STATS_CA_FILE') ?: ini_get('curl.cainfo');
    if (!$ca) $ca = dirname(__DIR__) . '/config/certificados-ca.pem';
    if (!is_file($ca) || !is_readable($ca)) { curl_close($ch); throw new RuntimeException('No esta disponible el paquete de certificados de confianza.'); }
    $options[CURLOPT_CAINFO] = $ca;
    curl_setopt_array($ch, $options);
    $success = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    if ($success === false) throw new RuntimeException($tooLarge ? 'La fuente supera el limite de descarga.' : 'Fallo HTTPS al consultar la fuente: ' . $error);
    return ['status' => $status, 'body' => $body, 'headers' => $responseHeaders];
}

function wr_stats_cache_load($conn, $key) {
    $stmt = $conn->prepare('SELECT * FROM wildrift_stats_cache WHERE cache_key = ?');
    $stmt->bind_param('s', $key);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: ['cache_key' => $key, 'payload' => null, 'source_date' => null, 'fetched_at' => null, 'last_checked_at' => null, 'last_attempt_at' => null, 'next_refresh_at' => null, 'etag' => null, 'last_modified' => null, 'last_error' => null];
}

function wr_stats_timestamp($value) {
    return $value ? (new DateTimeImmutable($value, new DateTimeZone('UTC')))->getTimestamp() : 0;
}

function wr_stats_iso($value) {
    return $value ? gmdate('Y-m-d\TH:i:s\Z', wr_stats_timestamp($value)) : null;
}

function wr_stats_lock_name($conn, $key) {
    $db = wr_stats_query($conn, 'SELECT DATABASE() AS name')->fetch_assoc()['name'];
    return 'wr_stats_' . substr(sha1($db), 0, 24) . '_' . $key;
}

function wr_stats_fetch_cache($conn, $key, $force, $transport, $now) {
    $row = wr_stats_cache_load($conn, $key);
    $cacheValid = wr_stats_cache_valid($row, $key);
    if (!$force && ($cacheValid || !$row['payload'] || !empty($row['last_error'])) && wr_stats_timestamp($row['next_refresh_at']) > $now) return $row;
    $name = wr_stats_lock_name($conn, $key);
    $stmt = $conn->prepare('SELECT GET_LOCK(?, 0) AS acquired');
    $stmt->bind_param('s', $name);
    $stmt->execute();
    $locked = (int) $stmt->get_result()->fetch_assoc()['acquired'] === 1;
    $stmt->close();
    if (!$locked) { $row['_refreshing'] = true; return $row; }
    try {
        $row = wr_stats_cache_load($conn, $key);
        $cacheValid = wr_stats_cache_valid($row, $key);
        if (!$force && ($cacheValid || !$row['payload'] || !empty($row['last_error'])) && wr_stats_timestamp($row['next_refresh_at']) > $now) return $row;
        if ($force && wr_stats_timestamp($row['last_attempt_at']) > $now - 60) { $row['_throttled'] = true; return $row; }
        $attempt = gmdate('Y-m-d H:i:s', $now);
        $retry = gmdate('Y-m-d H:i:s', $now + WR_STATS_RETRY);
        $start = $conn->prepare('INSERT INTO wildrift_stats_cache (cache_key, last_attempt_at, next_refresh_at) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE last_attempt_at = VALUES(last_attempt_at), next_refresh_at = VALUES(next_refresh_at)');
        $start->bind_param('sss', $key, $attempt, $retry);
        $start->execute();
        $start->close();
        try {
            $requestHeaders = [];
            // Sin snapshot valido no se envia una condicion que pueda devolver 304.
            if ($cacheValid) {
                if ($row['etag']) $requestHeaders['If-None-Match'] = $row['etag'];
                if ($row['last_modified']) $requestHeaders['If-Modified-Since'] = $row['last_modified'];
            }
            $url = $key === 'stats' ? WR_STATS_URL : WR_STATS_IDENTITIES_URL;
            $response = call_user_func($transport, $url, $requestHeaders);
            $next = gmdate('Y-m-d H:i:s', $now + WR_STATS_TTL);
            if ((int) $response['status'] === 304) {
                if (!$cacheValid) throw new RuntimeException('La fuente devolvio 304 sin datos validos almacenados.');
                if ($key === 'stats') wr_stats_validate($row['payload']); else wr_stats_validate_identities($row['payload']);
                $update = $conn->prepare('UPDATE wildrift_stats_cache SET last_checked_at = ?, next_refresh_at = ?, last_error = NULL WHERE cache_key = ?');
                $update->bind_param('sss', $attempt, $next, $key);
                $update->execute();
                $update->close();
            } elseif ((int) $response['status'] === 200) {
                $body = $response['body'];
                $document = $key === 'stats' ? wr_stats_validate($body) : wr_stats_validate_identities($body);
                $sourceDate = null;
                if ($key === 'stats') {
                    $sourceTimestamp = wr_stats_date($document['date']);
                    if ($sourceTimestamp > $now + 86400) throw new RuntimeException('La fuente devolvio una fecha futura no valida.');
                    if ($row['source_date'] && $sourceTimestamp < wr_stats_timestamp($row['source_date'])) throw new RuntimeException('La fuente devolvio datos anteriores al ultimo snapshot valido.');
                    $sourceDate = gmdate('Y-m-d H:i:s', $sourceTimestamp);
                }
                $etag = isset($response['headers']['etag']) ? substr($response['headers']['etag'], 0, 512) : null;
                $modified = isset($response['headers']['last-modified']) ? substr($response['headers']['last-modified'], 0, 255) : null;
                $update = $conn->prepare('UPDATE wildrift_stats_cache SET payload = ?, source_date = ?, etag = ?, last_modified = ?, fetched_at = ?, last_checked_at = ?, next_refresh_at = ?, last_error = NULL WHERE cache_key = ?');
                $update->bind_param('ssssssss', $body, $sourceDate, $etag, $modified, $attempt, $attempt, $next, $key);
                $update->execute();
                $update->close();
                $row['_updated'] = true;
            } else {
                throw new RuntimeException('La fuente respondio con HTTP ' . (int) $response['status'] . '.');
            }
        } catch (Throwable $error) {
            $message = substr($error->getMessage(), 0, 2000);
            $failure = $conn->prepare('UPDATE wildrift_stats_cache SET last_error = ?, next_refresh_at = ? WHERE cache_key = ?');
            $failure->bind_param('sss', $message, $retry, $key);
            $failure->execute();
            $failure->close();
        }
        $updated = wr_stats_cache_load($conn, $key);
        if (!empty($row['_updated'])) $updated['_updated'] = true;
        $updated['_attempted'] = true;
        return $updated;
    } finally {
        $release = $conn->prepare('SELECT RELEASE_LOCK(?)');
        $release->bind_param('s', $name);
        $release->execute();
        $release->close();
    }
}

function wr_stats_cache_valid($row, $key) {
    if (empty($row['payload'])) return false;
    try {
        if ($key === 'stats') wr_stats_validate($row['payload']); else wr_stats_validate_identities($row['payload']);
        return true;
    } catch (Throwable $error) { return false; }
}

function wr_stats_identity_options($conn) {
    if (!wr_stats_schema_ready($conn)) return [];
    $options = [];
    foreach (wr_stats_bundled_identities() as $row) {
        $options[$row['id']] = ['id' => $row['id'], 'key' => $row['key'] === null ? null : (string) $row['key'], 'hero_id' => (string) $row['hero_id'], 'name' => $row['name']];
    }
    $stats = wr_stats_cache_load($conn, 'stats');
    if (wr_stats_cache_valid($stats, 'stats')) {
        $document = wr_stats_validate($stats['payload']);
        foreach (wr_stats_ranks() as $rank) foreach (wr_stats_roles() as $lane) foreach ($document['data'][$rank][$lane] as $row) {
            $known = $options[$row['id']] ?? null;
            $options[$row['id']] = ['id' => $row['id'], 'key' => $row['key'] === null ? null : (string) $row['key'], 'hero_id' => (string) $row['hero_id'], 'name' => $known['name'] ?? $row['id']];
        }
    }
    $identityCache = wr_stats_cache_load($conn, 'identities');
    if (wr_stats_cache_valid($identityCache, 'identities')) {
        foreach (wr_stats_validate_identities($identityCache['payload']) as $row) {
            if (empty($row['is_wr']) || (string) $row['hero_id'] === '0') continue;
            $known = $options[$row['id']] ?? null;
            if ($known && ($known['key'] !== (string) $row['key'] || $known['hero_id'] !== (string) $row['hero_id'])) continue;
            $options[$row['id']] = ['id' => $row['id'], 'key' => (string) $row['key'], 'hero_id' => (string) $row['hero_id'], 'name' => $row['name']];
        }
    }
    uasort($options, function ($a, $b) { return strcasecmp($a['name'], $b['name']); });
    return array_values($options);
}

function wr_stats_mapping_get($conn, $championId) {
    if (!wr_stats_schema_ready($conn)) return null;
    $stmt = $conn->prepare('SELECT external_id, riot_key, hero_id, mapping_source FROM champion_external_ids WHERE campeon_id = ?');
    $stmt->bind_param('i', $championId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

function wr_stats_normalize_name($name) {
    return preg_replace('/[^a-z0-9]/', '', strtolower(strtr($name, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n'])));
}

function wr_stats_detect_identity($name, $options) {
    $normalized = wr_stats_normalize_name($name);
    $aliases = ['bardo' => 'Bard', 'maestroyi' => 'MasterYi', 'wukong' => 'MonkeyKing', 'nunuwillump' => 'Nunu'];
    $matches = [];
    foreach ($options as $option) {
        if (($aliases[$normalized] ?? null) === $option['id'] || $normalized === wr_stats_normalize_name($option['id']) || $normalized === wr_stats_normalize_name($option['name'])) $matches[$option['id']] = $option;
    }
    return count($matches) === 1 ? reset($matches) : null;
}

function wr_stats_write_mapping($conn, $championId, $option, $source, $protectManual = false) {
    $externalId = $option['id'] ?? null;
    $riotKey = $option['key'] ?? null;
    $heroId = $option['hero_id'] ?? null;
    if ($externalId !== null) {
        $owner = $conn->prepare('SELECT campeon_id FROM champion_external_ids WHERE external_id = ? AND campeon_id <> ?');
        $owner->bind_param('si', $externalId, $championId);
        $owner->execute();
        $occupied = $owner->get_result()->fetch_assoc();
        $owner->close();
        if ($occupied) throw new RuntimeException('Este identificador externo ya esta vinculado a otro campeon.');
    }
    $seed = $conn->prepare("INSERT INTO champion_external_ids (campeon_id, mapping_source) VALUES (?, 'auto') ON DUPLICATE KEY UPDATE campeon_id = VALUES(campeon_id)");
    $seed->bind_param('i', $championId);
    $seed->execute();
    $seed->close();
    $condition = $protectManual ? " AND mapping_source <> 'manual'" : '';
    $stmt = $conn->prepare('UPDATE champion_external_ids SET external_id = ?, riot_key = ?, hero_id = ?, mapping_source = ? WHERE campeon_id = ?' . $condition);
    $stmt->bind_param('ssssi', $externalId, $riotKey, $heroId, $source, $championId);
    $stmt->execute();
    $stmt->close();
}

function wr_stats_mapping_save($conn, $championId, $externalId) {
    $options = wr_stats_identity_options($conn);
    if ($externalId === '__auto__') {
        $stmt = $conn->prepare('SELECT nombre FROM campeones WHERE id = ?');
        $stmt->bind_param('i', $championId);
        $stmt->execute();
        $champion = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        $option = $champion ? wr_stats_detect_identity($champion['nombre'], $options) : null;
        wr_stats_write_mapping($conn, $championId, $option, 'auto');
        return;
    }
    if ($externalId === '') { wr_stats_write_mapping($conn, $championId, null, 'manual'); return; }
    foreach ($options as $option) {
        if ($option['id'] === $externalId) { wr_stats_write_mapping($conn, $championId, $option, 'manual'); return; }
    }
    $existing = wr_stats_mapping_get($conn, $championId);
    if ($existing && $existing['external_id'] === $externalId) return;
    throw new RuntimeException('El identificador elegido no aparece en el ultimo catalogo valido.');
}

function wr_stats_auto_map($conn) {
    $options = wr_stats_identity_options($conn);
    $rows = wr_stats_query($conn, 'SELECT c.id, c.nombre, m.external_id, m.mapping_source FROM campeones c LEFT JOIN champion_external_ids m ON m.campeon_id = c.id');
    $claimed = [];
    $candidates = [];
    while ($row = $rows->fetch_assoc()) {
        if ($row['external_id']) $claimed[$row['external_id']] = true;
        if ($row['mapping_source'] === 'manual' || $row['external_id']) continue;
        $option = wr_stats_detect_identity($row['nombre'], $options);
        if ($option) $candidates[$option['id']][] = [(int) $row['id'], $option];
    }
    foreach ($candidates as $externalId => $matches) {
        if (count($matches) !== 1 || isset($claimed[$externalId])) continue;
        wr_stats_write_mapping($conn, $matches[0][0], $matches[0][1], 'auto', true);
    }
}

function wr_stats_get($conn, $role = 'top', $rank = 'all', $force = false, $transport = null, $now = null, $fallback = 'none') {
    if (($role !== 'todos' && !isset(wr_stats_roles()[$role])) || !in_array($rank, wr_stats_ranks(), true) || !in_array($fallback, ['none', 'nearest'], true)) throw new InvalidArgumentException('Selecciona una posicion, un rango y un modo de datos validos.');
    $now = $now ?? time();
    $result = ['status' => 'unavailable', 'source' => ['name' => 'Wild Rift China', 'url' => WR_STATS_URL, 'region' => 'China'], 'source_date' => null, 'fetched_at' => null, 'last_checked_at' => null, 'warning' => null, 'rank' => $rank, 'role' => $role, 'fallback' => $fallback, 'champions' => []];
    if (!wr_stats_schema_ready($conn)) { $result['warning'] = 'Estadisticas no disponibles. Aplica la migracion 012 desde el gestor de migraciones.'; return $result; }
    $productionTransport = $transport === null;
    $transport = $transport ?? 'wr_stats_china_transport';
    $stats = wr_stats_fetch_cache($conn, 'stats', $force, $transport, $now);
    // El catalogo intermedio ya no esta publicado; la copia local evita esa descarga.
    // Los transportes de pruebas conservan el comportamiento de cache anterior.
    $identities = $productionTransport || !empty($stats['_attempted'])
        ? wr_stats_cache_load($conn, 'identities')
        : wr_stats_fetch_cache($conn, 'identities', false, $transport, $now);
    $result['source_date'] = wr_stats_iso($stats['source_date']);
    $result['fetched_at'] = wr_stats_iso($stats['fetched_at']);
    $result['last_checked_at'] = wr_stats_iso($stats['last_checked_at']);
    if (!$stats['payload']) {
        $result['warning'] = strpos((string) ($stats['last_error'] ?? ''), 'HTTP 404') !== false
            ? 'Estadisticas no disponibles: la fuente dejo de publicar el archivo (HTTP 404) y no hay datos validos almacenados.'
            : 'Estadisticas no disponibles. No hay datos validos almacenados y no se pudo consultar la fuente.';
        return $result;
    }
    try { $document = wr_stats_validate($stats['payload']); } catch (Throwable $error) {
        $result['warning'] = 'Estadisticas no disponibles. El snapshot almacenado no supera la validacion.';
        return $result;
    }
    if (!empty($stats['_updated']) || !empty($identities['_updated'])) {
        try { wr_stats_auto_map($conn); } catch (Throwable $error) { error_log('Rift Codex statistics mapping: ' . $error->getMessage()); }
    }
    $stale = !empty($stats['last_error']) || wr_stats_timestamp($stats['last_checked_at']) < $now - WR_STATS_TTL || wr_stats_timestamp($stats['source_date']) < $now - WR_STATS_MAX_AGE;
    $result['status'] = $stale ? 'stale' : 'fresh';
    if ($stale) {
        $result['warning'] = strpos((string) ($stats['last_error'] ?? ''), 'HTTP 404') !== false
            ? 'La fuente dejo de publicar el archivo de estadisticas (HTTP 404). Se muestran los ultimos datos validos almacenados.'
            : 'Datos desactualizados: se muestran los ultimos datos validos almacenados.';
    }
    if (!empty($stats['_throttled'])) { $result['refresh_throttled'] = true; $result['warning'] = 'Espera al menos un minuto entre actualizaciones manuales.'; }
    $options = [];
    foreach (wr_stats_identity_options($conn) as $option) $options[$option['id']] = $option;
    $mapped = [];
    $mappingRows = wr_stats_query($conn, "SELECT m.external_id, m.riot_key, m.hero_id, c.id, c.nombre, COALESCE(NULLIF(c.imagen_icono, ''), c.imagen) AS imagen FROM champion_external_ids m INNER JOIN campeones c ON c.id = m.campeon_id WHERE m.external_id IS NOT NULL");
    while ($mapping = $mappingRows->fetch_assoc()) $mapped[$mapping['external_id']] = $mapping;
    $selectedRoles = $role === 'todos' ? wr_stats_roles() : [$role => wr_stats_roles()[$role]];
    foreach ($selectedRoles as $rowRole => $lane) {
        foreach (wr_stats_rows_for_lane($document, $lane, $rank, $fallback) as $entry) {
            $row = $entry['row'];
            $local = $mapped[$row['id']] ?? null;
            if ($local && ((string) $local['riot_key'] !== (string) $row['key'] || (string) $local['hero_id'] !== (string) $row['hero_id'])) $local = null;
            $result['champions'][] = ['id' => $row['id'], 'key' => (string) $row['key'], 'hero_id' => (string) $row['hero_id'], 'role' => $rowRole, 'data_rank' => $entry['data_rank'], 'is_fallback' => $entry['data_rank'] !== $rank, 'campeon_id' => $local ? (int) $local['id'] : null, 'nombre' => $local ? $local['nombre'] : ($options[$row['id']]['name'] ?? $row['id']), 'imagen' => $local ? $local['imagen'] : null, 'win_rate' => wr_stats_percent($row['win_rate_percent']), 'pick_rate' => wr_stats_percent($row['appear_rate_percent']), 'ban_rate' => wr_stats_percent($row['forbid_rate_percent'])];
        }
    }
    return $result;
}
