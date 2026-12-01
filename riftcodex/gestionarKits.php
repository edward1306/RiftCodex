<?php
require_once 'servicios/autorizacion.php';
require_admin('iniciarSesion.php');
include 'conexion.php';
require_once 'servicios/kits_campeon.php';

$campeonId = isset($_GET['campeon_id']) ? (int) $_GET['campeon_id'] : 0;
$kitId = isset($_GET['kit_id']) ? (int) $_GET['kit_id'] : 0;
$stmt = $conn->prepare('SELECT id, nombre, imagen FROM campeones WHERE id = ?');
$stmt->bind_param('i', $campeonId);
$stmt->execute();
$campeon = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$campeon) {
    header('Location: campeones.php?error=Campeon no encontrado');
    exit;
}

$kits = champion_kits_load($conn, $campeonId);
$kitActual = $kitId > 0 ? champion_kit_find($conn, $campeonId, $kitId) : null;
$abilityValues = $kitActual['abilities'] ?? champion_analysis_defaults()['abilities'];
$mensajeError = trim((string) ($_GET['error'] ?? ''));
$mensajeExito = trim((string) ($_GET['ok'] ?? ''));
include 'componentes/encabezado.php';
?>

<section class="build-admin-page transformation-kit-page">
    <div class="build-admin-hero">
        <div>
            <p class="champions-eyebrow">Transformaciones</p>
            <h1 class="titulo"><?php echo htmlspecialchars($campeon['nombre']); ?></h1>
            <p class="champions-subtitle">Crea kits adicionales y asigna cualquier nombre a la forma, arma o transformacion.</p>
        </div>
        <img src="<?php echo htmlspecialchars($campeon['imagen']); ?>" alt="<?php echo htmlspecialchars($campeon['nombre']); ?>" decoding="async">
    </div>

    <?php if ($mensajeExito !== ''): ?><p class="success meta-feedback"><?php echo htmlspecialchars($mensajeExito); ?></p><?php endif; ?>
    <?php if ($mensajeError !== ''): ?><p class="error meta-feedback"><?php echo htmlspecialchars($mensajeError); ?></p><?php endif; ?>

    <form action="guardarKit.php" method="POST" class="champion-form-card transformation-kit-form">
        <input type="hidden" name="campeon_id" value="<?php echo $campeonId; ?>">
        <input type="hidden" name="kit_id" value="<?php echo (int) ($kitActual['id'] ?? 0); ?>">
        <div class="champion-form-card-head">
            <span class="form-step"><?php echo $kitActual ? 'ED' : 'N'; ?></span>
            <div>
                <h2><?php echo $kitActual ? 'Editar kit' : 'Nuevo kit alternativo'; ?></h2>
                <p>Un kit o una habilidad sin nombre no apareceran en el detalle publico.</p>
            </div>
        </div>
        <div class="grupo-formulario">
            <label for="kit_nombre">Nombre de la transformacion o forma</label>
            <input type="text" id="kit_nombre" name="nombre" maxlength="100" value="<?php echo htmlspecialchars($kitActual['nombre'] ?? ''); ?>" placeholder="Ej: Forma dragon, Martillo, Arma secundaria..." required>
        </div>
        <?php include 'componentes/campos_kit_campeon.php'; ?>
        <div class="acciones-formulario build-form-actions">
            <button type="submit" class="btn-guardar"><?php echo $kitActual ? 'Guardar cambios' : 'Crear kit'; ?></button>
            <a href="detalleCampeon.php?id=<?php echo $campeonId; ?>" class="btn-cancelar">Volver al detalle</a>
        </div>
    </form>

    <section class="champion-form-card transformation-kit-list">
        <div class="champion-form-card-head"><span class="form-step"><?php echo count($kits); ?></span><div><h2>Kits alternativos</h2><p>El kit principal se edita desde Editar Campeon.</p></div></div>
        <?php if (empty($kits)): ?><p class="no-data">No hay transformaciones registradas.</p><?php endif; ?>
        <?php foreach ($kits as $kit): ?>
            <article class="transformation-kit-list-item">
                <strong><?php echo htmlspecialchars($kit['nombre']); ?></strong>
                <div>
                    <a class="btn-editar" href="gestionarKits.php?campeon_id=<?php echo $campeonId; ?>&kit_id=<?php echo (int) $kit['id']; ?>">Editar</a>
                    <form action="eliminarKit.php" method="POST" onsubmit="return confirm('Eliminar este kit alternativo?');">
                        <input type="hidden" name="campeon_id" value="<?php echo $campeonId; ?>">
                        <input type="hidden" name="kit_id" value="<?php echo (int) $kit['id']; ?>">
                        <button type="submit" class="btn-eliminar">Eliminar</button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </section>
</section>

<script src="<?php echo asset_url('js/editor-campeon.js'); ?>" defer></script>
<?php include 'componentes/pie.php'; ?>
