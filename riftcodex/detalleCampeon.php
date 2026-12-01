<?php
include 'conexion.php';
include 'componentes/encabezado.php';
require_once 'servicios/analisis_campeon.php';
require_once 'servicios/kits_campeon.php';
require_once 'componentes/iconos_roles.php';
require_once 'servicios/fondo_campeon.php';

$esAdmin = is_admin();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    header('Location: campeones.php?error=Campeon invalido');
    exit;
}

$stmtCampeon = $conn->prepare("SELECT * FROM campeones WHERE id = ?");
$stmtCampeon->bind_param("i", $id);
$stmtCampeon->execute();
$campeon = $stmtCampeon->get_result()->fetch_assoc();
$stmtCampeon->close();

if (!$campeon) {
    header('Location: campeones.php?error=Campeon no encontrado');
    exit;
}

$imagenIcono = trim($campeon['imagen_icono'] ?? '') ?: $campeon['imagen'];
$imagenFondo = obtener_fondo_detalle_campeon($campeon);

$countersData = [];
$stmtCounters = $conn->prepare("SELECT c.id, c.nombre, c.rol, COALESCE(NULLIF(c.imagen_icono, ''), c.imagen) AS imagen_rostro FROM campeon_counters cc
                                INNER JOIN campeones c ON cc.counter_id = c.id
                                WHERE cc.campeon_id = ?
                                ORDER BY c.nombre ASC");
$stmtCounters->bind_param("i", $id);
$stmtCounters->execute();
$resCounters = $stmtCounters->get_result();
while ($counter = $resCounters->fetch_assoc()) {
    $countersData[] = $counter;
}
$stmtCounters->close();

$fuertesData = [];
$stmtFuertes = $conn->prepare("SELECT c.id, c.nombre, c.rol, COALESCE(NULLIF(c.imagen_icono, ''), c.imagen) AS imagen_rostro FROM campeon_fuertes cf
                               INNER JOIN campeones c ON cf.fuerte_id = c.id
                               WHERE cf.campeon_id = ?
                               ORDER BY c.nombre ASC");
$stmtFuertes->bind_param("i", $id);
$stmtFuertes->execute();
$resFuertes = $stmtFuertes->get_result();
while ($fuerte = $resFuertes->fetch_assoc()) {
    $fuertesData[] = $fuerte;
}
$stmtFuertes->close();

$builds = [];
$buildTablesReady = true;
$buildPositions = [];
$stmtBuilds = $conn->prepare("SELECT id, nombre, rol, descripcion FROM champion_builds WHERE campeon_id = ? ORDER BY actualizado_en DESC, id DESC");
$stmtBuilds->bind_param("i", $id);
$stmtBuilds->execute();
$resBuilds = $stmtBuilds->get_result();
while ($build = $resBuilds->fetch_assoc()) {
    $build['items'] = [];
    $build['alternatives'] = [];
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
    $stmtBuildItems->bind_param("i", $id);
    $stmtBuildItems->execute();
    $resBuildItems = $stmtBuildItems->get_result();
    while ($buildItem = $resBuildItems->fetch_assoc()) {
        $buildId = (int) $buildItem['build_id'];
        if (isset($buildPositions[$buildId])) {
            unset($buildItem['build_id']);
            $builds[$buildPositions[$buildId]]['items'][] = $buildItem;
        }
    }
    $stmtBuildItems->close();

    $stmtBuildAlternatives = $conn->prepare("SELECT bia.build_id, bia.item_id, bia.orden, i.nombre, i.imagen
                                             FROM champion_build_item_alternatives bia
                                             INNER JOIN champion_builds b ON b.id = bia.build_id
                                             INNER JOIN items i ON i.id = bia.item_id
                                             WHERE b.campeon_id = ?
                                             ORDER BY bia.build_id ASC, bia.orden ASC, bia.id ASC");
    $stmtBuildAlternatives->bind_param('i', $id);
    $stmtBuildAlternatives->execute();
    $resBuildAlternatives = $stmtBuildAlternatives->get_result();
    while ($alternative = $resBuildAlternatives->fetch_assoc()) {
        $buildId = (int) $alternative['build_id'];
        if (isset($buildPositions[$buildId])) {
            unset($alternative['build_id']);
            $builds[$buildPositions[$buildId]]['alternatives'][] = $alternative;
        }
    }
    $stmtBuildAlternatives->close();
}

$habilidadesData = [];
$habilidadEtiquetas = [
    'p' => 'Pasiva',
    'q' => 'Q',
    'w' => 'W',
    'e' => 'E',
    'r' => 'R'
];
$tiposEfectoHabilidad = champion_effect_types();
$aplicacionesEfectoHabilidad = champion_effect_applications();
$descripcionesMovilidad = champion_mobility_descriptions();
$habilidadesPorId = [];
$stmtHabilidades = $conn->prepare("SELECT id, slot, nombre, imagen, descripcion, movilidad, antimovilidad
                                   FROM champion_abilities
                                   WHERE campeon_id = ?
                                   ORDER BY FIELD(slot, 'p', 'q', 'w', 'e', 'r')");
$stmtHabilidades->bind_param('i', $id);
$stmtHabilidades->execute();
$resHabilidades = $stmtHabilidades->get_result();
while ($habilidad = $resHabilidades->fetch_assoc()) {
    $slot = strtolower(trim((string) ($habilidad['slot'] ?? '')));
    if (isset($habilidadEtiquetas[$slot])) {
        $habilidad['slot'] = $slot;
        $habilidad['effects'] = [];
        $habilidadesPorId[(int) $habilidad['id']] = count($habilidadesData);
        $habilidadesData[] = $habilidad;
    }
}
$stmtHabilidades->close();

$stmtEfectosHabilidad = $conn->prepare("SELECT cae.habilidad_id, cae.tipo, cae.aplicacion, cae.es_condicional, cae.condicion
                                        FROM champion_ability_effects cae
                                        INNER JOIN champion_abilities ca ON ca.id = cae.habilidad_id
                                        WHERE ca.campeon_id = ?
                                        ORDER BY cae.id ASC");
$stmtEfectosHabilidad->bind_param('i', $id);
$stmtEfectosHabilidad->execute();
$resEfectosHabilidad = $stmtEfectosHabilidad->get_result();
while ($efecto = $resEfectosHabilidad->fetch_assoc()) {
    $habilidadId = (int) $efecto['habilidad_id'];
    if (isset($habilidadesPorId[$habilidadId])) {
        unset($efecto['habilidad_id']);
        $habilidadesData[$habilidadesPorId[$habilidadId]]['effects'][] = $efecto;
    }
}
$stmtEfectosHabilidad->close();

$habilidadesData = array_values(array_filter($habilidadesData, function ($habilidad) {
    return trim((string) ($habilidad['nombre'] ?? '')) !== '';
}));

$kitsHabilidadPublicos = [[
    'key' => 'principal',
    'nombre' => 'Kit principal',
    'abilities' => $habilidadesData
]];
foreach (champion_kits_load($conn, $id) as $kitAlternativo) {
    $nombreKit = trim((string) ($kitAlternativo['nombre'] ?? ''));
    if ($nombreKit === '') {
        continue;
    }
    $habilidadesKit = [];
    foreach ((array) ($kitAlternativo['abilities'] ?? []) as $slot => $habilidad) {
        if (!isset($habilidadEtiquetas[$slot]) || trim((string) ($habilidad['nombre'] ?? '')) === '') {
            continue;
        }
        $habilidad['slot'] = $slot;
        $habilidadesKit[] = $habilidad;
    }
    if (!empty($habilidadesKit)) {
        $kitsHabilidadPublicos[] = [
            'key' => 'kit-' . (int) $kitAlternativo['id'],
            'nombre' => $nombreKit,
            'abilities' => $habilidadesKit
        ];
    }
}

function render_habilidades_kit_publico($habilidades, $habilidadEtiquetas, $tiposEfectoHabilidad, $aplicacionesEfectoHabilidad, $descripcionesMovilidad) {
    echo '<div class="champion-abilities-public-grid">';
    foreach ($habilidades as $habilidad) {
        $slot = strtolower((string) ($habilidad['slot'] ?? ''));
        $nombre = trim((string) ($habilidad['nombre'] ?? ''));
        if ($nombre === '' || !isset($habilidadEtiquetas[$slot])) {
            continue;
        }
        $imagen = trim((string) ($habilidad['imagen'] ?? ''));
        $descripcion = trim((string) ($habilidad['descripcion'] ?? ''));
        $movilidad = max(0, min(3, (int) ($habilidad['movilidad'] ?? 0)));
        $tieneAntimovilidad = !empty($habilidad['antimovilidad']);
        $efectos = isset($habilidad['effects']) && is_array($habilidad['effects']) ? $habilidad['effects'] : [];
        echo '<article class="champion-ability-public-card">';
        echo '<div class="champion-ability-public-visual">';
        if ($imagen !== '') {
            echo '<img src="' . htmlspecialchars($imagen) . '" alt="Icono de ' . htmlspecialchars($nombre) . '" width="54" height="54" loading="lazy" decoding="async">';
        } else {
            echo '<span aria-hidden="true">' . htmlspecialchars($habilidadEtiquetas[$slot]) . '</span>';
        }
        echo '</div><div class="champion-ability-public-copy">';
        echo '<span>' . htmlspecialchars($habilidadEtiquetas[$slot]) . '</span><h3>' . htmlspecialchars($nombre) . '</h3>';
        if ($slot === 'p' && $descripcion !== '') {
            echo '<p>' . nl2br(htmlspecialchars($descripcion)) . '</p>';
        }
        if (!empty($efectos) || $movilidad > 0 || $tieneAntimovilidad) {
            echo '<div class="champion-ability-tags" aria-label="Caracteristicas de la habilidad">';
            foreach ($efectos as $efecto) {
                $tipo = strtolower((string) ($efecto['tipo'] ?? ''));
                $aplicacion = strtolower((string) ($efecto['aplicacion'] ?? ''));
                $etiquetaTipo = $tiposEfectoHabilidad[$tipo]['label'] ?? ucfirst($tipo);
                $etiquetaAplicacion = $aplicacionesEfectoHabilidad[$aplicacion] ?? ucfirst($aplicacion);
                $condicion = trim((string) ($efecto['condicion'] ?? ''));
                $titulo = !empty($efecto['es_condicional']) && $condicion !== '' ? ' title="' . htmlspecialchars('Condicion: ' . $condicion) . '"' : '';
                echo '<span class="ability-tag control"' . $titulo . '>' . htmlspecialchars($etiquetaTipo . ' · ' . $etiquetaAplicacion) . '</span>';
            }
            if ($movilidad > 0) echo '<span class="ability-tag mobility">Movilidad ' . $movilidad . '</span>';
            if ($tieneAntimovilidad) echo '<span class="ability-tag anti-mobility">Antimovilidad</span>';
            echo '</div>';
        }
        if ($movilidad > 0) echo '<p class="champion-ability-note"><strong>Movilidad:</strong> ' . htmlspecialchars($descripcionesMovilidad[$movilidad]) . '</p>';
        if ($tieneAntimovilidad) echo '<p class="champion-ability-note"><strong>Antimovilidad:</strong> Puede limitar o detener los desplazamientos enemigos.</p>';
        echo '</div></article>';
    }
    echo '</div>';
}
?>

<section class="champion-detail-page">
    <section class="champion-detail-hero">
        <div class="champion-detail-visual" aria-hidden="true">
            <img class="champion-detail-background" src="<?php echo htmlspecialchars($imagenFondo); ?>" alt="" fetchpriority="high" decoding="async">
            <span class="champion-detail-image-fade"></span>
        </div>
        <span class="champion-detail-overlay" aria-hidden="true"></span>

        <div class="champion-detail-copy">
            <div class="champion-detail-identity">
                <img class="champion-detail-portrait" src="<?php echo htmlspecialchars($imagenIcono); ?>" alt="Retrato de <?php echo htmlspecialchars($campeon['nombre']); ?>" decoding="async">
                <div>
                    <p class="champions-eyebrow">Detalle de campeon</p>
                    <h1><?php echo htmlspecialchars($campeon['nombre']); ?></h1>
                    <?php if (!empty($campeon['rol'])): ?>
                        <p class="champion-detail-role"><?php echo htmlspecialchars($campeon['rol']); ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="champion-detail-stats">
                <div>
                    <span>Debil contra</span>
                    <strong><?php echo count($countersData); ?></strong>
                </div>
                <div>
                    <span>Fuerte contra</span>
                    <strong><?php echo count($fuertesData); ?></strong>
                </div>
                <div>
                    <span>Builds</span>
                    <strong><?php echo count($builds); ?></strong>
                </div>
            </div>
        </div>
    </section>

    <section class="champion-detail-grid">
        <article class="detail-panel danger-panel">
            <div class="detail-panel-head relation-panel-head">
                <div>
                    <span>Riesgo</span>
                    <h2>Debil contra</h2>
                </div>
                <strong class="relation-count"><?php echo count($countersData); ?></strong>
            </div>
            <div class="champion-relations-grid">
                <?php if (empty($countersData)): ?>
                    <p class="relation-empty">No hay amenazas registradas para este campeon.</p>
                <?php endif; ?>
                <?php foreach ($countersData as $counter): ?>
                    <a class="champion-relation-card" href="detalleCampeon.php?id=<?php echo (int) $counter['id']; ?>">
                        <img src="<?php echo htmlspecialchars($counter['imagen_rostro']); ?>" alt="Retrato de <?php echo htmlspecialchars($counter['nombre']); ?>" loading="lazy" decoding="async">
                        <span class="champion-relation-copy">
                            <strong><?php echo htmlspecialchars($counter['nombre']); ?></strong>
                            <small><?php echo htmlspecialchars($counter['rol'] ?: 'Sin rol'); ?></small>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        </article>

        <article class="detail-panel strength-panel">
            <div class="detail-panel-head relation-panel-head">
                <div>
                    <span>Ventaja</span>
                    <h2>Fuerte contra</h2>
                </div>
                <strong class="relation-count"><?php echo count($fuertesData); ?></strong>
            </div>
            <div class="champion-relations-grid">
                <?php if (empty($fuertesData)): ?>
                    <p class="relation-empty">No hay ventajas registradas para este campeon.</p>
                <?php endif; ?>
                <?php foreach ($fuertesData as $fuerte): ?>
                    <a class="champion-relation-card" href="detalleCampeon.php?id=<?php echo (int) $fuerte['id']; ?>">
                        <img src="<?php echo htmlspecialchars($fuerte['imagen_rostro']); ?>" alt="Retrato de <?php echo htmlspecialchars($fuerte['nombre']); ?>" loading="lazy" decoding="async">
                        <span class="champion-relation-copy">
                            <strong><?php echo htmlspecialchars($fuerte['nombre']); ?></strong>
                            <small><?php echo htmlspecialchars($fuerte['rol'] ?: 'Sin rol'); ?></small>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        </article>

        <article class="detail-panel champion-abilities-panel">
            <div class="detail-panel-head relation-panel-head">
                <div>
                    <span>Kit</span>
                    <h2>Habilidades</h2>
                </div>
                <div class="detail-panel-head-actions">
                    <?php if ($esAdmin): ?><a class="btn-editar" href="gestionarKits.php?campeon_id=<?php echo (int) $id; ?>">Gestionar kits</a><?php endif; ?>
                    <strong class="relation-count" data-ability-kit-count><?php echo count($habilidadesData); ?></strong>
                </div>
            </div>

            <?php if (count($kitsHabilidadPublicos) > 1): ?>
                <div class="ability-kit-tabs" role="tablist" aria-label="Kits de habilidades">
                    <?php foreach ($kitsHabilidadPublicos as $kitIndex => $kitPublico): ?>
                        <button type="button" role="tab" class="ability-kit-tab <?php echo $kitIndex === 0 ? 'is-active' : ''; ?>" data-ability-kit-target="<?php echo htmlspecialchars($kitPublico['key']); ?>" data-ability-count="<?php echo count($kitPublico['abilities']); ?>" aria-selected="<?php echo $kitIndex === 0 ? 'true' : 'false'; ?>"><?php echo htmlspecialchars($kitPublico['nombre']); ?></button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php foreach ($kitsHabilidadPublicos as $kitIndex => $kitPublico): ?>
                <section class="ability-kit-panel <?php echo $kitIndex === 0 ? 'is-active' : ''; ?>" data-ability-kit-panel="<?php echo htmlspecialchars($kitPublico['key']); ?>" <?php echo $kitIndex === 0 ? '' : 'hidden'; ?>>
                    <?php if (empty($kitPublico['abilities'])): ?>
                        <p class="no-data">Todavia no hay habilidades con nombre en este kit.</p>
                    <?php else: ?>
                        <?php render_habilidades_kit_publico($kitPublico['abilities'], $habilidadEtiquetas, $tiposEfectoHabilidad, $aplicacionesEfectoHabilidad, $descripcionesMovilidad); ?>
                    <?php endif; ?>
                </section>
            <?php endforeach; ?>
        </article>

        <article class="detail-panel builds-panel" id="builds">
            <div class="detail-panel-head builds-heading">
                <div>
                    <span>Ruta de compra</span>
                    <h2>Builds</h2>
                </div>
                <?php if ($esAdmin): ?>
                    <a href="gestionarConfiguraciones.php?campeon_id=<?php echo (int) $id; ?>" class="btn-editar">Agregar build</a>
                <?php endif; ?>
            </div>

            <div class="builds-grid">
                <?php if (!$buildTablesReady): ?>
                    <p class="no-data">Las tablas de builds aun no estan instaladas. Un administrador puede ejecutar Migraciones.</p>
                <?php elseif (empty($builds)): ?>
                    <p class="no-data">No hay builds registradas para este campeon</p>
                <?php endif; ?>

                <?php foreach ($builds as $build): ?>
                    <?php
                    $buildItemsByOrder = [];
                    foreach ($build['items'] as $buildItem) {
                        $buildItemsByOrder[(int) $buildItem['orden']] = $buildItem;
                    }
                    ?>
                    <article class="build-card public-build-card">
                        <div class="build-card-head">
                            <div>
                                <?php $buildRoleIcons = build_role_icon_keys($build['rol'] ?? ''); ?>
                                <span class="build-role-line">
                                    <?php foreach ($buildRoleIcons as $roleIcon): ?>
                                        <img src="<?php echo asset_url('assets/roles/' . $roleIcon . '.svg'); ?>" alt="<?php echo htmlspecialchars(build_role_icon_label($roleIcon)); ?>" width="21" height="21" loading="lazy">
                                    <?php endforeach; ?>
                                    <span><?php echo htmlspecialchars($build['rol'] ?: 'General'); ?></span>
                                </span>
                                <?php if (!empty($build['alternatives'])): ?>
                                    <details class="public-build-alternatives">
                                        <summary><h3><?php echo htmlspecialchars($build['nombre']); ?></h3><span class="build-alternative-arrow" aria-hidden="true"></span></summary>
                                        <div class="public-build-alternative-list">
                                            <?php foreach ($build['alternatives'] as $alternative): ?>
                                                <?php $baseItem = $buildItemsByOrder[(int) $alternative['orden']] ?? null; ?>
                                                <div class="public-build-alternative-row">
                                                    <small>Item <?php echo (int) $alternative['orden']; ?></small>
                                                    <?php if ($baseItem): ?>
                                                        <img src="<?php echo htmlspecialchars($baseItem['imagen']); ?>" alt="<?php echo htmlspecialchars($baseItem['nombre']); ?>" width="32" height="32" loading="lazy" decoding="async">
                                                        <span aria-hidden="true">→</span>
                                                    <?php endif; ?>
                                                    <img src="<?php echo htmlspecialchars($alternative['imagen']); ?>" alt="Alternativa: <?php echo htmlspecialchars($alternative['nombre']); ?>" width="32" height="32" loading="lazy" decoding="async">
                                                    <strong><?php echo htmlspecialchars($alternative['nombre']); ?></strong>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </details>
                                <?php else: ?>
                                    <h3><?php echo htmlspecialchars($build['nombre']); ?></h3>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php if (!empty($build['descripcion'])): ?>
                            <p><?php echo htmlspecialchars($build['descripcion']); ?></p>
                        <?php endif; ?>
                        <div class="build-items-row">
                            <?php foreach ($build['items'] as $item): ?>
                                <div class="build-item-mini" title="<?php echo htmlspecialchars($item['nombre']); ?>">
                                    <img src="<?php echo htmlspecialchars($item['imagen']); ?>" alt="<?php echo htmlspecialchars($item['nombre']); ?>" loading="lazy" decoding="async">
                                    <span><?php echo (int) $item['orden']; ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </article>
    </section>

    <div class="champion-detail-actions">
        <?php if ($esAdmin): ?>
            <a href="editarCampeon.php?id=<?php echo $id; ?>" class="btn-editar">Editar campeon</a>
            <a href="gestionarConfiguraciones.php?campeon_id=<?php echo $id; ?>" class="btn-editar">Gestionar builds</a>
            <a href="gestionarKits.php?campeon_id=<?php echo $id; ?>" class="btn-editar">Gestionar kits</a>
        <?php endif; ?>
        <a href="campeones.php" class="btn-volver">Volver</a>
        <?php if ($esAdmin): ?>
            <a href="eliminarCampeon.php?id=<?php echo $id; ?>" class="btn-eliminar" onclick="return confirm('Seguro que deseas eliminar este campeon?')">Eliminar</a>
        <?php endif; ?>
    </div>
</section>

<script src="<?php echo asset_url('js/detalle-campeon.js'); ?>" defer></script>

<?php include 'componentes/pie.php'; ?>
