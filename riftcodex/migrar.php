<?php
$isCli = PHP_SAPI === 'cli';
require_once 'servicios/gestor_migraciones.php';
if (!$isCli) {
    require_once 'servicios/autorizacion.php';
    require_admin('iniciarSesion.php');
    if (empty($_SESSION['migration_csrf'])) $_SESSION['migration_csrf'] = bin2hex(random_bytes(32));
}
if ($isCli && in_array('--help', $argv, true)) {
    echo "php migrar.php                 Aplica las pendientes en orden.\nphp migrar.php --status        Consulta el estado sin ejecutar cambios.\nphp migrar.php --only=archivo  Aplica la siguiente migracion indicada.\nphp migrar.php --repeat=archivo  Repite una carga de datos permitida.\n";
    exit(0);
}
include 'conexion.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$feedback = null;
$pageError = '';
$snapshot = ['catalog' => [], 'pending' => [], 'runs' => []];
$wantsJson = !$isCli && strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;

try {
    $snapshot = migrations_snapshot($conn);
    if ($isCli) {
        if (in_array('--status', $argv, true)) {
            foreach ($snapshot['catalog'] as $migration) echo $migration['state'] . '  ' . $migration['name'] . "\n";
            echo count($snapshot['pending']) . " pendientes.\n";
            exit(0);
        }
        $only = null;
        $repeat = false;
        foreach (array_slice($argv, 1) as $argument) {
            if (strpos($argument, '--only=') === 0) $only = substr($argument, 7);
            elseif (strpos($argument, '--repeat=') === 0) { $only = substr($argument, 9); $repeat = true; }
            else throw new RuntimeException('Opcion desconocida. Usa --help para ver las opciones.');
        }
        $plan = $only !== null ? [$only] : $snapshot['pending'];
        foreach ($plan as $name) {
            $result = migrations_execute($conn, $name, $repeat);
            echo ($result['success'] ? 'OK ' : 'ERROR ') . $name . ': ' . $result['message'] . "\n";
            if (!$result['success']) exit(1);
        }
        if (!$plan) echo "No hay migraciones pendientes.\n";
        exit(0);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : '';
        if (!hash_equals($_SESSION['migration_csrf'], $token)) {
            http_response_code(403);
            throw new RuntimeException('La sesion del formulario ha caducado. Recarga la pagina antes de ejecutar cambios.');
        }
        $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
        $name = is_string($_POST['migration'] ?? null) ? $_POST['migration'] : '';
        if ($action === 'apply_all') {
            $feedback = ['success' => true, 'message' => 'No hay migraciones pendientes.'];
            foreach ($snapshot['pending'] as $pendingName) {
                $feedback = migrations_execute($conn, $pendingName);
                if (!$feedback['success']) break;
            }
            if ($feedback['success'] && $snapshot['pending']) $feedback['message'] = 'Todas las migraciones pendientes se aplicaron correctamente.';
        } elseif ($action === 'apply_one' || $action === 'repeat') {
            $feedback = migrations_execute($conn, $name, $action === 'repeat');
        } else {
            throw new RuntimeException('Selecciona una accion de migracion valida.');
        }
        $snapshot = migrations_snapshot($conn);
        if ($wantsJson) {
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            http_response_code($feedback['success'] ? 200 : 422);
            echo json_encode(array_merge($feedback, $snapshot), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }
        $_SESSION['migration_feedback'] = $feedback;
        header('Location: migrar.php');
        exit;
    }
    if (isset($_SESSION['migration_feedback'])) {
        $feedback = $_SESSION['migration_feedback'];
        unset($_SESSION['migration_feedback']);
    }
} catch (Throwable $error) {
    if ($isCli) { fwrite(STDERR, $error->getMessage() . "\n"); exit(1); }
    if ($wantsJson) {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        if (http_response_code() !== 403) http_response_code(409);
        echo json_encode(array_merge(['success' => false, 'message' => $error->getMessage()], $snapshot), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
    $pageError = $error->getMessage();
}

$stateLabels = ['applied' => 'Aplicada', 'pending' => 'Pendiente', 'failed' => 'Con error', 'missing' => 'Archivo ausente'];
$appliedCount = count(array_filter($snapshot['catalog'], function ($row) { return $row['applied']; }));
$errorCount = count(array_filter($snapshot['catalog'], function ($row) { return !empty($row['parse_error']) || ($row['last_run']['status'] ?? '') === 'failed' || $row['missing']; }));
include 'componentes/encabezado.php';
?>
<link rel="stylesheet" href="<?php echo asset_url('css/migraciones.css'); ?>">

<section class="migration-page" data-migration-manager>
    <div class="champions-page-head">
        <div>
            <p class="champions-eyebrow">Administracion · Base de datos</p>
            <h1 class="titulo">Migraciones</h1>
            <p class="champions-subtitle">Revisa cada actualizacion y aplica las pendientes en orden.</p>
        </div>
        <a href="agregarItem.php" class="btn-cancelar">Volver a items</a>
    </div>

    <div class="migration-stats">
        <div><span>Detectadas</span><strong data-migration-total><?php echo count($snapshot['catalog']); ?></strong></div>
        <div><span>Aplicadas</span><strong data-migration-applied><?php echo $appliedCount; ?></strong></div>
        <div><span>Pendientes</span><strong data-migration-pending><?php echo count($snapshot['pending']); ?></strong></div>
        <div><span>Incidencias</span><strong data-migration-errors><?php echo $errorCount; ?></strong></div>
    </div>

    <?php if ($pageError !== ''): ?><p class="error meta-feedback" role="alert"><?php echo htmlspecialchars($pageError); ?></p><?php endif; ?>
    <?php if (isset($_GET['force_items'])): ?><p class="migration-note">La carga inicial de items se gestiona desde su propia fila. Elige «Volver a cargar datos» para ejecutarla de nuevo.</p><?php endif; ?>

    <div class="migration-workspace">
        <div class="migration-toolbar">
            <div>
                <h2>Actualizaciones del proyecto</h2>
                <p>Abrir esta pagina solo consulta el estado. Tu eliges cuando ejecutar los cambios.</p>
            </div>
            <form method="POST" action="migrar.php" data-migration-form>
                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION['migration_csrf'], ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="action" value="apply_all">
                <button type="submit" class="btn-guardar" data-apply-all <?php echo !$snapshot['pending'] || $pageError !== '' ? 'disabled' : ''; ?>>Aplicar pendientes</button>
            </form>
        </div>
        <div class="migration-progress" data-migration-progress hidden>
            <label for="migrationProgress" data-progress-label>Preparando migraciones...</label>
            <progress id="migrationProgress" max="1" value="0"></progress>
        </div>
        <p class="migration-feedback <?php echo $feedback && !$feedback['success'] ? 'is-error' : ''; ?>" data-migration-feedback role="status" aria-live="polite"><?php echo $feedback ? htmlspecialchars($feedback['message']) : (empty($snapshot['pending']) ? 'La base de datos esta al dia.' : 'Hay ' . count($snapshot['pending']) . ' actualizaciones pendientes.'); ?></p>

        <div class="migration-filters">
            <label class="sr-only" for="migrationSearch">Buscar migracion</label>
            <input type="search" id="migrationSearch" placeholder="Buscar por nombre o numero...">
            <label class="sr-only" for="migrationState">Estado</label>
            <select id="migrationState">
                <option value="all">Todos los estados</option>
                <option value="pending">Pendientes</option>
                <option value="applied">Aplicadas</option>
                <option value="failed">Con incidencias</option>
            </select>
            <span data-migration-visible><?php echo count($snapshot['catalog']); ?> migraciones</span>
        </div>

        <div class="migration-list">
            <?php foreach ($snapshot['catalog'] as $migration): ?>
                <?php $lastError = $migration['parse_error'] ?? ''; if (!$lastError && ($migration['last_run']['status'] ?? '') === 'failed') $lastError = $migration['last_run']['error_message']; ?>
                <article class="migration-card" data-migration-name="<?php echo htmlspecialchars($migration['name'], ENT_QUOTES, 'UTF-8'); ?>" data-state="<?php echo $migration['state']; ?>" data-has-error="<?php echo $lastError || $migration['missing'] ? '1' : '0'; ?>">
                    <div class="migration-card-heading">
                        <span class="migration-number"><?php echo htmlspecialchars(explode('_', $migration['name'])[0]); ?></span>
                        <div class="migration-card-title">
                            <h3><?php echo htmlspecialchars($migration['title']); ?></h3>
                            <code><?php echo htmlspecialchars($migration['name']); ?></code>
                        </div>
                        <span class="migration-state" data-state-label><?php echo $stateLabels[$migration['state']]; ?></span>
                    </div>
                    <p class="migration-description"><?php echo htmlspecialchars($migration['description']); ?></p>
                    <div class="migration-card-meta">
                        <span><?php echo $migration['type'] === 'data' ? 'Carga de datos' : 'Estructura y configuracion'; ?></span>
                        <span><?php echo $migration['statements']; ?> sentencias</span>
                        <span data-executed-at><?php echo $migration['executed_at'] ? 'Aplicada: ' . htmlspecialchars($migration['executed_at']) : 'Aun no aplicada'; ?></span>
                    </div>
                    <p class="migration-row-error" data-row-error <?php echo $lastError ? '' : 'hidden'; ?>><?php echo htmlspecialchars($lastError ?: ''); ?><?php if ($lastError && ($migration['last_run']['statement_count'] ?? 0) > 0): ?> Se completaron <?php echo (int) $migration['last_run']['statement_count']; ?> sentencias antes del error. Revisa el SQL antes de reintentar.<?php endif; ?></p>
                    <?php if (!$migration['missing']): ?>
                        <div class="migration-card-actions">
                            <form method="POST" action="migrar.php" data-migration-form>
                                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION['migration_csrf'], ENT_QUOTES, 'UTF-8'); ?>">
                                <input type="hidden" name="migration" value="<?php echo htmlspecialchars($migration['name'], ENT_QUOTES, 'UTF-8'); ?>">
                                <input type="hidden" name="action" value="apply_one">
                                <button type="submit" data-apply-one <?php echo $migration['applied'] || ($snapshot['pending'][0] ?? '') !== $migration['name'] ? 'disabled' : ''; ?>><?php echo $migration['applied'] ? 'Aplicada' : (($snapshot['pending'][0] ?? '') === $migration['name'] ? 'Aplicar' : 'Espera las anteriores'); ?></button>
                            </form>
                            <?php if ($migration['repeatable']): ?>
                                <form method="POST" action="migrar.php" data-migration-form>
                                    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION['migration_csrf'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <input type="hidden" name="migration" value="<?php echo htmlspecialchars($migration['name'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <input type="hidden" name="action" value="repeat">
                                    <button type="submit" data-repeat-migration <?php echo !$migration['applied'] ? 'disabled' : ''; ?>>Volver a cargar datos</button>
                                </form>
                            <?php endif; ?>
                        </div>
                        <details class="migration-sql"><summary>Ver SQL</summary><pre><code><?php echo htmlspecialchars(migrations_read_sql(__DIR__ . '/base_de_datos/migraciones/' . $migration['name'])); ?></code></pre></details>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
        <p class="migration-empty" data-migration-empty hidden>No hay migraciones que coincidan con este filtro.</p>
    </div>

    <section class="migration-workspace migration-history">
        <h2>Historial de ejecuciones</h2>
        <p>Ultimos 30 intentos. Las migraciones antiguas conservan su fecha en el listado superior.</p>
        <div data-migration-history>
            <?php if (!$snapshot['runs']): ?><p class="migration-empty">Las proximas ejecuciones quedaran registradas aqui.</p><?php endif; ?>
            <?php foreach ($snapshot['runs'] as $run): ?>
                <div class="migration-history-row">
                    <code><?php echo htmlspecialchars($run['migration']); ?></code>
                    <span><?php echo htmlspecialchars($run['created_at']); ?></span>
                    <span><?php echo (int) $run['statement_count']; ?> sentencias</span>
                    <strong class="<?php echo $run['status'] === 'failed' ? 'is-error' : ''; ?>"><?php echo ['applied' => 'Correcta', 'failed' => 'Con error', 'running' => 'Iniciada'][$run['status']] ?? 'Desconocida'; ?></strong>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</section>
<script src="<?php echo asset_url('js/migraciones.js'); ?>" defer></script>
<?php include 'componentes/pie.php'; ?>
