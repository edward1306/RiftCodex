<?php
require_once 'servicios/autorizacion.php';
require_once 'servicios/fondo_campeon.php';
$vistaMeta = (isset($_GET['vista']) && $_GET['vista'] === 'tiers') || (!isset($_GET['vista']) && ($_GET['rol'] ?? null) === 'todos') ? 'tiers' : 'estadisticas';
$statsRoles = ['top' => 'Top', 'jungla' => 'Jungle', 'mid' => 'Mid', 'adc' => 'ADC', 'support' => 'Support'];
$statsRanks = ['all' => 'All', 'diamond_plus' => 'Diamond+', 'master_plus' => 'Master+', 'challenger_plus' => 'Challenger+', 'super_server' => 'Super Server'];
$statsRole = isset($_GET['rol']) && is_string($_GET['rol']) && isset($statsRoles[$_GET['rol']]) ? $_GET['rol'] : 'top';
$statsRank = isset($_GET['rango']) && is_string($_GET['rango']) && isset($statsRanks[$_GET['rango']]) ? $_GET['rango'] : 'all';
if ($vistaMeta === 'tiers') include 'conexion.php';
include 'componentes/encabezado.php';
?>
<link rel="stylesheet" href="<?php echo asset_url('css/estadisticas-wild-rift.css'); ?>">
<link rel="stylesheet" href="<?php echo asset_url('css/estadisticas-clasificacion.css'); ?>">
<nav class="meta-view-tabs" data-view="<?php echo $vistaMeta; ?>" aria-label="Vistas de Meta">
    <a href="meta.php?vista=estadisticas&amp;rol=<?php echo $statsRole; ?>&amp;rango=<?php echo $statsRank; ?>" <?php echo $vistaMeta === 'estadisticas' ? 'class="is-active" aria-current="page"' : ''; ?>><svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 17V11m5 6V7m5 10V4m4 13H2"/></svg><span>Estadísticas</span></a>
    <a href="meta.php?vista=tiers&amp;rol=<?php echo $vistaMeta === 'tiers' && ($_GET['rol'] ?? '') === 'todos' ? 'todos' : $statsRole; ?>&amp;rango=<?php echo $statsRank; ?>" <?php echo $vistaMeta === 'tiers' ? 'class="is-active" aria-current="page"' : ''; ?>><svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 17h16M3.5 17v-4.5h4V17m1-9h4v9m1-6h4V17M10.5 4v1"/></svg><span>Tier List</span></a>
</nav>
<script>
(function () {
    const tabs = document.querySelector('.meta-view-tabs');
    if (!tabs) return;
    const storageKey = 'riftcodexMetaPreviousView';
    let previousView = '';
    try {
        previousView = sessionStorage.getItem(storageKey) || '';
        sessionStorage.removeItem(storageKey);
    } catch (error) {}
    if (!previousView && document.referrer) {
        try {
            const previousUrl = new URL(document.referrer);
            if (previousUrl.origin === location.origin && previousUrl.pathname === location.pathname) {
                previousView = previousUrl.searchParams.get('vista') || '';
            }
        } catch (error) {}
    }
    if ((previousView === 'estadisticas' || previousView === 'tiers') && previousView !== tabs.dataset.view && !(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches)) {
        tabs.style.setProperty('--meta-tab-start', previousView === 'tiers' ? '100%' : '0%');
        tabs.classList.add('is-arriving');
    }
    tabs.addEventListener('click', function (event) {
        const link = event.target.closest('a');
        if (!link || link.classList.contains('is-active')) return;
        try { sessionStorage.setItem(storageKey, tabs.dataset.view); } catch (error) {}
    });
})();
</script>
<?php if ($vistaMeta === 'estadisticas'): ?>
<section class="meta-page wildrift-stats-page" data-wildrift-stats data-role="<?php echo $statsRole; ?>" data-rank="<?php echo $statsRank; ?>">
    <section class="meta-hero-panel wildrift-stats-hero">
        <div>
            <p class="meta-eyebrow">Wild Rift · Servidor de China</p>
            <h1 class="titulo">Estadísticas</h1>
            <p class="meta-subtitle">Consulta Win Rate, Pick Rate y Ban Rate por posicion y rango. Los datos proceden del servidor de China y no representan estadisticas globales.</p>
        </div>
        <div class="wildrift-source-status">
            <span class="wildrift-status-pill" data-stats-status>Cargando datos</span>
            <a href="https://mlol.qt.qq.com/go/lgame_battle_info/hero_rank_list_v2" target="_blank" rel="noopener noreferrer">Fuente: Wild Rift China ↗</a>
        </div>
    </section>

    <section class="wildrift-stats-controls" aria-label="Filtros de estadisticas">
        <div class="wildrift-role-control">
            <span>Posicion</span>
            <nav class="wildrift-role-tabs" aria-label="Filtrar estadisticas por posicion">
                <?php foreach ($statsRoles as $role => $label): ?>
                    <a href="meta.php?vista=estadisticas&amp;rol=<?php echo $role; ?>&amp;rango=<?php echo $statsRank; ?>" data-stats-role="<?php echo $role; ?>" class="<?php echo $statsRole === $role ? 'is-active' : ''; ?>" <?php echo $statsRole === $role ? 'aria-current="page"' : ''; ?>>
                        <img src="<?php echo asset_url('assets/roles/' . $role . '.svg'); ?>" alt="" width="23" height="23">
                        <span><?php echo $label; ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
        </div>
        <div class="wildrift-rank-control">
            <label for="wildriftStatsRank">Rango</label>
            <select id="wildriftStatsRank">
                <?php foreach ($statsRanks as $rank => $label): ?>
                    <option value="<?php echo $rank; ?>" <?php echo $statsRank === $rank ? 'selected' : ''; ?>><?php echo $label; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </section>

    <section class="wildrift-stats-dataset" aria-label="Estado de los datos">
        <div><span>Fecha de los datos (UTC)</span><strong data-stats-date>—</strong></div>
        <div><span>Ultima consulta (Panama)</span><strong data-stats-checked>—</strong></div>
        <div><span>Campeones mostrados</span><strong data-stats-count>—</strong></div>
        <button type="button" class="wildrift-refresh-button" data-stats-refresh hidden>Actualizar datos</button>
    </section>
    <p class="wildrift-stats-notice" data-stats-notice role="status" aria-live="polite">Consultando las ultimas estadisticas disponibles...</p>

    <section class="wildrift-stats-results" aria-label="Estadisticas de campeones">
        <div class="wildrift-stats-result-controls">
            <div>
                <label for="wildriftStatsSearch">Buscar campeon</label>
                <input type="search" id="wildriftStatsSearch" placeholder="Nombre del campeon..." autocomplete="off">
            </div>
            <div>
                <label for="wildriftStatsSort">Ordenar por</label>
                <select id="wildriftStatsSort">
                    <option value="win_rate_desc">Win Rate: mayor a menor</option>
                    <option value="win_rate_asc">Win Rate: menor a mayor</option>
                    <option value="pick_rate_desc">Pick Rate: mayor a menor</option>
                    <option value="pick_rate_asc">Pick Rate: menor a mayor</option>
                    <option value="ban_rate_desc">Ban Rate: mayor a menor</option>
                    <option value="ban_rate_asc">Ban Rate: menor a mayor</option>
                </select>
            </div>
            <span data-stats-visible aria-live="polite"></span>
        </div>
        <div class="wildrift-table-scroll">
            <table class="wildrift-stats-table">
                <caption class="wildrift-visually-hidden">Estadisticas por campeon para la posicion y el rango seleccionados.</caption>
                <thead><tr><th scope="col">Campeon</th><th scope="col">Win Rate</th><th scope="col">Pick Rate</th><th scope="col">Ban Rate</th></tr></thead>
                <tbody data-stats-rows><tr class="wildrift-empty-row"><td colspan="4">Cargando estadisticas...</td></tr></tbody>
            </table>
        </div>
    </section>
    <noscript><p class="wildrift-stats-notice">Activa JavaScript para consultar y filtrar las estadisticas. La tier list sigue disponible en la otra pestaña.</p></noscript>
</section>
<script src="<?php echo asset_url('js/estadisticas-wild-rift.js'); ?>" defer></script>
<?php include 'componentes/pie.php'; exit; endif; ?>
<?php
$tiers = ['S+', 'S', 'A', 'B', 'C'];
$tierDescriptions = [
    'S+' => 'Prioridad absoluta',
    'S' => 'Muy fuerte',
    'A' => 'Solido y confiable',
    'B' => 'Situacional',
    'C' => 'Fuera de prioridad'
];
$rolesValidos = ['top', 'jungla', 'mid', 'adc', 'support'];
$roleLabels = [
    'todos' => 'Todos',
    'top' => 'Top',
    'jungla' => 'Jungla',
    'mid' => 'Mid',
    'adc' => 'ADC',
    'support' => 'Support'
];
$rolSeleccionado = isset($_GET['rol']) ? strtolower(trim($_GET['rol'])) : 'todos';
if (!in_array($rolSeleccionado, array_merge(['todos'], $rolesValidos), true)) {
    $rolSeleccionado = 'todos';
}

$mensajeExito = isset($_GET['ok']) ? trim($_GET['ok']) : '';
$mensajeError = isset($_GET['error']) ? trim($_GET['error']) : '';
$esAdmin = is_admin();
if ($esAdmin && empty($_SESSION['tier_csrf'])) $_SESSION['tier_csrf'] = bin2hex(random_bytes(32));
$tierRoleColumn = $conn->query("SHOW COLUMNS FROM meta_tierlist LIKE 'rol'");
if (!$tierRoleColumn || $tierRoleColumn->num_rows === 0) {
    echo '<section class="meta-page"><div class="meta-hero-panel"><div><h1 class="titulo">Tier list temporalmente no disponible</h1><p class="meta-subtitle">La clasificacion por linea esta pendiente de actualizar.</p>';
    if ($esAdmin) echo '<p class="meta-subtitle">Aplica la migracion 013 desde Migraciones.</p>';
    echo '</div></div></section>';
    $conn->close();
    include 'componentes/pie.php';
    exit;
}
$tierRoleColumn->free();

$todosCampeones = [];
$resCampeones = $conn->query("SELECT c.id, c.nombre,
                                     GROUP_CONCAT(CONCAT(mt.rol, ': ', mt.tier) ORDER BY FIELD(mt.rol, 'top', 'jungla', 'mid', 'adc', 'support') SEPARATOR ', ') AS tier_actual
                              FROM campeones c
                              LEFT JOIN meta_tierlist mt ON mt.campeon_id = c.id
                              GROUP BY c.id, c.nombre
                              ORDER BY c.nombre ASC");
if ($resCampeones) {
    while ($fila = $resCampeones->fetch_assoc()) {
        $todosCampeones[] = $fila;
    }
}

$tiersData = [];
$tierCounts = [];
$totalEnMeta = 0;

foreach ($tiers as $tier) {
    $sql = "SELECT m.id AS tier_id, m.rol AS tier_rol, c.id AS campeon_id, c.nombre,
                   c.imagen_fondo, c.imagen AS imagen_principal,
                   COALESCE(NULLIF(c.imagen_icono, ''), c.imagen) AS imagen
            FROM meta_tierlist m
            INNER JOIN campeones c ON m.campeon_id = c.id
            WHERE m.tier = ?";

    if ($rolSeleccionado !== 'todos') {
        $sql .= " AND m.rol = ?";
    }

    $sql .= " ORDER BY c.nombre ASC, FIELD(m.rol, 'top', 'jungla', 'mid', 'adc', 'support')";

    $stmt = $conn->prepare($sql);
    if ($rolSeleccionado !== 'todos') {
        $stmt->bind_param("ss", $tier, $rolSeleccionado);
    } else {
        $stmt->bind_param("s", $tier);
    }
    $stmt->execute();
    $resultadoTier = $stmt->get_result();

    $tiersData[$tier] = [];
    if ($resultadoTier) {
        while ($campeon = $resultadoTier->fetch_assoc()) {
            $tiersData[$tier][] = $campeon;
        }
    }

    $tierCounts[$tier] = count($tiersData[$tier]);
    $totalEnMeta += $tierCounts[$tier];
    $stmt->close();
}

$rolActualLabel = $roleLabels[$rolSeleccionado] ?? 'Todos';
?>

<section class="meta-page" data-meta-view="tiers">
    <section class="meta-hero-panel">
        <div>
            <p class="meta-eyebrow">Wild Rift</p>
            <h1 class="titulo">Tier list</h1>
        </div>

        <div class="meta-summary-grid" aria-label="Resumen del meta">
            <div class="meta-summary-card">
                <span>Rol</span>
                <strong><?php echo htmlspecialchars($rolActualLabel); ?></strong>
            </div>
            <div class="meta-summary-card">
                <span>Campeones visibles</span>
                <strong><?php echo $totalEnMeta; ?></strong>
            </div>
            <div class="meta-summary-card highlight">
                <span>S+ / S</span>
                <strong><?php echo $tierCounts['S+'] + $tierCounts['S']; ?></strong>
            </div>
        </div>
    </section>

    <section class="meta-toolbar" aria-label="Filtro de rol">
        <div>
            <h2>Filtrar por rol</h2>
            <p>La lista se actualiza al elegir una posicion.</p>
        </div>

        <nav class="meta-role-filter" aria-label="Filtrar tier list por rol">
            <a href="meta.php?vista=tiers&amp;rol=todos&amp;rango=<?php echo $statsRank; ?>"
               class="meta-role-filter-button <?php echo $rolSeleccionado === 'todos' ? 'is-active' : ''; ?>"
               aria-label="Todos los roles"
               title="Todos los roles"
               <?php echo $rolSeleccionado === 'todos' ? 'aria-current="page"' : ''; ?>>
                <span class="meta-role-all-icon" aria-hidden="true"></span>
            </a>

            <?php
            $roleIcons = [
                'top' => 'assets/roles/top.svg',
                'jungla' => 'assets/roles/jungla.svg',
                'mid' => 'assets/roles/mid.svg',
                'adc' => 'assets/roles/adc.svg',
                'support' => 'assets/roles/support.svg'
            ];
            ?>
            <?php foreach ($rolesValidos as $roleValue): ?>
                <?php $roleLabel = $roleLabels[$roleValue]; ?>
                <a href="meta.php?vista=tiers&amp;rol=<?php echo urlencode($roleValue); ?>&amp;rango=<?php echo $statsRank; ?>"
                   class="meta-role-filter-button <?php echo $rolSeleccionado === $roleValue ? 'is-active' : ''; ?>"
                   aria-label="<?php echo htmlspecialchars($roleLabel); ?>"
                   title="<?php echo htmlspecialchars($roleLabel); ?>"
                   <?php echo $rolSeleccionado === $roleValue ? 'aria-current="page"' : ''; ?>>
                    <img src="<?php echo asset_url($roleIcons[$roleValue]); ?>" alt="" width="34" height="34">
                </a>
            <?php endforeach; ?>
        </nav>
        <span class="sr-only" id="metaFilterStatus" role="status" aria-live="polite"></span>
    </section>

    <section class="tier-stats-toolbar" aria-label="Estadisticas de la tier list">
        <div>
            <strong>Win Rate · Pick Rate · Ban Rate</strong>
            <p data-tier-stats-feedback role="status" aria-live="polite">Consultando estadisticas...</p>
        </div>
        <label for="tierStatsRank">Rango
            <select id="tierStatsRank">
                <?php foreach ($statsRanks as $rank => $label): ?>
                    <option value="<?php echo $rank; ?>" <?php echo $statsRank === $rank ? 'selected' : ''; ?>><?php echo $label; ?></option>
                <?php endforeach; ?>
            </select>
        </label>
    </section>

    <?php if (!empty($mensajeExito)): ?>
        <p class="success meta-feedback"><?php echo htmlspecialchars($mensajeExito); ?></p>
    <?php endif; ?>

    <?php if (!empty($mensajeError)): ?>
        <p class="error meta-feedback"><?php echo htmlspecialchars($mensajeError); ?></p>
    <?php endif; ?>

    <?php if ($esAdmin): ?>
    <section class="tier-admin meta-admin-panel">
        <div class="meta-admin-copy">
            <p class="meta-eyebrow">Administracion</p>
            <h2>Gestionar Tier List</h2>
            <p>Elige un campeon y una linea. Puedes asignarlo a cualquier linea, aunque no figure entre los roles de su ficha.</p>
        </div>

        <form action="guardarTier.php" method="POST" class="tier-admin-form">
            <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION['tier_csrf'], ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="rol_actual" value="<?php echo htmlspecialchars($rolSeleccionado); ?>">
            <input type="hidden" name="rango_actual" value="<?php echo $statsRank; ?>">
            <div class="grupo-formulario">
                <label for="campeon_id">Campeon:</label>
                <select id="campeon_id" name="campeon_id" required>
                    <option value="">Selecciona un campeon</option>
                    <?php foreach ($todosCampeones as $campeon): ?>
                        <?php
                            $tierActual = trim((string) ($campeon['tier_actual'] ?? ''));
                            $labelTier = $tierActual !== '' ? ' - actual: ' . $tierActual : ' - sin tier';
                        ?>
                        <option value="<?php echo (int) $campeon['id']; ?>"><?php echo htmlspecialchars($campeon['nombre'] . $labelTier); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="grupo-formulario">
                <label for="tier_admin_role">Linea:</label>
                <select id="tier_admin_role" name="rol" required>
                    <?php foreach ($rolesValidos as $roleValue): ?>
                        <option value="<?php echo $roleValue; ?>" <?php echo ($rolSeleccionado === 'todos' ? 'top' : $rolSeleccionado) === $roleValue ? 'selected' : ''; ?>><?php echo htmlspecialchars($roleLabels[$roleValue]); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="grupo-formulario">
                <label for="tier">Tier:</label>
                <select id="tier" name="tier" required>
                    <?php foreach ($tiers as $tier): ?>
                        <option value="<?php echo htmlspecialchars($tier); ?>"><?php echo htmlspecialchars($tier); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="acciones-formulario">
                <button type="submit" class="btn-guardar">Guardar tier</button>
            </div>
        </form>
    </section>
    <?php endif; ?>

    <?php if ($esAdmin): ?><p class="tier-drag-feedback" data-tier-drag-feedback role="status" aria-live="polite" tabindex="-1">Arrastra una tarjeta a otro tier o usa su selector Mover.</p><?php endif; ?>

    <section class="meta-tier-stack" aria-label="Lista de tiers">
        <?php foreach($tiers as $tier): ?>
        <div class="tier tier-<?php echo str_replace('+', 'plus', strtolower($tier)); ?>" data-tier="<?php echo htmlspecialchars($tier, ENT_QUOTES, 'UTF-8'); ?>">
            <div class="tier-heading">
                <div>
                    <span class="tier-rank"><?php echo htmlspecialchars($tier); ?></span>
                    <h2><?php echo htmlspecialchars($tierDescriptions[$tier]); ?></h2>
                </div>
                <span class="tier-count"><?php echo $tierCounts[$tier]; ?> picks</span>
            </div>

            <div class="tier-grid <?php echo $esAdmin ? 'tier-admin-grid' : 'tier-public-grid'; ?>">
                    <?php foreach ($tiersData[$tier] as $campeon) { ?>
                        <?php $fondoCampeon = obtener_fondo_detalle_campeon($campeon); ?>
                        <?php if ($esAdmin): ?>
                        <div class="tier-card tier-card-admin" data-tier-champion-id="<?php echo (int) $campeon['campeon_id']; ?>" data-tier-role="<?php echo htmlspecialchars($campeon['tier_rol'], ENT_QUOTES, 'UTF-8'); ?>">
                            <button type="button" class="tier-drag-handle" aria-label="Mantener presionado y arrastrar <?php echo htmlspecialchars($campeon['nombre'] . ' ' . $roleLabels[$campeon['tier_rol']], ENT_QUOTES, 'UTF-8'); ?> a otro tier" title="Mantener presionado y arrastrar">Mover ⠿</button>
                            <div class="tier-card-visual">
                                <?php if ($fondoCampeon !== ''): ?><img class="tier-card-cover" src="<?php echo htmlspecialchars($fondoCampeon, ENT_QUOTES, 'UTF-8'); ?>" alt="" loading="lazy" decoding="async" aria-hidden="true"><?php endif; ?>
                                <a class="tier-card-link" href="detalleCampeon.php?id=<?php echo (int) $campeon['campeon_id']; ?>">
                                    <img class="tier-card-portrait" src="<?php echo htmlspecialchars($campeon['imagen'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($campeon['nombre'], ENT_QUOTES, 'UTF-8'); ?>" loading="lazy" decoding="async">
                                    <span class="tier-card-identity">
                                        <span class="tier-card-name"><?php echo htmlspecialchars($campeon['nombre']); ?></span>
                                        <span class="tier-role-badge"><?php echo htmlspecialchars($roleLabels[$campeon['tier_rol']]); ?></span>
                                    </span>
                                </a>
                            </div>
                            <div class="tier-card-stats" aria-label="Estadisticas del campeon">
                                <span class="tier-card-stats-context" data-tier-stats-context>Cargando...</span>
                                <div class="tier-card-stats-values"><span><small>Win Rate</small><strong data-tier-stat="win_rate">—</strong></span><span><small>Pick Rate</small><strong data-tier-stat="pick_rate">—</strong></span><span><small>Ban Rate</small><strong data-tier-stat="ban_rate">—</strong></span></div>
                                <span class="tier-card-stats-note" data-tier-stats-note></span>
                            </div>
                            <form action="guardarTier.php" method="POST" class="tier-card-update">
                                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION['tier_csrf'], ENT_QUOTES, 'UTF-8'); ?>">
                                <input type="hidden" name="campeon_id" value="<?php echo (int) $campeon['campeon_id']; ?>">
                                <input type="hidden" name="rol" value="<?php echo htmlspecialchars($campeon['tier_rol'], ENT_QUOTES, 'UTF-8'); ?>">
                                <input type="hidden" name="rol_actual" value="<?php echo htmlspecialchars($rolSeleccionado); ?>">
                                <input type="hidden" name="rango_actual" value="<?php echo $statsRank; ?>">
                                <label class="sr-only" for="tier-card-<?php echo (int) $campeon['tier_id']; ?>">Mover tier</label>
                                <select id="tier-card-<?php echo (int) $campeon['tier_id']; ?>" name="tier">
                                    <?php foreach ($tiers as $tierOption): ?>
                                        <option value="<?php echo htmlspecialchars($tierOption); ?>" <?php echo $tierOption === $tier ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($tierOption); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit">Mover</button>
                            </form>
                            <form action="eliminarTier.php" method="POST" class="tier-card-remove" onsubmit="return confirm('Eliminar este campeon de <?php echo htmlspecialchars($roleLabels[$campeon['tier_rol']], ENT_QUOTES, 'UTF-8'); ?>?');">
                                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION['tier_csrf'], ENT_QUOTES, 'UTF-8'); ?>">
                                <input type="hidden" name="id" value="<?php echo (int) $campeon['tier_id']; ?>">
                                <input type="hidden" name="rol_actual" value="<?php echo htmlspecialchars($rolSeleccionado, ENT_QUOTES, 'UTF-8'); ?>">
                                <input type="hidden" name="rango_actual" value="<?php echo $statsRank; ?>">
                                <button type="submit" class="btn-eliminar">Quitar</button>
                            </form>
                        </div>
                        <?php else: ?>
                        <a class="tier-public-champion" href="detalleCampeon.php?id=<?php echo (int) $campeon['campeon_id']; ?>" title="Ver <?php echo htmlspecialchars($campeon['nombre']); ?>" data-tier-champion-id="<?php echo (int) $campeon['campeon_id']; ?>" data-tier-role="<?php echo htmlspecialchars($campeon['tier_rol'], ENT_QUOTES, 'UTF-8'); ?>">
                            <div class="tier-card-visual">
                                <?php if ($fondoCampeon !== ''): ?><img class="tier-card-cover" src="<?php echo htmlspecialchars($fondoCampeon, ENT_QUOTES, 'UTF-8'); ?>" alt="" loading="lazy" decoding="async" aria-hidden="true"><?php endif; ?>
                                <img class="tier-card-portrait" src="<?php echo htmlspecialchars($campeon['imagen'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($campeon['nombre'], ENT_QUOTES, 'UTF-8'); ?>" width="42" height="42" loading="lazy" decoding="async">
                                <span class="tier-card-identity">
                                    <span class="tier-card-name"><?php echo htmlspecialchars($campeon['nombre']); ?></span>
                                    <span class="tier-role-badge"><?php echo htmlspecialchars($roleLabels[$campeon['tier_rol']]); ?></span>
                                </span>
                            </div>
                            <div class="tier-card-stats" aria-label="Estadisticas del campeon">
                                <span class="tier-card-stats-context" data-tier-stats-context>Cargando...</span>
                                <div class="tier-card-stats-values"><span><small>Win Rate</small><strong data-tier-stat="win_rate">—</strong></span><span><small>Pick Rate</small><strong data-tier-stat="pick_rate">—</strong></span><span><small>Ban Rate</small><strong data-tier-stat="ban_rate">—</strong></span></div>
                                <span class="tier-card-stats-note" data-tier-stats-note></span>
                            </div>
                        </a>
                        <?php endif; ?>
                    <?php } ?>
            </div>
            <?php if ($tierCounts[$tier] === 0): ?>
                <p class="tier-empty">No hay campeones en este tier para el filtro actual.</p>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </section>
</section>

<script>
(function () {
    const metaPage = document.querySelector('.meta-page');
    if (!metaPage || metaPage.dataset.metaView !== 'tiers') return;
    const roleButtons = Array.from(document.querySelectorAll('.meta-role-filter-button'));
    const filterStatus = document.getElementById('metaFilterStatus');
    const storageKey = 'riftcodexMetaPosition';
    let filterRequest = null;
    let scrollFrame = null;

    function roleFromUrl(url) {
        return new URL(url, window.location.href).searchParams.get('rol') || 'todos';
    }

    function saveMetaPosition() {
        try {
            sessionStorage.setItem(storageKey, JSON.stringify({
                url: window.location.href,
                scrollY: window.scrollY
            }));
        } catch (error) {}
    }

    function restoreSavedPosition() {
        try {
            const saved = JSON.parse(sessionStorage.getItem(storageKey) || 'null');
            if (saved && saved.url === window.location.href && Number.isFinite(saved.scrollY)) {
                requestAnimationFrame(function () {
                    window.scrollTo(0, saved.scrollY);
                });
            }
        } catch (error) {}
    }

    function updateActiveRole(role) {
        roleButtons.forEach(function (button) {
            const isActive = roleFromUrl(button.href) === role;
            button.classList.toggle('is-active', isActive);
            if (isActive) {
                button.setAttribute('aria-current', 'page');
            } else {
                button.removeAttribute('aria-current');
            }
        });

        const adminRoleInput = document.querySelector('.tier-admin-form input[name="rol_actual"]');
        if (adminRoleInput) adminRoleInput.value = role;
        const adminRoleSelect = document.querySelector('.tier-admin-form select[name="rol"]');
        if (adminRoleSelect && role !== 'todos') adminRoleSelect.value = role;
        const statisticsTab = document.querySelector('.meta-view-tabs a');
        if (statisticsTab) {
            const nextUrl = new URL(statisticsTab.href);
            nextUrl.searchParams.set('rol', role === 'todos' ? 'top' : role);
            statisticsTab.href = nextUrl.href;
        }
        const tierTab = document.querySelector('.meta-view-tabs a[href*="vista=tiers"]');
        if (tierTab) {
            const nextUrl = new URL(tierTab.href);
            nextUrl.searchParams.set('rol', role);
            tierTab.href = nextUrl.href;
        }
    }

    async function loadMetaRole(url, pushState, allowNavigationFallback = true) {
        const savedScrollY = window.scrollY;
        const role = roleFromUrl(url);

        if (filterRequest) filterRequest.abort();
        const currentRequest = new AbortController();
        filterRequest = currentRequest;
        metaPage.classList.add('is-filtering');
        filterStatus.textContent = 'Actualizando tier list.';

        try {
            const response = await fetch(url, {
                signal: currentRequest.signal,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });

            if (!response.ok) throw new Error('No se pudo actualizar el filtro.');

            const html = await response.text();
            const nextDocument = new DOMParser().parseFromString(html, 'text/html');
            const nextSummary = nextDocument.querySelector('.meta-summary-grid');
            const nextTierStack = nextDocument.querySelector('.meta-tier-stack');
            const nextChampionSelect = nextDocument.querySelector('.tier-admin-form select[name="campeon_id"]');
            const currentSummary = document.querySelector('.meta-summary-grid');
            const currentTierStack = document.querySelector('.meta-tier-stack');
            const currentChampionSelect = document.querySelector('.tier-admin-form select[name="campeon_id"]');

            if (!nextSummary || !nextTierStack || !currentSummary || !currentTierStack) {
                throw new Error('La respuesta del filtro esta incompleta.');
            }

            currentSummary.replaceWith(nextSummary);
            currentTierStack.replaceWith(nextTierStack);
            if (nextChampionSelect && currentChampionSelect) {
                const selectedChampion = currentChampionSelect.value;
                currentChampionSelect.replaceChildren(...Array.from(nextChampionSelect.options).map(option => option.cloneNode(true)));
                currentChampionSelect.value = selectedChampion;
            }
            updateActiveRole(role);
            document.dispatchEvent(new CustomEvent('meta-tier-content-updated'));

            if (pushState) {
                history.pushState({ metaRole: role }, '', url);
            }

            filterStatus.textContent = 'Tier list actualizada.';
            window.scrollTo(0, savedScrollY);
            saveMetaPosition();
            return true;
        } catch (error) {
            if (error.name === 'AbortError') return false;
            if (allowNavigationFallback) {
                filterStatus.textContent = 'No se pudo actualizar. Recargando la pagina.';
                window.location.assign(url);
                return false;
            }
            filterStatus.textContent = 'No se pudo actualizar la vista. Intentalo de nuevo.';
            throw error;
        } finally {
            if (filterRequest === currentRequest) {
                filterRequest = null;
                metaPage.classList.remove('is-filtering');
            }
        }
    }

    window.refreshMetaTier = function () {
        return loadMetaRole(window.location.href, false, false);
    };

    roleButtons.forEach(function (button) {
        button.addEventListener('click', function (event) {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();

            const targetUrl = button.href;
            if (roleFromUrl(targetUrl) === roleFromUrl(window.location.href)) return;
            loadMetaRole(targetUrl, true);
        });
    });

    window.addEventListener('popstate', function () {
        loadMetaRole(window.location.href, false);
    });

    window.addEventListener('scroll', function () {
        if (scrollFrame !== null) return;
        scrollFrame = requestAnimationFrame(function () {
            scrollFrame = null;
            saveMetaPosition();
        });
    }, { passive: true });

    window.addEventListener('beforeunload', saveMetaPosition);
    if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
    restoreSavedPosition();
})();
</script>
<script src="<?php echo asset_url('js/estadisticas-clasificacion.js'); ?>" defer></script>
<?php if ($esAdmin): ?><script src="<?php echo asset_url('js/arrastre-clasificacion.js'); ?>" defer></script><?php endif; ?>
<?php if ($esAdmin): ?><script src="<?php echo asset_url('js/administrar-clasificacion.js'); ?>" defer></script><?php endif; ?>

<?php $conn->close(); ?>

<?php include 'componentes/pie.php'; ?>
