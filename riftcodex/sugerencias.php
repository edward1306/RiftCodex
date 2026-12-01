<?php
require_once __DIR__ . '/servicios/sesion.php';
include 'conexion.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: iniciarSesion.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];
$mensajeError = '';
$mensajeExito = '';

// Limpieza automatica: elimina sugerencias de mas de 7 dias para ahorrar espacio.
$conn->query("DELETE FROM sugerencias WHERE creado_en < (NOW() - INTERVAL 7 DAY)");
$conn->query("DELETE FROM sugerencias_bloqueos WHERE bloqueado_hasta IS NOT NULL AND bloqueado_hasta < NOW()");

$usuarioBloqueado = false;
$bloqueadoHasta = null;
$motivoBloqueo = '';
$maxSugerenciasDiarias = 3;
$sugerenciasHoy = 0;

$stmtBloqueo = $conn->prepare("SELECT bloqueado_hasta, motivo
                               FROM sugerencias_bloqueos
                               WHERE user_id = ?
                               LIMIT 1");
if ($stmtBloqueo) {
    $stmtBloqueo->bind_param("i", $user_id);
    $stmtBloqueo->execute();
    $resBloqueo = $stmtBloqueo->get_result();
    $filaBloqueo = $resBloqueo ? $resBloqueo->fetch_assoc() : null;
    if ($filaBloqueo) {
        $bloqueadoHasta = $filaBloqueo['bloqueado_hasta'];
        $motivoBloqueo = trim((string) ($filaBloqueo['motivo'] ?? ''));
        $usuarioBloqueado = $bloqueadoHasta === null || strtotime($bloqueadoHasta) > time();
    }
    $stmtBloqueo->close();
}

$stmtConteoHoy = $conn->prepare("SELECT COUNT(*) AS total
                                 FROM sugerencias
                                 WHERE user_id = ?
                                   AND creado_en >= CURDATE()
                                   AND creado_en < (CURDATE() + INTERVAL 1 DAY)");
if ($stmtConteoHoy) {
    $stmtConteoHoy->bind_param("i", $user_id);
    $stmtConteoHoy->execute();
    $resConteoHoy = $stmtConteoHoy->get_result();
    if ($resConteoHoy) {
        $filaConteoHoy = $resConteoHoy->fetch_assoc();
        $sugerenciasHoy = (int) ($filaConteoHoy['total'] ?? 0);
    }
    $stmtConteoHoy->close();
}

$limiteDiarioAlcanzado = $sugerenciasHoy >= $maxSugerenciasDiarias;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mensaje = trim($_POST['mensaje'] ?? '');

    if ($usuarioBloqueado) {
        if ($bloqueadoHasta === null) {
            $mensajeError = 'Tu acceso para enviar sugerencias fue bloqueado de forma permanente.';
        } else {
            $mensajeError = 'Tu acceso para enviar sugerencias esta bloqueado hasta ' . date('d/m/Y H:i', strtotime($bloqueadoHasta)) . '.';
        }

        if ($motivoBloqueo !== '') {
            $mensajeError .= ' Motivo: ' . $motivoBloqueo;
        }
    } elseif ($limiteDiarioAlcanzado) {
        $mensajeError = 'Ya alcanzaste el limite de 3 sugerencias hoy. Intenta nuevamente manana.';
    } elseif ($mensaje === '') {
        $mensajeError = 'Debes escribir una sugerencia.';
    } elseif (strlen($mensaje) > 2000) {
        $mensajeError = 'La sugerencia no puede superar los 2000 caracteres.';
    } else {
        $stmtInsert = $conn->prepare("INSERT INTO sugerencias (user_id, mensaje) VALUES (?, ?)");
        if ($stmtInsert) {
            $stmtInsert->bind_param("is", $user_id, $mensaje);
            if ($stmtInsert->execute()) {
                $mensajeExito = 'Sugerencia enviada correctamente.';
                $sugerenciasHoy++;
                $limiteDiarioAlcanzado = $sugerenciasHoy >= $maxSugerenciasDiarias;
            } else {
                $mensajeError = 'No se pudo guardar la sugerencia. Intentalo de nuevo.';
            }
            $stmtInsert->close();
        } else {
            $mensajeError = 'No se pudo preparar el guardado de la sugerencia.';
        }
    }
}

$stmtMarcarLeidas = $conn->prepare("UPDATE sugerencias
                                                                        SET respuesta_leida = 1
                                                                        WHERE user_id = ?
                                                                            AND respuesta_admin IS NOT NULL
                                                                            AND respuesta_leida = 0");
if ($stmtMarcarLeidas) {
        $stmtMarcarLeidas->bind_param("i", $user_id);
        $stmtMarcarLeidas->execute();
        $stmtMarcarLeidas->close();
}

$sugerenciasUsuario = [];
$stmtLista = $conn->prepare("SELECT id, mensaje, respuesta_admin, creado_en, respondida_en
                             FROM sugerencias
                             WHERE user_id = ?
                             ORDER BY creado_en DESC");
if ($stmtLista) {
    $stmtLista->bind_param("i", $user_id);
    $stmtLista->execute();
    $resLista = $stmtLista->get_result();
    while ($fila = $resLista->fetch_assoc()) {
        $sugerenciasUsuario[] = $fila;
    }
    $stmtLista->close();
}

?>

<?php include 'componentes/encabezado.php'; ?>

<section class="perfil-section">
    <div class="perfil-container sugerencias-container">
        <h2>Enviar sugerencias</h2>
        <p>Comparte mejoras para Rift Codex. Si el admin responde, la respuesta aparecera aqui.</p>

        <?php if ($mensajeError !== ''): ?>
            <p class="error"><?php echo htmlspecialchars($mensajeError); ?></p>
        <?php endif; ?>

        <?php if ($mensajeExito !== ''): ?>
            <p class="success"><?php echo htmlspecialchars($mensajeExito); ?></p>
        <?php endif; ?>

        <p class="perfil-filtro-ayuda">
            Limite diario: <?php echo (int) $sugerenciasHoy; ?>/<?php echo (int) $maxSugerenciasDiarias; ?> sugerencias enviadas hoy.
        </p>

        <?php if ($usuarioBloqueado): ?>
            <p class="error">
                <?php if ($bloqueadoHasta === null): ?>
                    No puedes enviar sugerencias porque tu acceso esta bloqueado de forma permanente.
                <?php else: ?>
                    No puedes enviar sugerencias hasta el <?php echo date('d/m/Y H:i', strtotime($bloqueadoHasta)); ?>.
                <?php endif; ?>
                <?php if ($motivoBloqueo !== ''): ?>
                    Motivo: <?php echo htmlspecialchars($motivoBloqueo); ?>
                <?php endif; ?>
            </p>
        <?php elseif ($limiteDiarioAlcanzado): ?>
            <p class="error">Ya alcanzaste el limite de 3 sugerencias hoy. Podras enviar mas manana.</p>
        <?php else: ?>
            <form method="POST" action="sugerencias.php" class="sugerencias-form">
                <label for="mensajeSugerencia">Tu sugerencia:</label>
                <textarea id="mensajeSugerencia" name="mensaje" maxlength="2000" placeholder="Escribe aqui tu idea o mejora..." required></textarea>
                <button type="submit" class="btn">Enviar sugerencia</button>
            </form>
        <?php endif; ?>

        <div class="perfil-stat-card sugerencias-list-card">
            <h3>Mis sugerencias</h3>
            <?php if (empty($sugerenciasUsuario)): ?>
                <p class="no-data">Aun no has enviado sugerencias.</p>
            <?php else: ?>
                <div class="sugerencias-list">
                    <?php foreach ($sugerenciasUsuario as $sugerencia): ?>
                        <article class="sugerencia-item">
                            <p class="sugerencia-meta">
                                Enviada: <?php echo date('d/m/Y H:i', strtotime($sugerencia['creado_en'])); ?>
                                <?php if (!empty($sugerencia['respuesta_admin'])): ?>
                                    <span class="perfil-resultado resultado-ganaste">Respondida</span>
                                <?php else: ?>
                                    <span class="perfil-resultado resultado-perdiste">Pendiente</span>
                                <?php endif; ?>
                            </p>
                            <p class="sugerencia-texto"><?php echo nl2br(htmlspecialchars($sugerencia['mensaje'])); ?></p>

                            <?php if (!empty($sugerencia['respuesta_admin'])): ?>
                                <div class="sugerencia-respuesta-admin">
                                    <strong>Respuesta del admin:</strong>
                                    <p><?php echo nl2br(htmlspecialchars($sugerencia['respuesta_admin'])); ?></p>
                                    <?php if (!empty($sugerencia['respondida_en'])): ?>
                                        <p class="perfil-fecha">Respondida el <?php echo date('d/m/Y H:i', strtotime($sugerencia['respondida_en'])); ?></p>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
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
