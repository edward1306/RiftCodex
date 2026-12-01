<?php

function split_sql_statements($sql) {
    $statements = [];
    $current = '';
    $quote = null;
    $comment = null;
    $hasSql = false;
    // Ignorar el BOM de archivos SQL guardados desde Windows.
    $sql = preg_replace('/^\xEF\xBB\xBF/', '', $sql);
    $length = strlen($sql);

    for ($i = 0; $i < $length; $i++) {
        $char = $sql[$i];
        $next = $i + 1 < $length ? $sql[$i + 1] : '';
        $current .= $char;
        if ($comment === 'line') {
            if ($char === "\n") $comment = null;
            continue;
        }
        if ($comment === 'block') {
            if ($char === '*' && $next === '/') {
                $current .= $next;
                $i++;
                $comment = null;
            }
            continue;
        }
        if ($quote !== null) {
            if ($char === '\\' && $next !== '') {
                $current .= $next;
                $i++;
            } elseif ($char === $quote) {
                if ($next === $quote) {
                    $current .= $next;
                    $i++;
                } else {
                    $quote = null;
                }
            }
            continue;
        }
        if ($char === '#' || ($char === '-' && $next === '-' && ($i + 2 >= $length || ctype_space($sql[$i + 2])))) {
            $comment = 'line';
        } elseif ($char === '/' && $next === '*') {
            // Los comentarios ejecutables de MySQL tambien cuentan como SQL.
            if ($i + 2 < $length && $sql[$i + 2] === '!') $hasSql = true;
            $comment = 'block';
        } elseif (in_array($char, ["'", '"', '`'], true)) {
            $quote = $char;
            $hasSql = true;
        } elseif ($char === ';') {
            if ($hasSql) $statements[] = trim(substr($current, 0, -1));
            $current = '';
            $hasSql = false;
        } elseif (!ctype_space($char)) {
            $hasSql = true;
        }
    }
    if ($quote !== null || $comment === 'block') {
        throw new RuntimeException('El archivo SQL contiene una cadena o comentario sin cerrar.');
    }
    if ($hasSql) $statements[] = trim($current);
    return $statements;
}

function migrations_query($conn, $sql) {
    $result = $conn->query($sql);
    if ($result === false) throw new RuntimeException($conn->error);
    return $result;
}

function migrations_read_sql($file) {
    $sql = file_get_contents($file);
    if ($sql === false) throw new RuntimeException('No se pudo leer el archivo de migracion.');
    return $sql;
}

function run_sql_file($conn, $file, &$completed = 0) {
    $statements = split_sql_statements(migrations_read_sql($file));
    if (!$statements) throw new RuntimeException('El archivo de migracion no contiene sentencias SQL.');
    $completed = 0;
    foreach ($statements as $statement) {
        try {
            $result = migrations_query($conn, $statement);
            if ($result instanceof mysqli_result) $result->free();
            while ($conn->more_results()) {
                if (!$conn->next_result()) throw new RuntimeException($conn->error);
                $extra = $conn->store_result();
                if ($extra instanceof mysqli_result) $extra->free();
            }
            $completed++;
        } catch (Throwable $error) {
            throw new RuntimeException('Sentencia ' . ($completed + 1) . ': ' . $error->getMessage(), 0, $error);
        }
    }
    return $completed;
}

function migrations_tables($conn) {
    $result = migrations_query($conn, "SELECT TABLE_NAME AS name FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('schema_migrations', 'schema_migration_runs')");
    $tables = [];
    while ($row = $result->fetch_assoc()) $tables[] = $row['name'];
    return $tables;
}

function migrations_snapshot($conn, $directory = null) {
    $directory = $directory ?? dirname(__DIR__) . '/base_de_datos/migraciones';
    $metadata = require dirname(__DIR__) . '/base_de_datos/catalogo_migraciones.php';
    $tables = migrations_tables($conn);
    $applied = [];
    $runs = [];
    $latest = [];
    if (in_array('schema_migrations', $tables, true)) {
        $result = migrations_query($conn, 'SELECT migration, executed_at FROM schema_migrations ORDER BY migration');
        while ($row = $result->fetch_assoc()) $applied[$row['migration']] = $row['executed_at'];
    }
    if (in_array('schema_migration_runs', $tables, true)) {
        $result = migrations_query($conn, 'SELECT r.* FROM schema_migration_runs r INNER JOIN (SELECT migration, MAX(id) AS latest_id FROM schema_migration_runs GROUP BY migration) latest ON r.id = latest.latest_id');
        while ($row = $result->fetch_assoc()) {
            $latest[$row['migration']] = $row;
        }
        $result = migrations_query($conn, 'SELECT id, migration, status, statement_count, error_message, created_at FROM schema_migration_runs ORDER BY id DESC LIMIT 30');
        while ($row = $result->fetch_assoc()) $runs[] = $row;
    }
    $files = glob($directory . '/*.sql') ?: [];
    natsort($files);
    $catalog = [];
    foreach ($files as $file) {
        $name = basename($file);
        $info = $metadata[$name] ?? [];
        $isApplied = isset($applied[$name]);
        $lastRun = $latest[$name] ?? null;
        $parseError = '';
        $statementCount = 0;
        try {
            $statementCount = count(split_sql_statements(migrations_read_sql($file)));
            if ($statementCount === 0) $parseError = 'El archivo de migracion no contiene sentencias SQL.';
        } catch (Throwable $error) {
            $parseError = $error->getMessage();
        }
        $catalog[] = [
            'name' => $name,
            'title' => $info['title'] ?? ucfirst(str_replace('_', ' ', preg_replace('/^\d+_/', '', pathinfo($name, PATHINFO_FILENAME)))),
            'description' => $info['description'] ?? 'Actualizacion detectada en la carpeta de migraciones.',
            'type' => $info['type'] ?? 'schema',
            'repeatable' => !empty($info['repeatable']),
            'applied' => $isApplied,
            'missing' => false,
            'state' => $isApplied ? 'applied' : ($parseError !== '' || ($lastRun['status'] ?? '') === 'failed' ? 'failed' : 'pending'),
            'executed_at' => $applied[$name] ?? null,
            'last_run' => $lastRun,
            'statements' => $statementCount,
            'parse_error' => $parseError,
        ];
        unset($applied[$name]);
    }
    foreach ($applied as $name => $date) {
        $catalog[] = ['name' => $name, 'title' => $name, 'description' => 'Registrada en la base, pero su archivo no esta en este servidor.', 'type' => 'schema', 'repeatable' => false, 'applied' => true, 'missing' => true, 'state' => 'missing', 'executed_at' => $date, 'last_run' => $latest[$name] ?? null, 'statements' => 0];
    }
    $pending = array_values(array_map(function ($row) { return $row['name']; }, array_filter($catalog, function ($row) { return !$row['applied'] && !$row['missing']; })));
    return ['catalog' => $catalog, 'pending' => $pending, 'runs' => $runs];
}

function migrations_prepare_history($conn) {
    migrations_query($conn, "CREATE TABLE IF NOT EXISTS schema_migrations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        migration VARCHAR(255) NOT NULL UNIQUE,
        executed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    migrations_query($conn, "CREATE TABLE IF NOT EXISTS schema_migration_runs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        migration VARCHAR(255) NOT NULL,
        status VARCHAR(20) NOT NULL,
        statement_count INT NOT NULL DEFAULT 0,
        error_message TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_migration_runs_name (migration)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function migrations_execute($conn, $name, $repeat = false, $directory = null) {
    $directory = $directory ?? dirname(__DIR__) . '/base_de_datos/migraciones';
    $database = migrations_query($conn, 'SELECT DATABASE() AS name')->fetch_assoc()['name'];
    $lockName = 'riftcodex_migrations_' . substr(sha1($database), 0, 32);
    $lock = $conn->prepare('SELECT GET_LOCK(?, 0) AS acquired');
    $lock->bind_param('s', $lockName);
    $lock->execute();
    $acquired = (int) $lock->get_result()->fetch_assoc()['acquired'] === 1;
    $lock->close();
    if (!$acquired) throw new RuntimeException('Hay otra migracion en ejecucion. Espera a que termine y actualiza el estado.');

    try {
        $snapshot = migrations_snapshot($conn, $directory);
        $match = array_values(array_filter($snapshot['catalog'], function ($row) use ($name) { return $row['name'] === $name; }));
        if (!$match || $match[0]['missing']) throw new RuntimeException('El archivo de migracion no esta disponible.');
        $migration = $match[0];
        if ($repeat && (!$migration['applied'] || !$migration['repeatable'])) {
            throw new RuntimeException('Esta migracion no admite volver a ejecutarse.');
        }
        if (!$repeat && $migration['applied']) return ['success' => true, 'message' => 'La migracion ya estaba aplicada.', 'name' => $name];
        if (!$repeat && ($snapshot['pending'][0] ?? null) !== $name) {
            throw new RuntimeException('Primero aplica ' . ($snapshot['pending'][0] ?? 'las migraciones anteriores') . ' para mantener el orden.');
        }

        migrations_prepare_history($conn);
        $completed = 0;
        $runId = null;
        try {
            $start = $conn->prepare("INSERT INTO schema_migration_runs (migration, status) VALUES (?, 'running')");
            $start->bind_param('s', $name);
            $start->execute();
            $runId = (int) $conn->insert_id;
            $start->close();
            run_sql_file($conn, $directory . '/' . $name, $completed);
            if (!$migration['applied']) {
                $record = $conn->prepare('INSERT INTO schema_migrations (migration) VALUES (?)');
                $record->bind_param('s', $name);
                $record->execute();
                $record->close();
            }
            $finish = $conn->prepare("UPDATE schema_migration_runs SET status = 'applied', statement_count = ? WHERE id = ?");
            $finish->bind_param('ii', $completed, $runId);
            $finish->execute();
            $finish->close();
            return ['success' => true, 'message' => $repeat ? 'Carga de datos ejecutada de nuevo.' : 'Migracion aplicada correctamente.', 'name' => $name, 'statements' => $completed];
        } catch (Throwable $error) {
            if ($runId !== null) {
                $message = $error->getMessage();
                $failure = $conn->prepare("UPDATE schema_migration_runs SET status = 'failed', statement_count = ?, error_message = ? WHERE id = ?");
                $failure->bind_param('isi', $completed, $message, $runId);
                $failure->execute();
                $failure->close();
            }
            return ['success' => false, 'message' => $error->getMessage(), 'name' => $name, 'statements' => $completed];
        }
    } finally {
        $release = $conn->prepare('SELECT RELEASE_LOCK(?)');
        $release->bind_param('s', $lockName);
        $release->execute();
        $release->close();
    }
}
