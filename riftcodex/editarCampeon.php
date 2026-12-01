<?php
require_once 'servicios/autorizacion.php';
require_admin('iniciarSesion.php');
include 'conexion.php';
require_once 'servicios/analisis_campeon.php';
include 'componentes/encabezado.php';
require_once 'servicios/posiciones_imagen_campeon.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    header("Location: campeones.php?error=Campeon invalido");
    exit;
}

$stmt = $conn->prepare("SELECT * FROM campeones WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$resultado = $stmt->get_result();
$campeon = $resultado->fetch_assoc();
$stmt->close();

if (!$campeon) {
    header("Location: campeones.php?error=Campeon no encontrado");
    exit;
}

$posicionImagen = champion_image_position_get($id);
$analysisData = champion_analysis_load($conn, $id);

$campeonesDisponibles = [];
$resCampeonesLista = $conn->query("SELECT id, nombre FROM campeones WHERE id <> " . (int) $id . " ORDER BY nombre ASC");
if ($resCampeonesLista) {
    while ($campeonLista = $resCampeonesLista->fetch_assoc()) {
        $campeonesDisponibles[] = $campeonLista;
    }
}

$countersDebiles = [];
$stmtDebiles = $conn->prepare("SELECT counter_id FROM campeon_counters WHERE campeon_id = ?");
$stmtDebiles->bind_param("i", $id);
$stmtDebiles->execute();
$resDebiles = $stmtDebiles->get_result();
while ($fila = $resDebiles->fetch_assoc()) {
    $countersDebiles[] = (int) $fila['counter_id'];
}
$stmtDebiles->close();

$countersFuertes = [];
$stmtFuertes = $conn->prepare("SELECT fuerte_id FROM campeon_fuertes WHERE campeon_id = ?");
$stmtFuertes->bind_param("i", $id);
$stmtFuertes->execute();
$resFuertes = $stmtFuertes->get_result();
while ($fila = $resFuertes->fetch_assoc()) {
    $countersFuertes[] = (int) $fila['fuerte_id'];
}
$stmtFuertes->close();

$itemsDisponibles = [];
$resItems = $conn->query("SELECT id, nombre FROM items ORDER BY nombre ASC");
if ($resItems) {
    while ($item = $resItems->fetch_assoc()) {
        $itemsDisponibles[] = $item;
    }
}

$itemsActuales = [];
$stmtItems = $conn->prepare("SELECT item_id FROM campeon_items WHERE campeon_id = ?");
$stmtItems->bind_param("i", $id);
$stmtItems->execute();
$resItemsActuales = $stmtItems->get_result();
while ($fila = $resItemsActuales->fetch_assoc()) {
    $itemsActuales[] = (int) $fila['item_id'];
}
$stmtItems->close();

$roles = [
    'top' => 'Top',
    'jungla' => 'Jungla',
    'mid' => 'Mid',
    'adc' => 'ADC',
    'support' => 'Support'
];

$rolesActuales = array_filter(array_map('trim', explode(',', strtolower($campeon['rol'] ?? ''))));
$mensajeError = isset($_GET['error']) ? trim($_GET['error']) : '';
?>

<section class="champion-editor-page">
    <div class="champion-editor-hero">
        <div>
            <p class="champions-eyebrow">Administracion</p>
            <h1 class="titulo">Editar Campeon</h1>
            <p class="champions-subtitle">Actualiza datos, imagenes, roles y counters de <?php echo htmlspecialchars($campeon['nombre']); ?>.</p>
        </div>
        <div class="champion-editor-hero-actions">
            <a href="campeones.php?retorno=edicion" class="btn-cancelar">Volver a campeones</a>
            <a href="gestionarKits.php?campeon_id=<?php echo $id; ?>" class="btn-cancelar">Gestionar kits</a>
            <button type="submit" class="btn-guardar" form="championEditForm">Guardar cambios</button>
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

    <form action="actualizarCampeon.php" method="POST" enctype="multipart/form-data" class="champion-editor-form" id="championEditForm" data-editor-mode="edit">
        <input type="hidden" name="id" value="<?php echo $id; ?>">

        <aside class="champion-editor-preview" aria-label="Vista previa del campeon">
            <span class="champion-preview-label">Imagen de tarjeta</span>
            <div class="champion-preview-image has-image" id="championPreviewImage">
                <img id="championPreviewImg" src="<?php echo htmlspecialchars($campeon['imagen'], ENT_QUOTES, 'UTF-8'); ?>" alt="" draggable="false">
                <span>Vista previa</span>
            </div>
            <h2 id="championPreviewName"><?php echo htmlspecialchars($campeon['nombre']); ?></h2>
            <p id="championPreviewRoles"><?php echo htmlspecialchars($campeon['rol']); ?></p>
            <div class="champion-image-controls">
                <div class="champion-image-control-head">
                    <strong>Encuadre</strong>
                    <button type="button" id="resetImagePosition" title="Restablecer encuadre">Restablecer</button>
                </div>
                <label for="imagen_pos_x">Horizontal <output id="imagenPosXValue"><?php echo $posicionImagen['x']; ?>%</output></label>
                <input type="range" id="imagen_pos_x" name="imagen_pos_x" min="0" max="100" value="<?php echo $posicionImagen['x']; ?>">
                <label for="imagen_pos_y">Vertical <output id="imagenPosYValue"><?php echo $posicionImagen['y']; ?>%</output></label>
                <input type="range" id="imagen_pos_y" name="imagen_pos_y" min="0" max="100" value="<?php echo $posicionImagen['y']; ?>">
                <label for="imagen_zoom">Zoom <output id="imagenZoomValue"><?php echo number_format($posicionImagen['zoom'], 2); ?>x</output></label>
                <input type="range" id="imagen_zoom" name="imagen_zoom" min="1" max="2" step="0.05" value="<?php echo $posicionImagen['zoom']; ?>">
            </div>
            <div class="champion-extra-previews">
                <div class="champion-icon-preview has-image">
                    <span>Rostro</span>
                    <img id="championIconPreview" src="<?php echo htmlspecialchars(trim($campeon['imagen_icono'] ?? '') ?: $campeon['imagen'], ENT_QUOTES, 'UTF-8'); ?>" alt="">
                </div>
                <div class="champion-background-preview has-image">
                    <span>Fondo</span>
                    <img id="championBackgroundPreview" src="<?php echo htmlspecialchars(trim($campeon['imagen_fondo'] ?? '') ?: $campeon['imagen'], ENT_QUOTES, 'UTF-8'); ?>" alt="">
                </div>
            </div>
        </aside>

        <div class="champion-editor-sections">
            <section class="champion-form-card" id="datos-principales" data-editor-section>
                <div class="champion-form-card-head">
                    <span class="form-step">01</span>
                    <div>
                        <h2>Datos principales</h2>
                        <p>Edita la informacion visible en las cards y detalles.</p>
                    </div>
                </div>

                <div class="grupo-formulario">
                    <label for="nombre">Nombre</label>
                    <input type="text" id="nombre" name="nombre" value="<?php echo htmlspecialchars($campeon['nombre']); ?>" required>
                </div>

                <div class="champion-image-url-grid">
                    <?php $cardChampion = $campeon; include 'componentes/campos_imagen_tarjeta.php'; ?>
                    <div class="grupo-formulario">
                        <label for="imagen_icono">Icono del rostro</label>
                        <input type="url" id="imagen_icono" name="imagen_icono" value="<?php echo htmlspecialchars($campeon['imagen_icono'] ?? ''); ?>" placeholder="https://.../Pantheon.png">
                    </div>
                    <div class="grupo-formulario">
                        <label for="imagen_fondo">Fondo del detalle</label>
                        <input type="url" id="imagen_fondo" name="imagen_fondo" value="<?php echo htmlspecialchars($campeon['imagen_fondo'] ?? ''); ?>" placeholder="https://.../splash/Pantheon_0.jpg">
                    </div>
                </div>

                <div class="grupo-formulario">
                    <label>Roles</label>
                    <div class="role-chip-grid">
                        <?php foreach ($roles as $value => $label): ?>
                            <label class="role-chip">
                                <input type="checkbox" name="roles[]" value="<?php echo htmlspecialchars($value); ?>" <?php echo in_array($value, $rolesActuales, true) ? 'checked' : ''; ?>>
                                <span><?php echo htmlspecialchars($label); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <input type="hidden" id="rol" name="rol" value="<?php echo htmlspecialchars($campeon['rol']); ?>" required>
                </div>

                <?php $statsChampionId = $id; include 'componentes/campos_estadisticas_campeon.php'; ?>
            </section>

            <section class="champion-form-card" id="relaciones" data-editor-section>
                <div class="champion-form-card-head">
                    <span class="form-step">02</span>
                    <div>
                        <h2>Relaciones</h2>
                        <p>Ajusta counters e items recomendados.</p>
                    </div>
                </div>

                <div class="relation-grid">
                    <div class="relation-picker" data-picker-group="debil">
                        <div class="relation-picker-head">
                            <label for="buscarDebilesEditar">Debil contra</label>
                            <span data-selection-count="debil">0 seleccionados</span>
                        </div>
                        <div class="selected-champions-row relation-selected-champions" data-selected-champions="debil" aria-live="polite"></div>
                        <input type="text" id="buscarDebilesEditar" class="matchup-search" placeholder="Buscar campeon..." oninput="filtrarListaEditar('debil')">
                        <div class="checkboxes-container">
                            <?php foreach ($campeonesDisponibles as $campeonCounter): ?>
                                <label class="checkbox-label" data-group="debil" data-name="<?php echo strtolower(htmlspecialchars($campeonCounter['nombre'])); ?>">
                                    <input type="checkbox" name="counter_debil[]" value="<?php echo (int) $campeonCounter['id']; ?>" <?php echo in_array((int) $campeonCounter['id'], $countersDebiles, true) ? 'checked' : ''; ?>>
                                    <?php echo htmlspecialchars($campeonCounter['nombre']); ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="relation-picker" data-picker-group="fuerte">
                        <div class="relation-picker-head">
                            <label for="buscarFuertesEditar">Fuerte contra</label>
                            <span data-selection-count="fuerte">0 seleccionados</span>
                        </div>
                        <div class="selected-champions-row relation-selected-champions" data-selected-champions="fuerte" aria-live="polite"></div>
                        <input type="text" id="buscarFuertesEditar" class="matchup-search" placeholder="Buscar campeon..." oninput="filtrarListaEditar('fuerte')">
                        <div class="checkboxes-container">
                            <?php foreach ($campeonesDisponibles as $campeonCounter): ?>
                                <label class="checkbox-label" data-group="fuerte" data-name="<?php echo strtolower(htmlspecialchars($campeonCounter['nombre'])); ?>">
                                    <input type="checkbox" name="counter_fuerte[]" value="<?php echo (int) $campeonCounter['id']; ?>" <?php echo in_array((int) $campeonCounter['id'], $countersFuertes, true) ? 'checked' : ''; ?>>
                                    <?php echo htmlspecialchars($campeonCounter['nombre']); ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="relation-picker relation-picker-wide" data-picker-group="items">
                        <div class="relation-picker-head">
                            <label for="buscarItemsEditar">Items recomendados</label>
                            <span data-selection-count="items">0 seleccionados</span>
                        </div>
                        <input type="text" id="buscarItemsEditar" class="matchup-search" placeholder="Buscar item..." oninput="filtrarListaEditar('items')">
                        <div class="checkboxes-container">
                            <?php foreach ($itemsDisponibles as $item): ?>
                                <label class="checkbox-label" data-group="items" data-name="<?php echo strtolower(htmlspecialchars($item['nombre'])); ?>">
                                    <input type="checkbox" name="items[]" value="<?php echo (int) $item['id']; ?>" <?php echo in_array((int) $item['id'], $itemsActuales, true) ? 'checked' : ''; ?>>
                                    <?php echo htmlspecialchars($item['nombre']); ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                </div>
            </section>

            <?php include 'componentes/campos_analisis_campeon.php'; ?>

            <div class="acciones-formulario champion-editor-actions">
                <span class="champion-save-state" data-save-state aria-live="polite">Sin cambios pendientes</span>
                <a href="campeones.php?retorno=edicion" class="btn-cancelar">Cancelar</a>
                <button type="submit" class="btn-guardar">Guardar cambios</button>
            </div>
        </div>
    </form>
</section>

<script>
function filtrarListaEditar(group) {
    const searchMap = {
        debil: 'buscarDebilesEditar',
        fuerte: 'buscarFuertesEditar',
        items: 'buscarItemsEditar'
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
