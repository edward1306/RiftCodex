<?php
require_once 'servicios/autorizacion.php';
require_admin('iniciarSesion.php');
include 'conexion.php';
include 'componentes/encabezado.php';
require_once 'componentes/iconos_roles.php';

$campeonId = isset($_GET['campeon_id']) ? (int) $_GET['campeon_id'] : 0;
if ($campeonId <= 0) {
    header('Location: campeones.php?error=Campeon invalido');
    exit;
}

$stmtCampeon = $conn->prepare("SELECT id, nombre, rol, imagen FROM campeones WHERE id = ?");
$stmtCampeon->bind_param("i", $campeonId);
$stmtCampeon->execute();
$campeon = $stmtCampeon->get_result()->fetch_assoc();
$stmtCampeon->close();

if (!$campeon) {
    header('Location: campeones.php?error=Campeon no encontrado');
    exit;
}

$items = [];
$resItems = $conn->query("SELECT id, nombre, imagen FROM items ORDER BY nombre ASC");
if ($resItems) {
    while ($item = $resItems->fetch_assoc()) {
        $items[] = $item;
    }
}

$builds = [];
$buildPositions = [];
$stmtBuilds = $conn->prepare("SELECT id, nombre, rol, descripcion FROM champion_builds WHERE campeon_id = ? ORDER BY actualizado_en DESC, id DESC");
$stmtBuilds->bind_param("i", $campeonId);
$stmtBuilds->execute();
$resBuilds = $stmtBuilds->get_result();
while ($build = $resBuilds->fetch_assoc()) {
    $build['items'] = [];
    $buildPositions[(int) $build['id']] = count($builds);
    $builds[] = $build;
}
$stmtBuilds->close();

if ($builds) {
    $stmtBuildItems = $conn->prepare("SELECT bi.build_id, bi.item_id, i.nombre, i.imagen, bi.orden
                                      FROM champion_build_items bi
                                      INNER JOIN champion_builds b ON b.id = bi.build_id
                                      INNER JOIN items i ON i.id = bi.item_id
                                      WHERE b.campeon_id = ?
                                      ORDER BY bi.build_id ASC, bi.orden ASC");
    $stmtBuildItems->bind_param("i", $campeonId);
    $stmtBuildItems->execute();
    $resBuildItems = $stmtBuildItems->get_result();
    while ($item = $resBuildItems->fetch_assoc()) {
        $buildId = (int) $item['build_id'];
        if (isset($buildPositions[$buildId])) {
            unset($item['build_id']);
            $builds[$buildPositions[$buildId]]['items'][] = $item;
        }
    }
    $stmtBuildItems->close();
}

foreach ($builds as &$build) {
    $build['alternatives'] = [];
}
unset($build);
if ($builds) {
    $stmtAlternatives = $conn->prepare("SELECT bia.build_id, bia.item_id, bia.orden, i.nombre, i.imagen
                                        FROM champion_build_item_alternatives bia
                                        INNER JOIN champion_builds b ON b.id = bia.build_id
                                        INNER JOIN items i ON i.id = bia.item_id
                                        WHERE b.campeon_id = ?
                                        ORDER BY bia.build_id ASC, bia.orden ASC, bia.id ASC");
    $stmtAlternatives->bind_param('i', $campeonId);
    $stmtAlternatives->execute();
    $resAlternatives = $stmtAlternatives->get_result();
    while ($alternative = $resAlternatives->fetch_assoc()) {
        $buildId = (int) $alternative['build_id'];
        if (isset($buildPositions[$buildId])) {
            unset($alternative['build_id']);
            $builds[$buildPositions[$buildId]]['alternatives'][] = $alternative;
        }
    }
    $stmtAlternatives->close();
}

$editBuildId = isset($_GET['edit_id']) ? (int) $_GET['edit_id'] : 0;
$editBuild = null;
if ($editBuildId > 0 && isset($buildPositions[$editBuildId])) {
    $editBuild = $builds[$buildPositions[$editBuildId]];
}
$selectedItems = [];
$selectedAlternatives = [];
if ($editBuild) {
    foreach ($editBuild['items'] as $item) {
        $selectedItems[(int) $item['orden']] = (int) $item['item_id'];
    }
    foreach ($editBuild['alternatives'] as $item) {
        $selectedAlternatives[(int) $item['orden']] = (int) $item['item_id'];
    }
}

$mensajeExito = isset($_GET['ok']) ? trim($_GET['ok']) : '';
$mensajeError = isset($_GET['error']) ? trim($_GET['error']) : '';
?>

<section class="build-admin-page">
    <div class="build-admin-hero">
        <div>
            <p class="champions-eyebrow">Builds</p>
            <h1 class="titulo"><?php echo htmlspecialchars($campeon['nombre']); ?></h1>
            <p class="champions-subtitle">Crea builds con orden de items, rol y una nota breve para orientar al jugador.</p>
        </div>
        <img src="<?php echo htmlspecialchars($campeon['imagen']); ?>" alt="<?php echo htmlspecialchars($campeon['nombre']); ?>" decoding="async">
    </div>

    <?php if ($mensajeExito !== ''): ?>
        <p class="success meta-feedback"><?php echo htmlspecialchars($mensajeExito); ?></p>
    <?php endif; ?>
    <?php if ($mensajeError !== ''): ?>
        <p class="error meta-feedback"><?php echo htmlspecialchars($mensajeError); ?></p>
    <?php endif; ?>

    <div class="build-admin-grid">
        <form action="guardarConfiguracion.php" method="POST" class="champion-form-card build-form-card">
            <input type="hidden" name="campeon_id" value="<?php echo $campeonId; ?>">
            <input type="hidden" name="build_id" value="<?php echo (int) ($editBuild['id'] ?? 0); ?>">

            <div class="champion-form-card-head">
                <span class="form-step">01</span>
                <div>
                    <h2><?php echo $editBuild ? 'Editar build' : 'Nueva build'; ?></h2>
                    <p>Selecciona la ruta principal y, solo cuando sea necesario, una alternativa situacional por espacio.</p>
                </div>
            </div>

            <div class="form-grid-2">
                <div class="grupo-formulario">
                    <label for="nombre">Nombre de la build</label>
                    <input type="text" id="nombre" name="nombre" value="<?php echo htmlspecialchars($editBuild['nombre'] ?? ''); ?>" placeholder="Ej: Burst AP" required>
                </div>
                <div class="grupo-formulario">
                    <label for="rol">Rol</label>
                    <input type="text" id="rol" name="rol" value="<?php echo htmlspecialchars($editBuild['rol'] ?? $campeon['rol']); ?>" placeholder="Ej: mid">
                </div>
            </div>

            <div class="grupo-formulario">
                <label for="descripcion">Descripcion</label>
                <textarea id="descripcion" name="descripcion" rows="3" placeholder="Cuando usar esta build..."><?php echo htmlspecialchars($editBuild['descripcion'] ?? ''); ?></textarea>
            </div>

            <div class="build-item-slots">
                <?php for ($i = 1; $i <= 6; $i++): ?>
                    <div class="grupo-formulario">
                        <label for="item_<?php echo $i; ?>">Item <?php echo $i; ?></label>
                        <div class="build-item-picker" data-build-item-picker>
                            <input type="search" id="item_search_<?php echo $i; ?>" data-build-item-option-search placeholder="Buscar por nombre..." aria-label="Buscar item para el espacio <?php echo $i; ?>" autocomplete="off">
                            <select id="item_<?php echo $i; ?>" name="items[<?php echo $i; ?>]" data-build-item-select>
                                <option value="">Sin item</option>
                                <?php foreach ($items as $item): ?>
                                    <option value="<?php echo (int) $item['id']; ?>" <?php echo ($selectedItems[$i] ?? 0) === (int) $item['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($item['nombre']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <label class="build-alternative-label" for="alternative_<?php echo $i; ?>">Alternativa situacional</label>
                            <select id="alternative_<?php echo $i; ?>" name="alternatives[<?php echo $i; ?>]" data-build-item-select>
                                <option value="">Sin alternativa</option>
                                <?php foreach ($items as $item): ?>
                                    <option value="<?php echo (int) $item['id']; ?>" <?php echo ($selectedAlternatives[$i] ?? 0) === (int) $item['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($item['nombre']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small data-build-item-result aria-live="polite"><?php echo count($items); ?> disponibles</small>
                        </div>
                    </div>
                <?php endfor; ?>
            </div>

            <div class="acciones-formulario champion-editor-actions build-form-actions">
                <button type="submit" class="btn-guardar"><?php echo $editBuild ? 'Actualizar build' : 'Guardar build'; ?></button>
                <a href="detalleCampeon.php?id=<?php echo $campeonId; ?>" class="btn-cancelar">Volver al detalle</a>
            </div>
        </form>

        <section class="champion-form-card build-list-card">
            <div class="champion-form-card-head">
                <span class="form-step">02</span>
                <div>
                    <h2>Builds existentes</h2>
                    <p><?php echo count($builds); ?> builds registradas.</p>
                </div>
            </div>

            <div class="build-list">
                <?php if (empty($builds)): ?>
                    <p class="no-data">Todavia no hay builds para este campeon.</p>
                <?php endif; ?>

                <?php foreach ($builds as $build): ?>
                    <article class="build-card">
                        <div class="build-card-head">
                            <div>
                                <?php $buildRoleIcons = build_role_icon_keys($build['rol'] ?? ''); ?>
                                <span class="build-role-line">
                                    <?php foreach ($buildRoleIcons as $roleIcon): ?>
                                        <img src="<?php echo asset_url('assets/roles/' . $roleIcon . '.svg'); ?>" alt="<?php echo htmlspecialchars(build_role_icon_label($roleIcon)); ?>" width="21" height="21" loading="lazy">
                                    <?php endforeach; ?>
                                    <span><?php echo htmlspecialchars($build['rol'] ?: 'General'); ?></span>
                                </span>
                                <h3><?php echo htmlspecialchars($build['nombre']); ?></h3>
                            </div>
                            <div class="build-list-actions">
                                <a class="btn-editar" href="gestionarConfiguraciones.php?campeon_id=<?php echo $campeonId; ?>&edit_id=<?php echo (int) $build['id']; ?>">Editar</a>
                                <a class="btn-eliminar" href="eliminarConfiguracion.php?id=<?php echo (int) $build['id']; ?>&campeon_id=<?php echo $campeonId; ?>" onclick="return confirm('Eliminar esta build?');">Eliminar</a>
                            </div>
                        </div>
                        <?php if (!empty($build['descripcion'])): ?>
                            <p><?php echo htmlspecialchars($build['descripcion']); ?></p>
                        <?php endif; ?>
                        <div class="build-items-row">
                            <?php foreach ($build['items'] as $item): ?>
                                <div class="build-item-mini">
                                    <img src="<?php echo htmlspecialchars($item['imagen']); ?>" alt="<?php echo htmlspecialchars($item['nombre']); ?>" loading="lazy" decoding="async">
                                    <span><?php echo (int) $item['orden']; ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
</section>

<script src="<?php echo asset_url('js/administrar-configuraciones.js'); ?>" defer></script>

<?php include 'componentes/pie.php'; ?>
