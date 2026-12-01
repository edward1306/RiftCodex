<?php
require_once __DIR__ . '/servicios/sesion.php';
include 'conexion.php';

$campeones = $conn->query("SELECT id, nombre, COALESCE(NULLIF(imagen_icono, ''), imagen) AS imagen FROM campeones ORDER BY nombre ASC");

$aliados = [];
$enemigos = [];
$repetidos = [];
$mensajeExito = "";
$mensajeError = "";

$isAjax = isset($_POST['ajax']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isAjax) {
    if (isset($_POST['aliados'])) {
        $aliados = array_slice($_POST['aliados'], 0, 5);
    }
    if (isset($_POST['enemigos'])) {
        $enemigos = array_slice($_POST['enemigos'], 0, 5);
    }
    $repetidos = array_intersect($aliados, $enemigos);

    if (isset($_POST['guardar_match'])) {
        if (!isset($_SESSION['user_id'])) {
            $mensajeError = "Debes iniciar sesion para guardar el resultado.";
        } else {
            $resultado = isset($_POST['resultado']) ? trim($_POST['resultado']) : '';
            $miCampeon = isset($_POST['mi_campeon']) ? (int) $_POST['mi_campeon'] : 0;

            $aliados = array_values(array_unique(array_map('intval', $aliados)));
            $enemigos = array_values(array_unique(array_map('intval', $enemigos)));
            $repetidos = array_intersect($aliados, $enemigos);

            if (!in_array($resultado, ['ganaste', 'perdiste'], true)) {
                $mensajeError = "Selecciona si ganaste o perdiste.";
            } elseif (count($aliados) !== 5 || count($enemigos) !== 5) {
                $mensajeError = "Debes seleccionar exactamente 5 aliados y 5 enemigos.";
            } elseif (!empty($repetidos)) {
                $mensajeError = "No puedes repetir el mismo campeon en aliados y enemigos.";
            } elseif (!in_array($miCampeon, $aliados, true)) {
                $mensajeError = "Tu campeon elegido debe estar dentro de aliados.";
            } else {
                $userId = (int) $_SESSION['user_id'];

                $conn->begin_transaction();
                try {
                    $stmtMatch = $conn->prepare("INSERT INTO historial_matchups (user_id, mi_campeon_id, resultado) VALUES (?, ?, ?)");
                    $stmtMatch->bind_param("iis", $userId, $miCampeon, $resultado);
                    $stmtMatch->execute();
                    $matchupId = $conn->insert_id;
                    $stmtMatch->close();

                    $stmtPick = $conn->prepare("INSERT INTO historial_matchup_campeones (matchup_id, campeon_id, team, is_self) VALUES (?, ?, ?, ?)");

                    foreach ($aliados as $idAliado) {
                        $team = 'aliado';
                        $isSelf = ($idAliado === $miCampeon) ? 1 : 0;
                        $stmtPick->bind_param("iisi", $matchupId, $idAliado, $team, $isSelf);
                        $stmtPick->execute();
                    }

                    foreach ($enemigos as $idEnemigo) {
                        $team = 'enemigo';
                        $isSelf = 0;
                        $stmtPick->bind_param("iisi", $matchupId, $idEnemigo, $team, $isSelf);
                        $stmtPick->execute();
                    }

                    $stmtPick->close();
                    $conn->commit();
                    $mensajeExito = "Resultado guardado correctamente.";
                    $aliados = [];
                    $enemigos = [];
                    $repetidos = [];
                } catch (Exception $e) {
                    $conn->rollback();
                    $mensajeError = "No se pudo guardar el resultado. Revisa que las tablas de historial existan.";
                }
            }
        }
    }
}

if ($isAjax) {
    if (isset($_POST['aliados'])) {
        $aliados = array_slice($_POST['aliados'], 0, 5);
    }
    if (isset($_POST['enemigos'])) {
        $enemigos = array_slice($_POST['enemigos'], 0, 5);
    }
    $repetidos = array_intersect($aliados, $enemigos);
    ob_start();
    include 'componentes/resultados_enfrentamiento.php';
    echo ob_get_clean();
    exit;
}
?>

<?php include 'componentes/encabezado.php'; ?>

<section class="matchup-section">
    <div class="matchup-container">
        <div class="matchup-hero">
            <div>
                <p class="matchup-eyebrow">Analisis 5v5</p>
                <h2>Match Up</h2>
                <p>Elige tu posición para ver recomendaciones de baneo basadas en la tier list, el Win Rate y tus derrotas. Compara los equipos y registra el resultado de tus partidas.</p>
            </div>
        </div>

        <?php if (!empty($mensajeExito)): ?>
            <p class="success"><?php echo htmlspecialchars($mensajeExito); ?></p>
        <?php endif; ?>
        <?php if (!empty($mensajeError)): ?>
            <p class="error"><?php echo htmlspecialchars($mensajeError); ?></p>
        <?php endif; ?>

        <form id="matchupForm" method="POST" action="enfrentamientos.php" class="matchup-draft-form">
            <section class="matchup-role-assistant" aria-labelledby="matchupRoleTitle">
                <div class="matchup-role-toolbar">
                    <div class="matchup-role-copy">
                        <span>Tu posición</span>
                        <strong id="matchupRoleTitle">¿Que vas a jugar?</strong>
                        <small class="matchup-role-hint">Elige tu línea para ver a quién conviene banear.</small>
                    </div>

                    <div class="matchup-role-buttons" role="group" aria-label="Selecciona tu posicion">
                        <button type="button" class="matchup-role-button" data-role="top" aria-pressed="false"><img class="matchup-role-icon" src="<?php echo asset_url('assets/roles/top.svg'); ?>" alt="" width="34" height="34"><span>Top</span></button>
                        <button type="button" class="matchup-role-button" data-role="jungla" aria-pressed="false"><img class="matchup-role-icon" src="<?php echo asset_url('assets/roles/jungla.svg'); ?>" alt="" width="34" height="34"><span>JG</span></button>
                        <button type="button" class="matchup-role-button" data-role="mid" aria-pressed="false"><img class="matchup-role-icon" src="<?php echo asset_url('assets/roles/mid.svg'); ?>" alt="" width="34" height="34"><span>Mid</span></button>
                        <button type="button" class="matchup-role-button" data-role="adc" aria-pressed="false"><img class="matchup-role-icon" src="<?php echo asset_url('assets/roles/adc.svg'); ?>" alt="" width="34" height="34"><span>ADC</span></button>
                        <button type="button" class="matchup-role-button" data-role="support" aria-pressed="false"><img class="matchup-role-icon" src="<?php echo asset_url('assets/roles/support.svg'); ?>" alt="" width="34" height="34"><span>Supp</span></button>
                    </div>
                </div>

                <div class="matchup-ban-panel" id="matchupBanPanel" hidden aria-live="polite">
                    <div class="matchup-ban-heading">
                        <div>
                            <span>Recomendacion para <strong id="matchupSelectedRoleLabel"></strong></span>
                            <h3>Considera banear</h3>
                        </div>
                        <span class="matchup-ban-status" id="matchupBanStatus">Cargando...</span>
                    </div>
                    <div class="matchup-ban-groups" id="matchupBanGroups"></div>
                </div>
            </section>

            <div class="matchup-draft-analysis-layout">
            <div class="matchup-draft-grid">
                <div class="equipo equipo-aliados">
                    <div class="matchup-team-head">
                        <div>
                            <span class="matchup-team-label">Tu equipo</span>
                            <h3>Aliados</h3>
                        </div>
                        <span class="matchup-slot-counter" id="aliadosCounter">0/5</span>
                    </div>
                    <div id="selectedAliados" class="selected-champions-row"><span class="selected-placeholder">Ningun aliado seleccionado</span></div>
                    <input type="text" id="searchAliados" class="matchup-search" placeholder="Buscar aliado..." oninput="filterChampionList('aliados')">
                    <div class="checkboxes-container matchup-pick-list">
                        <?php
                        $campeones->data_seek(0);
                        while ($campeon = $campeones->fetch_assoc()) {
                            $nombre = htmlspecialchars($campeon['nombre'], ENT_QUOTES, 'UTF-8');
                            $dataNombre = strtolower($nombre);
                            $campeonId = (int) $campeon['id'];
                            $imagen = htmlspecialchars($campeon['imagen'] ?? '', ENT_QUOTES, 'UTF-8');
                            $checked = in_array($campeonId, array_map('intval', $aliados), true) ? 'checked' : '';
                            echo '<div class="champion-option" data-group="aliados" data-name="' . $dataNombre . '" data-champion-id="' . $campeonId . '">';
                            echo '<label class="checkbox-label matchup-pick-option" data-group="aliados" data-name="' . $dataNombre . '"><input type="checkbox" name="aliados[]" value="' . $campeonId . '" ' . $checked . ' onchange="onChampionCheckboxChange(this, \'aliados\')"><span class="pick-avatar" style="background-image:url(\'' . $imagen . '\')"></span><span class="champion-name">' . $nombre . '</span></label>';
                            echo '</div>';
                        }
                        ?>
                    </div>
                </div>

                <div class="equipo equipo-enemigos">
                    <div class="matchup-team-head">
                        <div>
                            <span class="matchup-team-label">Rival</span>
                            <h3>Enemigos</h3>
                        </div>
                        <span class="matchup-slot-counter" id="enemigosCounter">0/5</span>
                    </div>
                    <div id="selectedEnemigos" class="selected-champions-row"><span class="selected-placeholder">Ningun enemigo seleccionado</span></div>
                    <input type="text" id="searchEnemigos" class="matchup-search" placeholder="Buscar enemigo..." oninput="filterChampionList('enemigos')">
                    <div class="checkboxes-container matchup-pick-list">
                        <?php
                        $campeones->data_seek(0);
                        while ($campeon = $campeones->fetch_assoc()) {
                            $nombre = htmlspecialchars($campeon['nombre'], ENT_QUOTES, 'UTF-8');
                            $dataNombre = strtolower($nombre);
                            $campeonId = (int) $campeon['id'];
                            $imagen = htmlspecialchars($campeon['imagen'] ?? '', ENT_QUOTES, 'UTF-8');
                            $checked = in_array($campeonId, array_map('intval', $enemigos), true) ? 'checked' : '';
                            echo '<div class="champion-option" data-group="enemigos" data-name="' . $dataNombre . '" data-champion-id="' . $campeonId . '">';
                            echo '<label class="checkbox-label matchup-pick-option" data-group="enemigos" data-name="' . $dataNombre . '"><input type="checkbox" name="enemigos[]" value="' . $campeonId . '" ' . $checked . ' onchange="onChampionCheckboxChange(this, \'enemigos\')"><span class="pick-avatar" style="background-image:url(\'' . $imagen . '\')"></span><span class="champion-name">' . $nombre . '</span></label>';
                            echo '</div>';
                        }
                        ?>
                    </div>
                </div>
            </div>

            <aside id="matchupSelectionInsights" class="matchup-selection-insights" hidden aria-live="polite"></aside>
            </div>

            <input type="hidden" name="guardar_match" value="1">
            <input type="hidden" name="resultado" id="resultadoInput" value="">

            <p id="duplicateAlert" class="matchup-duplicate-alert" role="alert" aria-live="polite" style="display:none;"></p>

            <div class="matchup-save-panel">
                <div class="grupo-formulario matchup-self-select">
                    <label for="miCampeonSelect">Tu campeon elegido</label>
                    <select id="miCampeonSelect" name="mi_campeon" class="matchup-search"></select>
                </div>

                <div class="matchup-result-actions">
                    <button type="button" id="btnGanaste" class="btn matchup-win-btn" onclick="submitResultado('ganaste')" disabled>Ganaste</button>
                    <button type="button" id="btnPerdiste" class="btn-cancelar matchup-loss-btn" onclick="submitResultado('perdiste')" disabled>Perdiste</button>
                </div>

                <section class="matchup-champion-builds" id="matchupChampionBuilds" hidden aria-live="polite">
                    <div class="matchup-build-heading">
                        <span>Builds de <strong id="matchupBuildChampionName"></strong></span>
                        <small id="matchupBuildStatus"></small>
                    </div>
                    <div class="matchup-build-list" id="matchupBuildList"></div>
                </section>
            </div>
        </form>

        <div id="resultadosContainer">
            <?php if (!empty($aliados) || !empty($enemigos)): ?>
            <div class="resultados">
                <?php include 'componentes/resultados_enfrentamiento.php'; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<script>
const matchupRoleButtons = Array.from(document.querySelectorAll('.matchup-role-button'));
const matchupBanPanel = document.getElementById('matchupBanPanel');
const matchupBanGroups = document.getElementById('matchupBanGroups');
const matchupBanStatus = document.getElementById('matchupBanStatus');
const matchupSelectedRoleLabel = document.getElementById('matchupSelectedRoleLabel');
let matchupRecommendationRequest = null;

function escapeMatchupText(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function renderBanChampion(champion, detail) {
    const image = escapeMatchupText(champion.imagen || 'assets/logo.webp');
    const name = escapeMatchupText(champion.nombre || 'Campeon');
    const safeDetail = escapeMatchupText(detail);

    return `
        <a class="matchup-ban-champion" href="detalleCampeon.php?id=${Number(champion.id) || 0}">
            <img src="${image}" alt="" width="44" height="44" loading="lazy" decoding="async">
            <span><strong>${name}</strong>${detail ? `<small>${safeDetail}</small>` : ''}</span>
        </a>
    `;
}

function renderBanGroup(title, modifier, champions, emptyMessage, detailBuilder, maximum) {
    const content = champions.length
        ? champions.map(champion => renderBanChampion(champion, detailBuilder(champion))).join('')
        : `<p class="matchup-ban-empty">${escapeMatchupText(emptyMessage)}</p>`;

    return `
        <section class="matchup-ban-group ${modifier}">
            <div class="matchup-ban-group-title"><span>${escapeMatchupText(title)}</span><strong>${champions.length}/${maximum}</strong></div>
            <div class="matchup-ban-list">${content}</div>
        </section>
    `;
}

function renderMatchupRecommendations(data) {
    const lossesEmpty = data.authenticated
        ? 'Aun no tienes derrotas registradas contra este rol.'
        : 'Inicia sesion para consultar tus derrotas personales.';

    matchupBanGroups.innerHTML =
        renderBanGroup(
            'Tus amenazas frecuentes',
            'is-history',
            data.perdidas || [],
            lossesEmpty,
            champion => `${champion.derrotas} ${champion.derrotas === 1 ? 'derrota' : 'derrotas'}`,
            3
        ) +
        renderBanGroup(
            'Prioridad para banear',
            'is-meta',
            data.meta || [],
            'No hay recomendaciones de tier ni de Win Rate para esta linea.',
            () => '',
            6
        );

    if (data.stats_warning) {
        matchupBanGroups.insertAdjacentHTML('beforeend', `<p class="matchup-ban-warning">${escapeMatchupText(data.stats_warning)}</p>`);
    }
    if (data.tier_warning) {
        matchupBanGroups.insertAdjacentHTML('beforeend', `<p class="matchup-ban-warning">${escapeMatchupText(data.tier_warning)}</p>`);
    }
    matchupBanStatus.textContent = `${(data.perdidas || []).length + (data.meta || []).length} opciones`;
}

async function selectMatchupRole(button) {
    const role = button.dataset.role;
    const roleLabel = button.querySelector('span:last-child').textContent.trim();

    matchupRoleButtons.forEach(item => {
        const selected = item === button;
        item.classList.toggle('is-selected', selected);
        item.setAttribute('aria-pressed', selected ? 'true' : 'false');
    });

    matchupSelectedRoleLabel.textContent = roleLabel;
    matchupBanPanel.hidden = false;
    matchupBanPanel.classList.add('is-loading');
    matchupBanStatus.textContent = 'Cargando...';
    matchupBanGroups.innerHTML = '<p class="matchup-ban-loading">Buscando recomendaciones...</p>';

    if (matchupRecommendationRequest) matchupRecommendationRequest.abort();
    matchupRecommendationRequest = new AbortController();

    try {
        const response = await fetch(`recomendacionesEnfrentamiento.php?rol=${encodeURIComponent(role)}`, {
            signal: matchupRecommendationRequest.signal,
            headers: { 'Accept': 'application/json' }
        });
        const data = await response.json();

        if (!response.ok || !data.ok) {
            throw new Error(data.message || 'No se pudieron cargar las recomendaciones.');
        }

        renderMatchupRecommendations(data);
    } catch (error) {
        if (error.name === 'AbortError') return;
        matchupBanStatus.textContent = 'No disponible';
        matchupBanGroups.innerHTML = `<p class="matchup-ban-error">${escapeMatchupText(error.message)}</p>`;
    } finally {
        matchupBanPanel.classList.remove('is-loading');
    }
}

matchupRoleButtons.forEach(button => {
    button.addEventListener('click', () => selectMatchupRole(button));
});

function updateMatchup() {
    const formData = new FormData(document.getElementById('matchupForm'));
    formData.append('ajax', '1');

    fetch('enfrentamientos.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(data => {
        renderMatchupResults(data);
    })
    .catch(error => console.error('Error:', error));
}

function setSelectionInsights(insights) {
    const panel = document.getElementById('matchupSelectionInsights');
    if (!panel) return;

    panel.replaceChildren();
    if (insights) {
        panel.appendChild(insights);
        panel.hidden = false;
        return;
    }

    if (!matchupDesktopLayout.matches) {
        panel.hidden = true;
        return;
    }

    panel.innerHTML = `
        <div class="matchup-insights matchup-insights-placeholder">
            <div class="matchup-placeholder-heading">
                <h4>Lectura rapida</h4>
                <span>Esperando seleccion</span>
            </div>
            <div class="matchup-placeholder-grid">
                <article>
                    <span>Paso inicial</span>
                    <h5>Arma las composiciones</h5>
                    <p>Selecciona al menos un aliado o enemigo para comenzar el analisis.</p>
                </article>
                <article>
                    <span>Lectura rapida</span>
                    <h5>Oportunidades y amenazas</h5>
                    <p>Aqui veras oportunidades contra el equipo rival y amenazas para tus aliados.</p>
                </article>
                <article class="is-full">
                    <span>Etiquetas y habilidades</span>
                    <h5>Perfil tactico de composicion</h5>
                    <p>Se compararan control, movilidad, antimovilidad y otras caracteristicas de los campeones elegidos.</p>
                </article>
            </div>
        </div>
    `;
    panel.hidden = false;
}

function renderMatchupResults(markup) {
    const resultsContainer = document.getElementById('resultadosContainer');
    setSelectionInsights(null);
    resultsContainer.innerHTML = markup ? `<div class="resultados">${markup}</div>` : '';
    syncMatchupInsightsPlacement();
}

const matchupDesktopLayout = window.matchMedia('(min-width: 1201px)');

function syncMatchupInsightsPlacement() {
    const resultsContainer = document.getElementById('resultadosContainer');
    const panel = document.getElementById('matchupSelectionInsights');
    if (!resultsContainer || !panel) return;

    if (matchupDesktopLayout.matches) {
        const insights = resultsContainer.querySelector('.matchup-insights');
        if (insights) setSelectionInsights(insights);
        if (!insights && !panel.querySelector('.matchup-insights')) setSelectionInsights(null);

        const results = resultsContainer.querySelector('.resultados');
        if (results && !results.children.length) resultsContainer.replaceChildren();
        return;
    }

    const insights = panel.querySelector('.matchup-insights:not(.matchup-insights-placeholder)');
    if (insights) {
        let results = resultsContainer.querySelector('.resultados');
        if (!results) {
            results = document.createElement('div');
            results.className = 'resultados';
            resultsContainer.appendChild(results);
        }
        results.prepend(insights);
    }

    if (!panel.querySelector('.matchup-insights')) {
        setSelectionInsights(null);
    }
}

matchupDesktopLayout.addEventListener('change', syncMatchupInsightsPlacement);

function limitCheckboxes(group, max) {
    const checkboxes = document.querySelectorAll(`input[name="${group}[]"]:checked`);
    if (checkboxes.length > max) {
        checkboxes[checkboxes.length - 1].checked = false;
    }
}

function getCheckedValues(group) {
    const checked = document.querySelectorAll(`input[name="${group}[]"]:checked`);
    return Array.from(checked).map(item => item.value);
}

function getChampionNameByValue(value) {
    const input = document.querySelector(`input[name="aliados[]"][value="${value}"]`) || document.querySelector(`input[name="enemigos[]"][value="${value}"]`);
    if (!input) return `Campeon ${value}`;

    const nameSpan = input.closest('label').querySelector('.champion-name');
    return nameSpan ? nameSpan.textContent.trim() : `Campeon ${value}`;
}

function getDuplicateIds() {
    const aliadosValues = getCheckedValues('aliados');
    const enemigosValues = getCheckedValues('enemigos');
    return aliadosValues.filter(value => enemigosValues.includes(value));
}

function renderDuplicateAlert() {
    const duplicateAlert = document.getElementById('duplicateAlert');
    const duplicateIds = getDuplicateIds();

    document.querySelectorAll('.checkbox-label.duplicate-pick').forEach(label => {
        label.classList.remove('duplicate-pick');
    });

    if (duplicateIds.length === 0) {
        duplicateAlert.style.display = 'none';
        duplicateAlert.textContent = '';
        return;
    }

    duplicateIds.forEach(value => {
        const labels = document.querySelectorAll(`input[value="${value}"]`);
        labels.forEach(input => {
            const label = input.closest('label');
            if (label && label.classList.contains('checkbox-label')) {
                label.classList.add('duplicate-pick');
            }
        });
    });

    const names = duplicateIds.map(getChampionNameByValue);
    duplicateAlert.textContent = `Hay picks repetidos entre aliados y enemigos: ${names.join(', ')}.`;
    duplicateAlert.style.display = 'block';
}

function enforceNoDuplicatePick(checkbox, group) {
    if (!checkbox.checked) return;

    const oppositeGroup = group === 'aliados' ? 'enemigos' : 'aliados';
    const oppositeCheckbox = document.querySelector(`input[name="${oppositeGroup}[]"][value="${checkbox.value}"]:checked`);
    if (!oppositeCheckbox) return;

    checkbox.checked = false;
    const championName = getChampionNameByValue(checkbox.value);
    const duplicateAlert = document.getElementById('duplicateAlert');
    duplicateAlert.textContent = `${championName} ya esta seleccionado en ${oppositeGroup}.`;
    duplicateAlert.style.display = 'block';
}

function updateSlotCounters() {
    const aliadosCount = document.querySelectorAll('input[name="aliados[]"]:checked').length;
    const enemigosCount = document.querySelectorAll('input[name="enemigos[]"]:checked').length;

    document.getElementById('aliadosCounter').textContent = `${aliadosCount}/5`;
    document.getElementById('enemigosCounter').textContent = `${enemigosCount}/5`;
}

function updateActionButtonsState() {
    const miCampeonSelect = document.getElementById('miCampeonSelect');
    const aliadosCount = document.querySelectorAll('input[name="aliados[]"]:checked').length;
    const enemigosCount = document.querySelectorAll('input[name="enemigos[]"]:checked').length;
    const hasDuplicates = getDuplicateIds().length > 0;
    const formReady = aliadosCount === 5 && enemigosCount === 5 && !!miCampeonSelect.value && !hasDuplicates;

    document.getElementById('btnGanaste').disabled = !formReady;
    document.getElementById('btnPerdiste').disabled = !formReady;
}

function refreshMatchupUiState() {
    updateSlotCounters();
    renderDuplicateAlert();
    updateActionButtonsState();
}

function onChampionCheckboxChange(checkbox, group) {
    limitCheckboxes(group, 5);

    if (checkbox.checked) {
        clearSearchForGroup(group);
    }

    enforceNoDuplicatePick(checkbox, group);

    if (group === 'aliados') {
        updateSelfChampionSelect();
    }

    updateSelectedRow('aliados');
    updateSelectedRow('enemigos');
    refreshMatchupUiState();
    updateMatchup();
}

function filterChampionList(group) {
    const searchId = group === 'aliados' ? 'searchAliados' : 'searchEnemigos';
    const query = document.getElementById(searchId).value.toLowerCase().trim();
    const options = document.querySelectorAll(`.champion-option[data-group="${group}"]`);

    options.forEach(option => {
        const name = option.getAttribute('data-name');
        option.style.display = name.includes(query) ? '' : 'none';
    });
}

function clearSearchForGroup(group) {
    const searchId = group === 'aliados' ? 'searchAliados' : 'searchEnemigos';
    const searchInput = document.getElementById(searchId);
    if (!searchInput || searchInput.value.trim() === '') return;

    searchInput.value = '';
    filterChampionList(group);
}

function updateSelfChampionSelect() {
    const select = document.getElementById('miCampeonSelect');
    const previousValue = select.value;
    const aliadosSeleccionados = document.querySelectorAll('input[name="aliados[]"]:checked');

    select.innerHTML = '';

    if (aliadosSeleccionados.length === 0) {
        const option = document.createElement('option');
        option.value = '';
        option.textContent = 'Primero selecciona un aliado';
        select.appendChild(option);
        if (typeof window.loadMatchupChampionBuilds === 'function') {
            window.loadMatchupChampionBuilds('');
        }
        return;
    }

    aliadosSeleccionados.forEach((checkbox, index) => {
        const option = document.createElement('option');
        option.value = checkbox.value;
        const nameSpan = checkbox.closest('label').querySelector('.champion-name');
        option.textContent = nameSpan ? nameSpan.textContent : `Campeon ${checkbox.value}`;
        if (checkbox.value === previousValue || (!previousValue && index === 0)) {
            option.selected = true;
        }
        select.appendChild(option);
    });

    updateActionButtonsState();
    if (typeof window.loadMatchupChampionBuilds === 'function') {
        window.loadMatchupChampionBuilds(select.value);
    }
}

function submitResultado(resultado) {
    const miCampeonSelect = document.getElementById('miCampeonSelect');
    const aliadosSeleccionados = document.querySelectorAll('input[name="aliados[]"]:checked').length;
    const enemigosSeleccionados = document.querySelectorAll('input[name="enemigos[]"]:checked').length;

    if (aliadosSeleccionados !== 5 || enemigosSeleccionados !== 5) {
        alert('Debes seleccionar exactamente 5 aliados y 5 enemigos antes de guardar.');
        return;
    }

    if (!miCampeonSelect.value) {
        alert('Selecciona tu campeon antes de guardar.');
        return;
    }

    document.getElementById('resultadoInput').value = resultado;
    document.getElementById('matchupForm').submit();
}

function updateSelectedRow(group) {
    const containerId = group === 'aliados' ? 'selectedAliados' : 'selectedEnemigos';
    const container = document.getElementById(containerId);
    const checked = Array.from(document.querySelectorAll(`input[name="${group}[]"]:checked`));

    container.innerHTML = '';

    if (checked.length === 0) {
        const placeholder = document.createElement('span');
        placeholder.className = 'selected-placeholder';
        placeholder.textContent = group === 'aliados' ? 'Ningun aliado seleccionado' : 'Ningun enemigo seleccionado';
        container.appendChild(placeholder);
        return;
    }

    checked.sort((a, b) => {
        const nameAElement = a.closest('label').querySelector('.champion-name');
        const nameBElement = b.closest('label').querySelector('.champion-name');
        const nameA = nameAElement ? nameAElement.textContent : a.value;
        const nameB = nameBElement ? nameBElement.textContent : b.value;
        return nameA.localeCompare(nameB, 'es');
    });

    checked.forEach(checkbox => {
        const nameSpan = checkbox.closest('label').querySelector('.champion-name');
        const championName = nameSpan ? nameSpan.textContent : checkbox.value;

        const tag = document.createElement('span');
        tag.className = 'selected-champion-tag';
        tag.textContent = championName;
        tag.title = 'Haz clic para deseleccionar';
        tag.addEventListener('click', () => {
            checkbox.checked = false;
            limitCheckboxes(group, 5);
            if (group === 'aliados') updateSelfChampionSelect();
            updateSelectedRow(group);
            refreshMatchupUiState();
            updateMatchup();
        });

        container.appendChild(tag);
    });
}

updateSelfChampionSelect();
updateSelectedRow('aliados');
updateSelectedRow('enemigos');
refreshMatchupUiState();
syncMatchupInsightsPlacement();

document.getElementById('miCampeonSelect').addEventListener('change', updateActionButtonsState);

<?php if (!empty($mensajeExito)): ?>
document.getElementById('searchAliados').value = '';
document.getElementById('searchEnemigos').value = '';
filterChampionList('aliados');
filterChampionList('enemigos');
<?php endif; ?>
</script>
<script src="<?php echo asset_url('js/configuraciones-enfrentamiento.js'); ?>" defer></script>

<?php include 'componentes/pie.php'; ?>
<?php $conn->close(); ?>
