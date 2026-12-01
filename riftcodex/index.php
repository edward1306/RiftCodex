<?php
require_once __DIR__ . '/servicios/sesion.php';
include 'servicios/autorizacion.php';
include 'conexion.php';

$saludo = "Bienvenido a Rift Codex";
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT usuario FROM usuarios WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $nombre = htmlspecialchars($user['usuario']);
    $saludo = "Hola, <span class=\"saludo-usuario\">$nombre</span>!<br>Bienvenido a Rift Codex";
    $stmt->close();
}

$configDefaults = [
    'countdown_target_date' => '2026-06-01T12:00',
    'countdown_no_official_date' => '0',
    'countdown_next_champions' => '["", "", ""]',
    'countdown_patch_notes_video_url' => '',
    'countdown_patch_notes_page_url' => '',
    'countdown_patch_notes_page_title' => 'Ver pagina oficial del parche',
    'countdown_patch_notes_page_description' => 'Notas y detalles del siguiente parche.',
    'countdown_current_patch_page_no_notes' => '0',
    'countdown_next_patch_page_url' => '',
    'countdown_next_patch_page_title' => 'Ver notas del proximo parche',
    'countdown_next_patch_page_description' => 'Preview y cambios esperados del siguiente parche.',
    'countdown_next_patch_page_no_notes' => '0',
    'countdown_current_patch_video_url' => ''
];
$siteConfig = $configDefaults;
$configKeys = array_keys($configDefaults);
$configPlaceholders = implode(',', array_fill(0, count($configKeys), '?'));
$stmtConfig = $conn->prepare("SELECT clave, valor FROM configuracion_sitio WHERE clave IN ($configPlaceholders)");
if ($stmtConfig) {
    $configTypes = str_repeat('s', count($configKeys));
    $stmtConfig->bind_param($configTypes, ...$configKeys);
    $stmtConfig->execute();
    $configResult = $stmtConfig->get_result();
    while ($configRow = $configResult->fetch_assoc()) {
        $siteConfig[$configRow['clave']] = $configRow['valor'];
    }
    $stmtConfig->close();
}

$countdownTargetDate = $siteConfig['countdown_target_date'];
$countdownNoOfficialDate = $siteConfig['countdown_no_official_date'] === '1';
$nextChampionsRaw = $siteConfig['countdown_next_champions'];
$patchNotesVideoUrl = $siteConfig['countdown_patch_notes_video_url'];
$patchNotesPageUrl = $siteConfig['countdown_patch_notes_page_url'];
$patchNotesPageTitle = $siteConfig['countdown_patch_notes_page_title'];
$patchNotesPageDescription = $siteConfig['countdown_patch_notes_page_description'];
$currentPatchNoNotes = $siteConfig['countdown_current_patch_page_no_notes'] === '1';
$nextPatchPageUrl = $siteConfig['countdown_next_patch_page_url'];
$nextPatchPageTitle = $siteConfig['countdown_next_patch_page_title'];
$nextPatchPageDescription = $siteConfig['countdown_next_patch_page_description'];
$nextPatchNoNotes = $siteConfig['countdown_next_patch_page_no_notes'] === '1';
$currentPatchVideoUrl = $siteConfig['countdown_current_patch_video_url'];
$campeonesDisponibles = [];
$campeonesImagenes = [];
$resultadoCampeones = $conn->query("SELECT nombre, COALESCE(NULLIF(imagen_icono, ''), imagen) AS imagen FROM campeones ORDER BY nombre ASC");
if ($resultadoCampeones) {
    while ($fila = $resultadoCampeones->fetch_assoc()) {
        if (!empty($fila['nombre'])) {
            $nombreCampeon = trim($fila['nombre']);
            $campeonesDisponibles[] = $nombreCampeon;
            $campeonesImagenes[$nombreCampeon] = !empty($fila['imagen']) ? trim($fila['imagen']) : '';
        }
    }
}

$nextChampions = json_decode($nextChampionsRaw, true);
if (!is_array($nextChampions)) {
    $nextChampions = ['', '', ''];
}
for ($i = 0; $i < 3; $i++) {
    if (!isset($nextChampions[$i]) || !is_string($nextChampions[$i])) {
        $nextChampions[$i] = '';
    } else {
        $nextChampions[$i] = trim($nextChampions[$i]);
    }
}

$nextChampionsJson = htmlspecialchars(json_encode(array_values($nextChampions), JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
$campeonesImagenesJson = htmlspecialchars(json_encode($campeonesImagenes, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
$campeonesOptionsHtml = '';
foreach ($campeonesDisponibles as $nombreCampeon) {
    $nombreEscapado = htmlspecialchars($nombreCampeon);
    $campeonesOptionsHtml .= '<option value="' . $nombreEscapado . '">' . $nombreEscapado . '</option>';
}

$canEditCountdown = is_admin();
?>

<?php include 'componentes/encabezado.php'; ?>

<section class="hero">
    <div class="hero-content">
        <h1><?php echo $saludo; ?></h1>
        <p>Consulta los campeones, counters, meta y picks recomendados de <span class="hero-accent-word">Wild Rift</span>.</p>

        <div class="home-actions" aria-label="Accesos rapidos">
            <div class="home-dashboard-grid">
                <a class="home-action-card" href="campeones.php">
                    <span class="home-action-kicker">Biblioteca</span>
                    <strong>Campeones</strong>
                    <span>Explora picks, builds y counters.</span>
                </a>
                <a class="home-action-card" href="meta.php">
                    <span class="home-action-kicker">Tier list</span>
                    <strong>Meta</strong>
                    <span>Revisa prioridades por parche.</span>
                </a>
                <a class="home-action-card" href="enfrentamientos.php">
                    <span class="home-action-kicker">Analisis</span>
                    <strong>Match Up</strong>
                    <span>Compara composiciones y amenazas.</span>
                </a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a class="home-action-card" href="perfil.php">
                        <span class="home-action-kicker">Cuenta</span>
                        <strong>Perfil</strong>
                        <span>Consulta tu historial y progreso.</span>
                    </a>
                <?php else: ?>
                    <a class="home-action-card" href="iniciarSesion.php">
                        <span class="home-action-kicker">Cuenta</span>
                        <strong>Entrar</strong>
                        <span>Inicia sesion para guardar datos.</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <section class="home-update-dashboard" aria-label="Actualizacion y proximos campeones">
            <div class="patch-countdown" id="patchCountdown" data-target-date="<?php echo htmlspecialchars($countdownTargetDate); ?>" data-no-official-date="<?php echo $countdownNoOfficialDate ? '1' : '0'; ?>" data-can-edit="<?php echo $canEditCountdown ? '1' : '0'; ?>" data-next-champions='<?php echo $nextChampionsJson; ?>' data-champion-images='<?php echo $campeonesImagenesJson; ?>' data-patch-notes-video-url="<?php echo htmlspecialchars($patchNotesVideoUrl, ENT_QUOTES, 'UTF-8'); ?>" data-patch-notes-page-url="<?php echo htmlspecialchars($patchNotesPageUrl, ENT_QUOTES, 'UTF-8'); ?>" data-patch-notes-page-title="<?php echo htmlspecialchars($patchNotesPageTitle, ENT_QUOTES, 'UTF-8'); ?>" data-patch-notes-page-description="<?php echo htmlspecialchars($patchNotesPageDescription, ENT_QUOTES, 'UTF-8'); ?>" data-current-patch-page-no-notes="<?php echo $currentPatchNoNotes ? '1' : '0'; ?>" data-next-patch-page-url="<?php echo htmlspecialchars($nextPatchPageUrl, ENT_QUOTES, 'UTF-8'); ?>" data-next-patch-page-title="<?php echo htmlspecialchars($nextPatchPageTitle, ENT_QUOTES, 'UTF-8'); ?>" data-next-patch-page-description="<?php echo htmlspecialchars($nextPatchPageDescription, ENT_QUOTES, 'UTF-8'); ?>" data-next-patch-page-no-notes="<?php echo $nextPatchNoNotes ? '1' : '0'; ?>" data-current-patch-video-url="<?php echo htmlspecialchars($currentPatchVideoUrl, ENT_QUOTES, 'UTF-8'); ?>">
                <div class="update-panel-head">
                    <div>
                        <span class="home-panel-kicker">Parche</span>
                        <h2>Proxima actualizacion</h2>
                    </div>
                    <div class="update-panel-actions">
                        <span class="update-state-pill" id="countdownStatePill">Cargando</span>
                        <button type="button" class="countdown-play-btn" id="countdownPlayBtn" aria-label="Reproducir musica epica">
                            <svg id="iconPlay" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="22" height="22"><path d="M8 5v14l11-7z"/></svg>
                            <svg id="iconPause" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="22" height="22" style="display:none"><path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"/></svg>
                        </button>
                    </div>
                </div>

                <p class="countdown-status" id="countdownStatus">Cargando...</p>
                <p class="countdown-target" id="countdownTarget"></p>

                <audio id="countdownAudio" preload="none">
                    <source src="assets/epicMusicContador.mp3" type="audio/mpeg">
                </audio>

                <div class="countdown-grid" aria-live="polite">
                    <div class="countdown-item">
                        <span id="countdownDays">--</span>
                        <small>Dias</small>
                    </div>
                    <div class="countdown-summary-card">
                        <span>Hora base</span>
                        <strong id="countdownBaseTime">Panama</strong>
                    </div>
                </div>

                <div class="countdown-timezones" id="countdownTimezones"></div>

                <?php if ($canEditCountdown): ?>
                <details class="countdown-editor">
                    <summary>Editar fecha del contador</summary>
                    <div class="countdown-controls">
                        <label for="countdownDate">Fecha y hora oficial:</label>
                        <input type="datetime-local" id="countdownDate">

                        <label class="no-official-date">
                            <input type="checkbox" id="countdownNoDate">
                            Sin fecha oficial
                        </label>

                        <button type="button" class="btn" id="saveCountdownSettings">Guardar</button>
                        <p class="countdown-save-message" id="countdownSaveMessage" aria-live="polite"></p>
                    </div>
                </details>
                <?php endif; ?>
            </div>

            <div class="next-champions-panel" id="nextChampionsPanel">
                <div class="update-panel-head">
                    <div>
                        <span class="home-panel-kicker">Roster</span>
                        <h3>Proximos campeones</h3>
                    </div>
                    <span class="update-state-pill subtle" id="nextChampionsCount">0/3</span>
                </div>
                <ul class="next-champions-list" id="nextChampionsList"></ul>

                <?php if ($canEditCountdown): ?>
                <details class="countdown-editor next-champions-editor">
                    <summary>Seleccionar proximos campeones</summary>
                    <div class="countdown-controls">
                        <label for="nextChampion1">Proximo campeon 1:</label>
                        <select id="nextChampion1" class="matchup-search" style="height: auto;">
                            <option value="">Sin definir</option>
                            <?php echo $campeonesOptionsHtml; ?>
                        </select>

                        <label for="nextChampion2">Proximo campeon 2:</label>
                        <select id="nextChampion2" class="matchup-search" style="height: auto;">
                            <option value="">Sin definir</option>
                            <?php echo $campeonesOptionsHtml; ?>
                        </select>

                        <label for="nextChampion3">Proximo campeon 3:</label>
                        <select id="nextChampion3" class="matchup-search" style="height: auto;">
                            <option value="">Sin definir</option>
                            <?php echo $campeonesOptionsHtml; ?>
                        </select>

                        <button type="button" class="btn" id="saveNextChampions">Guardar proximos campeones</button>
                        <p class="countdown-save-message" id="saveNextChampionsMessage" aria-live="polite"></p>
                    </div>
                </details>
                <?php endif; ?>
            </div>
        </section>

        <div class="patch-notes-panel" id="patchNotesPanel">
            <h3>Notas del proximo parche</h3>
            <div class="patch-notes-video-wrap">
                <iframe id="patchNotesVideoFrame" class="patch-notes-video" title="Video de notas del proximo parche" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>
                <p class="patch-notes-video-empty" id="patchNotesVideoEmpty">No hay video configurado todavia.</p>
            </div>

            <div class="patch-notes-link-wrap">
                <a id="nextPatchPageLink" class="btn patch-notes-link" href="#" target="_blank" rel="noopener noreferrer">
                    <span class="patch-notes-link-text">
                        <span class="patch-notes-link-title" id="nextPatchPageLinkTitle">Ver notas del proximo parche</span>
                        <span class="patch-notes-link-description" id="nextPatchPageLinkDescription">Preview y cambios esperados del siguiente parche.</span>
                    </span>
                    <svg class="patch-notes-link-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                </a>
                <p class="patch-notes-link-empty" id="nextPatchPageEmpty">No hay enlace configurado todavia.</p>
            </div>

            <?php if ($canEditCountdown): ?>
            <details class="countdown-editor patch-notes-editor">
                <summary>Editar video de notas del parche</summary>
                <div class="countdown-controls">
                    <label for="patchNotesVideoUrl">Enlace de YouTube:</label>
                    <input type="url" id="patchNotesVideoUrl" placeholder="https://www.youtube.com/watch?v=...">

                    <button type="button" class="btn" id="savePatchNotesVideo">Guardar video</button>
                    <p class="countdown-save-message" id="savePatchNotesVideoMessage" aria-live="polite"></p>
                </div>
            </details>

            <details class="countdown-editor patch-notes-editor">
                <summary>Editar boton de notas del proximo parche</summary>
                <div class="countdown-controls">
                    <label for="nextPatchPageUrl">Enlace de la pagina:</label>
                    <input type="url" id="nextPatchPageUrl" placeholder="https://www.leagueoflegends.com/...">

                    <label for="nextPatchPageTitle">Titulo del boton:</label>
                    <input type="text" id="nextPatchPageTitle" maxlength="80" placeholder="Notas del proximo parche">

                    <label for="nextPatchPageDescription">Descripcion breve:</label>
                    <input type="text" id="nextPatchPageDescription" maxlength="180" placeholder="Resumen corto del contenido del enlace">

                    <label class="no-official-date">
                        <input type="checkbox" id="nextPatchNoNotes">
                        No hay notas del parche de momento
                    </label>

                    <button type="button" class="btn" id="saveNextPatchPage">Guardar boton</button>
                    <p class="countdown-save-message" id="saveNextPatchPageMessage" aria-live="polite"></p>
                </div>
            </details>
            <?php endif; ?>
        </div>

        <div class="patch-current-notes-panel" id="patchCurrentNotesPanel">
            <h3>Notas del parche actual</h3>

            <div class="patch-notes-video-wrap">
                <iframe id="currentPatchVideoFrame" class="patch-notes-video" title="Video de notas del parche actual" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>
                <p class="patch-notes-video-empty" id="currentPatchVideoEmpty">No hay video configurado todavia.</p>
            </div>

            <div class="patch-notes-link-wrap">
                <a id="patchNotesPageLink" class="btn patch-notes-link" href="#" target="_blank" rel="noopener noreferrer">
                    <span class="patch-notes-link-text">
                        <span class="patch-notes-link-title" id="patchNotesPageLinkTitle">Ver pagina oficial del parche</span>
                        <span class="patch-notes-link-description" id="patchNotesPageLinkDescription">Notas y detalles del siguiente parche.</span>
                    </span>
                    <svg class="patch-notes-link-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                </a>
                <p class="patch-notes-link-empty" id="patchNotesPageEmpty">No hay enlace configurado todavia.</p>
            </div>

            <?php if ($canEditCountdown): ?>
            <details class="countdown-editor patch-notes-editor">
                <summary>Editar video del parche actual</summary>
                <div class="countdown-controls">
                    <label for="currentPatchVideoUrl">Enlace de YouTube:</label>
                    <input type="url" id="currentPatchVideoUrl" placeholder="https://www.youtube.com/watch?v=...">

                    <button type="button" class="btn" id="saveCurrentPatchVideo">Guardar video</button>
                    <p class="countdown-save-message" id="saveCurrentPatchVideoMessage" aria-live="polite"></p>
                </div>
            </details>

            <details class="countdown-editor patch-notes-editor">
                <summary>Editar enlace de pagina del parche</summary>
                <div class="countdown-controls">
                    <label for="patchNotesPageUrl">Enlace de la pagina:</label>
                    <input type="url" id="patchNotesPageUrl" placeholder="https://www.leagueoflegends.com/...">

                    <label for="patchNotesPageTitle">Titulo del boton:</label>
                    <input type="text" id="patchNotesPageTitle" maxlength="80" placeholder="Notas del parche 14.x">

                    <label for="patchNotesPageDescription">Descripcion breve:</label>
                    <input type="text" id="patchNotesPageDescription" maxlength="180" placeholder="Resumen corto del contenido del enlace">

                    <label class="no-official-date">
                        <input type="checkbox" id="currentPatchNoNotes">
                        No hay notas del parche de momento
                    </label>

                    <button type="button" class="btn" id="savePatchNotesPage">Guardar enlace</button>
                    <p class="countdown-save-message" id="savePatchNotesPageMessage" aria-live="polite"></p>
                </div>
            </details>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php 
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}
?>

<?php include 'componentes/pie.php'; ?>
