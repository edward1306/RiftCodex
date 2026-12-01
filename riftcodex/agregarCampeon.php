<?php
require_once 'servicios/autorizacion.php';
require_admin('iniciarSesion.php');
include 'conexion.php';
require_once 'servicios/analisis_campeon.php';
include 'componentes/encabezado.php';

$campeonesDisponibles = [];
$resCampeones = $conn->query("SELECT id, nombre FROM campeones ORDER BY nombre ASC");
if ($resCampeones) {
    while ($campeon = $resCampeones->fetch_assoc()) {
        $campeonesDisponibles[] = $campeon;
    }
}

$itemsDisponibles = [];
$resItems = $conn->query("SELECT id, nombre FROM items ORDER BY nombre ASC");
if ($resItems) {
    while ($item = $resItems->fetch_assoc()) {
        $itemsDisponibles[] = $item;
    }
}

$roles = [
    'top' => 'Top',
    'jungla' => 'Jungla',
    'mid' => 'Mid',
    'adc' => 'ADC',
    'support' => 'Support'
];

$mensajeError = isset($_GET['error']) ? trim($_GET['error']) : '';
$analysisData = champion_analysis_defaults();
?>

<section class="champion-editor-page">
    <div class="champion-editor-hero">
        <div>
            <p class="champions-eyebrow">Administracion</p>
            <h1 class="titulo">Agregar Campeon</h1>
            <p class="champions-subtitle">Crea el perfil del campeon, asigna roles y deja listas sus relaciones principales.</p>
        </div>
        <div class="champion-editor-hero-actions">
            <a href="campeones.php" class="btn-cancelar">Volver a campeones</a>
            <button type="submit" class="btn-guardar" form="championCreateForm">Crear campeon</button>
        </div>
    </div>

    <nav class="champion-editor-nav" aria-label="Secciones del formulario">
        <a href="#datos-principales" data-editor-nav="datos-principales"><span>01</span> Datos principales</a>
        <a href="#relaciones" data-editor-nav="relaciones"><span>02</span> Relaciones</a>
        <a href="#analisis-composicion" data-editor-nav="analisis-composicion"><span>03</span> Analisis</a>
    </nav>

    <?php if ($mensajeError !== ''): ?>
        <p class="error meta-feedback"><?php echo htmlspecialchars($mensajeError); ?></p>
    <?php endif; ?>

    <form action="guardarCampeon.php" method="POST" enctype="multipart/form-data" class="champion-editor-form" id="championCreateForm" data-editor-mode="create">
        <aside class="champion-editor-preview" aria-label="Vista previa del campeon">
            <span class="champion-preview-label">Imagen de tarjeta</span>
            <div class="champion-preview-image" id="championPreviewImage">
                <img id="championPreviewImg" src="" alt="" draggable="false">
                <span>Vista previa</span>
            </div>
            <h2 id="championPreviewName">Nuevo campeon</h2>
            <p id="championPreviewRoles">Sin roles asignados</p>
            <div class="champion-image-controls">
                <div class="champion-image-control-head">
                    <strong>Encuadre</strong>
                    <button type="button" id="resetImagePosition" title="Restablecer encuadre">Restablecer</button>
                </div>
                <label for="imagen_pos_x">Horizontal <output id="imagenPosXValue">50%</output></label>
                <input type="range" id="imagen_pos_x" name="imagen_pos_x" min="0" max="100" value="50">
                <label for="imagen_pos_y">Vertical <output id="imagenPosYValue">50%</output></label>
                <input type="range" id="imagen_pos_y" name="imagen_pos_y" min="0" max="100" value="50">
                <label for="imagen_zoom">Zoom <output id="imagenZoomValue">1.00x</output></label>
                <input type="range" id="imagen_zoom" name="imagen_zoom" min="1" max="2" step="0.05" value="1">
            </div>
            <div class="champion-extra-previews">
                <div class="champion-icon-preview">
                    <span>Rostro</span>
                    <img id="championIconPreview" src="" alt="">
                </div>
                <div class="champion-background-preview">
                    <span>Fondo</span>
                    <img id="championBackgroundPreview" src="" alt="">
                </div>
            </div>
        </aside>

        <div class="champion-editor-sections">
            <section class="champion-form-card" id="datos-principales" data-editor-section>
                <div class="champion-form-card-head">
                    <span class="form-step">01</span>
                    <div>
                        <h2>Datos principales</h2>
                        <p>Nombre, roles y arte principal del campeon.</p>
                    </div>
                </div>

                <div class="grupo-formulario">
                    <label for="nombre">Nombre del campeon</label>
                    <input type="text" id="nombre" name="nombre" placeholder="Ej: Ahri" required>
                </div>

                <div class="champion-image-url-grid">
                    <?php $cardChampion = []; include 'componentes/campos_imagen_tarjeta.php'; ?>
                    <div class="grupo-formulario">
                        <label for="imagen_icono">Icono del rostro</label>
                        <input type="url" id="imagen_icono" name="imagen_icono" placeholder="https://.../Pantheon.png">
                    </div>
                    <div class="grupo-formulario">
                        <label for="imagen_fondo">Fondo del detalle</label>
                        <input type="url" id="imagen_fondo" name="imagen_fondo" placeholder="https://.../splash/Pantheon_0.jpg">
                    </div>
                </div>

                <div class="grupo-formulario">
                    <label>Roles</label>
                    <div class="role-chip-grid">
                        <?php foreach ($roles as $value => $label): ?>
                            <label class="role-chip">
                                <input type="checkbox" name="roles[]" value="<?php echo htmlspecialchars($value); ?>">
                                <span><?php echo htmlspecialchars($label); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <input type="hidden" id="rol" name="rol" required>
                </div>

                <?php $statsChampionId = 0; include 'componentes/campos_estadisticas_campeon.php'; ?>
            </section>

            <section class="champion-form-card" id="relaciones" data-editor-section>
                <div class="champion-form-card-head">
                    <span class="form-step">02</span>
                    <div>
                        <h2>Relaciones</h2>
                        <p>Usa el buscador de cada bloque y selecciona los datos relevantes.</p>
                    </div>
                </div>

                <div class="relation-grid">
                    <div class="relation-picker" data-picker-group="counters">
                        <div class="relation-picker-head">
                            <label for="buscarCounters">Debil contra</label>
                            <span data-selection-count="counters">0 seleccionados</span>
                        </div>
                        <input type="text" id="buscarCounters" class="matchup-search" placeholder="Buscar campeon..." oninput="filtrarLista('counters')">
                        <div class="checkboxes-container">
                            <?php foreach ($campeonesDisponibles as $campeon): ?>
                                <label class="checkbox-label" data-group="counters" data-name="<?php echo strtolower(htmlspecialchars($campeon['nombre'])); ?>">
                                    <input type="checkbox" name="counters[]" value="<?php echo (int) $campeon['id']; ?>">
                                    <?php echo htmlspecialchars($campeon['nombre']); ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="relation-picker" data-picker-group="fuertes">
                        <div class="relation-picker-head">
                            <label for="buscarFuertes">Fuerte contra</label>
                            <span data-selection-count="fuertes">0 seleccionados</span>
                        </div>
                        <input type="text" id="buscarFuertes" class="matchup-search" placeholder="Buscar campeon..." oninput="filtrarLista('fuertes')">
                        <div class="checkboxes-container">
                            <?php foreach ($campeonesDisponibles as $campeon): ?>
                                <label class="checkbox-label" data-group="fuertes" data-name="<?php echo strtolower(htmlspecialchars($campeon['nombre'])); ?>">
                                    <input type="checkbox" name="fuertes[]" value="<?php echo (int) $campeon['id']; ?>">
                                    <?php echo htmlspecialchars($campeon['nombre']); ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="relation-picker relation-picker-wide" data-picker-group="items">
                        <div class="relation-picker-head">
                            <label for="buscarItems">Items recomendados</label>
                            <span data-selection-count="items">0 seleccionados</span>
                        </div>
                        <input type="text" id="buscarItems" class="matchup-search" placeholder="Buscar item..." oninput="filtrarLista('items')">
                        <div class="checkboxes-container">
                            <?php foreach ($itemsDisponibles as $item): ?>
                                <label class="checkbox-label" data-group="items" data-name="<?php echo strtolower(htmlspecialchars($item['nombre'])); ?>">
                                    <input type="checkbox" name="items[]" value="<?php echo (int) $item['id']; ?>">
                                    <?php echo htmlspecialchars($item['nombre']); ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </section>

            <?php include 'componentes/campos_analisis_campeon.php'; ?>

            <div class="acciones-formulario champion-editor-actions">
                <span class="champion-save-state" data-save-state aria-live="polite">Completa los datos principales</span>
                <a href="campeones.php" class="btn-cancelar">Cancelar</a>
                <button type="submit" class="btn-guardar">Crear campeon</button>
            </div>
        </div>
    </form>
</section>

<script>
function filtrarLista(group) {
    const searchMap = {
        counters: 'buscarCounters',
        fuertes: 'buscarFuertes',
        items: 'buscarItems'
    };
    const searchId = searchMap[group];
    if (!searchId) return;

    const query = document.getElementById(searchId).value.toLowerCase().trim();
    const labels = document.querySelectorAll(`.checkbox-label[data-group="${group}"]`);

    labels.forEach(label => {
        const nombre = label.getAttribute('data-name');
        label.style.display = nombre.includes(query) ? 'flex' : 'none';
    });
}
</script>
<script src="<?php echo asset_url('js/editor-campeon.js'); ?>" defer></script>

<?php include 'componentes/pie.php'; ?>
