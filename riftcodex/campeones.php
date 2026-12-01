<?php
include 'conexion.php';
include 'componentes/encabezado.php';
require_once 'servicios/posiciones_imagen_campeon.php';

date_default_timezone_set('America/Panama');
$conn->query("SET time_zone = '-05:00'");

$esAdmin = is_admin();

function tiempo_relativo_es($fechaRaw) {
    $timestamp = strtotime($fechaRaw);
    if (!$timestamp) {
        return 'sin registro';
    }

    $diff = time() - $timestamp;
    if ($diff < 0) {
        $diff = 0;
    }

    if ($diff < 60) {
        return 'hace unos segundos';
    }

    if ($diff < 3600) {
        $minutos = (int) floor($diff / 60);
        return 'hace ' . $minutos . ' minuto' . ($minutos === 1 ? '' : 's');
    }

    if ($diff < 86400) {
        $horas = (int) floor($diff / 3600);
        return 'hace ' . $horas . ' hora' . ($horas === 1 ? '' : 's');
    }

    if ($diff < 2592000) {
        $dias = (int) floor($diff / 86400);
        return 'hace ' . $dias . ' dia' . ($dias === 1 ? '' : 's');
    }

    if ($diff < 31536000) {
        $meses = (int) floor($diff / 2592000);
        return 'hace ' . $meses . ' mes' . ($meses === 1 ? '' : 'es');
    }

    $anios = (int) floor($diff / 31536000);
    return 'hace ' . $anios . ' ano' . ($anios === 1 ? '' : 's');
}

$sql = "
    SELECT
        c.*,
        COALESCE(cc.counters_debiles_count, 0) AS counters_debiles_count,
        COALESCE(cf.counters_fuertes_count, 0) AS counters_fuertes_count,
        COALESCE(ct.revisado, 0) AS revisado
    FROM campeones c
    LEFT JOIN champion_traits ct ON ct.campeon_id = c.id
    LEFT JOIN (
        SELECT campeon_id, COUNT(*) AS counters_debiles_count
        FROM campeon_counters
        GROUP BY campeon_id
    ) cc ON cc.campeon_id = c.id
    LEFT JOIN (
        SELECT campeon_id, COUNT(*) AS counters_fuertes_count
        FROM campeon_fuertes
        GROUP BY campeon_id
    ) cf ON cf.campeon_id = c.id
    ORDER BY c.nombre ASC
";
$resultado = $conn->query($sql);

$campeones = [];
$posicionesImagenes = champion_image_positions_load();
$rolesDisponibles = [
    'top' => 'Top',
    'jungla' => 'Jungla',
    'mid' => 'Mid',
    'adc' => 'ADC',
    'support' => 'Support'
];
$iconosRoles = [
    'top' => 'assets/roles/top.svg',
    'jungla' => 'assets/roles/jungla.svg',
    'mid' => 'assets/roles/mid.svg',
    'adc' => 'assets/roles/adc.svg',
    'support' => 'assets/roles/support.svg'
];
$resumenCounters = [
    'total' => 0,
    'ok' => 0,
    'faltan' => 0,
    'no-tiene' => 0
];
$mensajeExito = isset($_GET['ok']) ? trim($_GET['ok']) : '';
$mensajeError = isset($_GET['error']) ? trim($_GET['error']) : '';
$statsRanks = ['all' => 'All', 'diamond_plus' => 'Diamond+', 'master_plus' => 'Master+', 'challenger_plus' => 'Challenger+', 'super_server' => 'Super Server'];
$statsRank = isset($_GET['rango']) && is_string($_GET['rango']) && isset($statsRanks[$_GET['rango']]) ? $_GET['rango'] : 'all';

if ($resultado) {
    while ($fila = $resultado->fetch_assoc()) {
        $countersDebilesCount = isset($fila['counters_debiles_count']) ? (int) $fila['counters_debiles_count'] : 0;
        $countersFuertesCount = isset($fila['counters_fuertes_count']) ? (int) $fila['counters_fuertes_count'] : 0;

        if ($countersDebilesCount === 0 && $countersFuertesCount === 0) {
            $counterStatus = 'no-tiene';
        } elseif ($countersDebilesCount === 6 && $countersFuertesCount === 6) {
            $counterStatus = 'ok';
        } else {
            $counterStatus = 'faltan';
        }

        $fila['counters_debiles_count'] = $countersDebilesCount;
        $fila['counters_fuertes_count'] = $countersFuertesCount;
        $fila['counter_status'] = $counterStatus;
        $campeones[] = $fila;
        $resumenCounters['total']++;
        $resumenCounters[$counterStatus]++;
    }
}
?>
<link rel="stylesheet" href="<?php echo asset_url('css/estadisticas-tarjetas-campeon.css'); ?>">

<section class="champions-page-head">
    <div>
        <p class="champions-eyebrow">Rift Codex</p>
        <h1 class="titulo">Campeones</h1>
    </div>

    <div class="champions-head-actions">
        <div class="champions-stat">
            <span>Campeones visibles:</span>
            <strong id="contadorCampeones" aria-live="polite"><?php echo $resumenCounters['total']; ?></strong>
        </div>

        <?php if ($esAdmin): ?>
            <div class="champions-stat is-ok">
                <span>Completos</span>
                <strong><?php echo $resumenCounters['ok']; ?></strong>
            </div>
            <div class="champions-stat is-warning">
                <span>Pendientes</span>
                <strong><?php echo $resumenCounters['faltan'] + $resumenCounters['no-tiene']; ?></strong>
            </div>
            <a class="champions-admin-add" href="agregarCampeon.php">Agregar campeon</a>
        <?php endif; ?>
    </div>
</section>

<?php if ($mensajeExito !== ''): ?>
    <p class="success meta-feedback"><?php echo htmlspecialchars($mensajeExito); ?></p>
<?php endif; ?>

<?php if ($mensajeError !== ''): ?>
    <p class="error meta-feedback"><?php echo htmlspecialchars($mensajeError); ?></p>
<?php endif; ?>

<section class="champions-toolbar" aria-label="Filtros de campeones">
    <div class="champions-filter-area">
        <div class="filtro-busqueda">
            <div class="champions-search-field">
                <label for="buscadorCampeones">Buscar campeón</label>
                <input type="search" id="buscadorCampeones" placeholder="Escribe el nombre de un campeón" autocomplete="off">
            </div>

            <?php if ($esAdmin): ?>
            <label for="filtroRevisionCampeones" class="sr-only">Filtrar por estado de revision</label>
            <select id="filtroRevisionCampeones" class="filtro-estado-counters">
                <option value="todos">Todos los campeones</option>
                <option value="revisado">Revisados</option>
                <option value="sin-revisar">Sin revisar</option>
            </select>

            <label for="filtroEstadoCounters" class="sr-only">Filtrar por estado de counters</label>
            <select id="filtroEstadoCounters" class="filtro-estado-counters">
                <option value="todos">Todos los estados</option>
                <option value="ok">Completos (6/6)</option>
                <option value="faltan">Faltan counters</option>
                <option value="no-tiene">Sin counters</option>
            </select>
            <?php endif; ?>
        </div>

        <div class="champion-role-filters" role="group" aria-label="Filtrar campeones por rol">
            <button type="button" class="champion-role-filter is-active" data-role="todos" aria-label="Todos los roles" title="Todos los roles" aria-pressed="true">
                <span class="champion-role-all-icon" aria-hidden="true"></span>
            </button>
            <?php foreach ($rolesDisponibles as $valorRol => $nombreRol): ?>
                <button type="button" class="champion-role-filter" data-role="<?php echo $valorRol; ?>" aria-label="<?php echo htmlspecialchars($nombreRol); ?>" title="<?php echo htmlspecialchars($nombreRol); ?>" aria-pressed="false">
                    <img src="<?php echo asset_url($iconosRoles[$valorRol]); ?>" alt="" width="34" height="34">
                </button>
            <?php endforeach; ?>
        </div>
    </div>

</section>

<section class="champions-statistics-toolbar" aria-label="Estadisticas de las tarjetas">
    <div>
        <strong>Estadisticas · China</strong>
        <p data-champion-stats-feedback role="status" aria-live="polite">Consultando los ultimos datos disponibles...</p>
    </div>
    <label for="championStatsRank">Rango
        <select id="championStatsRank">
            <?php foreach ($statsRanks as $rank => $label): ?>
                <option value="<?php echo $rank; ?>" <?php echo $statsRank === $rank ? 'selected' : ''; ?>><?php echo $label; ?></option>
            <?php endforeach; ?>
        </select>
    </label>
</section>

<section class="seccion-campeones">
    <div class="grid-campeones" id="gridCampeones">
        <?php foreach ($campeones as $fila) { ?>
            <?php
                $idCampeon = (int) $fila['id'];
                $nombreCampeon = htmlspecialchars($fila['nombre'] ?? '', ENT_QUOTES, 'UTF-8');
                $imagenCampeon = htmlspecialchars($fila['imagen'] ?? '', ENT_QUOTES, 'UTF-8');
                $countersDebilesCount = (int) $fila['counters_debiles_count'];
                $countersFuertesCount = (int) $fila['counters_fuertes_count'];
                $counterStatus = $fila['counter_status'];
                $revisionStatus = !empty($fila['revisado']) ? 'revisado' : 'sin-revisar';
                $statusText = $counterStatus === 'ok' ? 'Completo' : ($counterStatus === 'no-tiene' ? 'Sin counters' : 'Pendiente');
                $rolesCampeon = array_values(array_intersect(
                    array_keys($rolesDisponibles),
                    array_filter(array_map('trim', explode(',', strtolower($fila['rol'] ?? ''))))
                ));
                $rolesData = htmlspecialchars(implode(' ', $rolesCampeon), ENT_QUOTES, 'UTF-8');
                $posicionImagen = champion_image_position_get($idCampeon, $posicionesImagenes);
                $estiloPosicionImagen = htmlspecialchars(champion_image_position_style($posicionImagen), ENT_QUOTES, 'UTF-8');
            ?>

            <div class="card-campeon" style="<?php echo $estiloPosicionImagen; ?>" data-champion-id="<?php echo $idCampeon; ?>" data-roles="<?php echo $rolesData; ?>" <?php if ($esAdmin): ?>data-review-status="<?php echo $revisionStatus; ?>" data-counter-status="<?php echo $counterStatus; ?>"<?php endif; ?>>
                <a href="detalleCampeon.php?id=<?php echo $idCampeon; ?>" class="card-link">
                    <span class="champion-image-wrap">
                        <img src="<?php echo $imagenCampeon; ?>" alt="<?php echo $nombreCampeon; ?>" loading="lazy" decoding="async">
                        <?php if ($esAdmin): ?>
                            <span class="champion-status-pill <?php echo $counterStatus; ?>"><?php echo $statusText; ?></span>
                        <?php endif; ?>
                    </span>
                    <span class="champion-card-body">
                        <h3><?php echo $nombreCampeon; ?></h3>
                        <?php if (!empty($rolesCampeon)): ?>
                            <span class="champion-card-roles" aria-label="Roles">
                                <?php foreach ($rolesCampeon as $rolCampeon): ?>
                                    <span class="champion-card-role-icon" data-card-role="<?php echo $rolCampeon; ?>" aria-label="<?php echo htmlspecialchars($rolesDisponibles[$rolCampeon]); ?>" title="<?php echo htmlspecialchars($rolesDisponibles[$rolCampeon]); ?>">
                                        <img src="<?php echo asset_url($iconosRoles[$rolCampeon]); ?>" alt="" width="34" height="34" loading="lazy" decoding="async">
                                    </span>
                                <?php endforeach; ?>
                            </span>
                        <?php endif; ?>
                        <span class="champion-card-stats" aria-label="Estadisticas del campeon">
                            <span class="champion-card-stats-position" data-card-stats-position>Cargando...</span>
                            <span class="champion-card-stats-values">
                                <span><span>Win Rate</span><strong data-card-stat="win_rate">—</strong></span>
                                <span><span>Pick Rate</span><strong data-card-stat="pick_rate">—</strong></span>
                                <span><span>Ban Rate</span><strong data-card-stat="ban_rate">—</strong></span>
                            </span>
                            <span class="champion-card-stats-note" data-card-stats-note></span>
                        </span>
                        <span class="champion-card-cta">Ver detalles</span>
                    </span>
                </a>

                <?php if ($esAdmin): ?>
                <div class="champion-counters-check <?php echo $counterStatus; ?>">
                    <span class="check-label">Counters</span>
                    <span class="check-values">Debiles: <?php echo $countersDebilesCount; ?>/6 | Fuertes: <?php echo $countersFuertesCount; ?>/6</span>
                    <span class="check-status"><?php echo $statusText; ?></span>
                </div>

                <p class="champion-update-meta">
                    <?php if (!empty($fila['actualizado_en'])): ?>
                        Ultima actualizacion: <?php echo tiempo_relativo_es($fila['actualizado_en']); ?>
                        <br>
                        <small><?php echo date('d/m/Y H:i', strtotime($fila['actualizado_en'])); ?></small>
                    <?php else: ?>
                        Ultima actualizacion: sin registro
                    <?php endif; ?>
                </p>

                <div class="acciones-card">
                    <a href="editarCampeon.php?id=<?php echo $idCampeon; ?>" class="btn-editar">Editar</a>
                    <a
                        href="eliminarCampeon.php?id=<?php echo $idCampeon; ?>"
                        class="btn-eliminar"
                        onclick="return confirm('Seguro que deseas eliminar este campeon?')"
                    >
                        Eliminar
                    </a>
                </div>
                <?php endif; ?>
            </div>
        <?php } ?>
    </div>
    <p class="sin-resultados" id="mensajeSinResultados">No se encontraron campeones que coincidan.</p>
</section>

<script>
    const buscador = document.getElementById('buscadorCampeones');
    const filtroEstadoCounters = document.getElementById('filtroEstadoCounters');
    const filtroRevisionCampeones = document.getElementById('filtroRevisionCampeones');
    const mensajeSinResultados = document.getElementById('mensajeSinResultados');
    const contadorCampeones = document.getElementById('contadorCampeones');
    const filtrosRol = document.querySelectorAll('.champion-role-filter');
    const claveEstadoCampeones = 'riftcodexChampionsReturnState';
    let rolSeleccionado = 'todos';

    function seleccionarFiltroRol(rol) {
        rolSeleccionado = rol || 'todos';
        filtrosRol.forEach(opcion => {
            const activo = opcion.dataset.role === rolSeleccionado;
            opcion.classList.toggle('is-active', activo);
            opcion.setAttribute('aria-pressed', activo ? 'true' : 'false');
        });
        document.dispatchEvent(new CustomEvent('champion-role-change', {detail: {role: rolSeleccionado}}));
    }

    function guardarEstadoCampeones() {
        try {
            sessionStorage.setItem(claveEstadoCampeones, JSON.stringify({
                scrollY: window.scrollY,
                busqueda: buscador ? buscador.value : '',
                estado: filtroEstadoCounters ? filtroEstadoCounters.value : 'todos',
                revision: filtroRevisionCampeones ? filtroRevisionCampeones.value : 'todos',
                rol: rolSeleccionado,
                rango: document.getElementById('championStatsRank').value
            }));
        } catch (error) {
            // La navegacion sigue funcionando aunque el navegador bloquee sessionStorage.
        }
    }

    function restaurarEstadoCampeones() {
        const esRetornoEdicion = new URLSearchParams(window.location.search).get('retorno') === 'edicion';
        if (!esRetornoEdicion) return false;

        const mostrarPagina = () => {
            document.documentElement.classList.remove('champions-restoring-position');
        };

        try {
            const estadoGuardado = sessionStorage.getItem(claveEstadoCampeones);
            sessionStorage.removeItem(claveEstadoCampeones);
            if (!estadoGuardado) {
                mostrarPagina();
                return false;
            }

            const estado = JSON.parse(estadoGuardado);
            if (buscador) buscador.value = estado.busqueda || '';
            if (filtroEstadoCounters) filtroEstadoCounters.value = estado.estado || 'todos';
            if (filtroRevisionCampeones) filtroRevisionCampeones.value = estado.revision || 'todos';
            const statsRankSelect = document.getElementById('championStatsRank');
            if (Array.from(statsRankSelect.options).some(option => option.value === estado.rango)) statsRankSelect.value = estado.rango;
            seleccionarFiltroRol(estado.rol || 'todos');
            filtrarCampeones();

            requestAnimationFrame(() => {
                window.scrollTo({ top: Number(estado.scrollY) || 0, behavior: 'auto' });
                requestAnimationFrame(() => {
                    mostrarPagina();
                });
            });
            return true;
        } catch (error) {
            mostrarPagina();
            return false;
        }
    }

    function filtrarCampeones() {
        const texto = buscador.value.toLowerCase().trim();
        const estadoSeleccionado = filtroEstadoCounters ? filtroEstadoCounters.value : 'todos';
        const revisionSeleccionada = filtroRevisionCampeones ? filtroRevisionCampeones.value : 'todos';
        const cartas = document.querySelectorAll('.card-campeon');
        let encontrados = 0;

        cartas.forEach(carta => {
            const nombre = carta.querySelector('h3').textContent.toLowerCase();
            const estadoCarta = carta.dataset.counterStatus || '';
            const revisionCarta = carta.dataset.reviewStatus || 'sin-revisar';
            const rolesCarta = (carta.dataset.roles || '').split(' ').filter(Boolean);
            const coincideTexto = nombre.includes(texto) || texto === '';
            const coincideEstado = !filtroEstadoCounters || estadoSeleccionado === 'todos' || estadoCarta === estadoSeleccionado;
            const coincideRevision = revisionSeleccionada === 'todos' || revisionCarta === revisionSeleccionada;
            const coincideRol = rolSeleccionado === 'todos' || rolesCarta.includes(rolSeleccionado);
            const visible = coincideTexto && coincideEstado && coincideRevision && coincideRol;

            carta.style.display = visible ? 'block' : 'none';
            if (visible) encontrados++;
        });

        mensajeSinResultados.style.display = encontrados === 0 ? 'block' : 'none';
        if (contadorCampeones) {
            contadorCampeones.textContent = encontrados;
        }
    }

    if (buscador) {
        buscador.addEventListener('input', filtrarCampeones);
        if (filtroEstadoCounters) {
            filtroEstadoCounters.addEventListener('change', filtrarCampeones);
        }
        if (filtroRevisionCampeones) {
            filtroRevisionCampeones.addEventListener('change', filtrarCampeones);
        }

        filtrosRol.forEach(filtro => {
            filtro.addEventListener('click', () => {
                seleccionarFiltroRol(filtro.dataset.role || 'todos');
                filtrarCampeones();
            });
        });

        document.querySelectorAll('.acciones-card .btn-editar').forEach(enlaceEditar => {
            enlaceEditar.addEventListener('click', guardarEstadoCampeones);
        });

        if (!restaurarEstadoCampeones()) {
            filtrarCampeones();
        }
    }
</script>
<script src="<?php echo asset_url('js/estadisticas-tarjetas-campeon.js'); ?>" defer></script>

<?php include 'componentes/pie.php'; ?>
