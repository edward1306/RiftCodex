<?php
require_once __DIR__ . '/servicios/sesion.php';
include 'servicios/autorizacion.php';
include 'conexion.php';

require_admin();

$adminId = (int) $_SESSION['user_id'];
$mensajeError = '';
$mensajeExito = '';

// Limpieza automatica: elimina sugerencias de mas de 7 dias para ahorrar espacio.
$conn->query("DELETE FROM sugerencias WHERE creado_en < (NOW() - INTERVAL 7 DAY)");
$conn->query("DELETE FROM sugerencias_bloqueos WHERE bloqueado_hasta IS NOT NULL AND bloqueado_hasta < NOW()");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $sugerenciaId = isset($_POST['sugerencia_id']) ? (int) $_POST['sugerencia_id'] : 0;
    $usuarioObjetivoId = isset($_POST['usuario_id']) ? (int) $_POST['usuario_id'] : 0;

    if ($accion === 'eliminar') {
        if ($sugerenciaId <= 0) {
            $mensajeError = 'Sugerencia invalida.';
        }

        if ($mensajeError !== '') {
            // no-op
        } else {
        $stmtDelete = $conn->prepare("DELETE FROM sugerencias WHERE id = ?");
        if ($stmtDelete) {
            $stmtDelete->bind_param("i", $sugerenciaId);
            if ($stmtDelete->execute()) {
                $mensajeExito = 'Sugerencia eliminada.';
            } else {
                $mensajeError = 'No se pudo eliminar la sugerencia.';
            }
            $stmtDelete->close();
        } else {
            $mensajeError = 'No se pudo preparar la eliminacion.';
        }
        }
    } elseif ($accion === 'responder') {
        if ($sugerenciaId <= 0) {
            $mensajeError = 'Sugerencia invalida.';
        }

        $respuesta = trim($_POST['respuesta_admin'] ?? '');

        if ($mensajeError === '' && $respuesta === '') {
            $mensajeError = 'Debes escribir una respuesta.';
        } elseif ($mensajeError === '' && strlen($respuesta) > 2000) {
            $mensajeError = 'La respuesta no puede superar los 2000 caracteres.';
        } elseif ($mensajeError === '') {
            $stmtRespuesta = $conn->prepare("UPDATE sugerencias
                                            SET respuesta_admin = ?, respuesta_leida = 0, respondida_por = ?, respondida_en = NOW()
                                            WHERE id = ?");
            if ($stmtRespuesta) {
                $stmtRespuesta->bind_param("sii", $respuesta, $adminId, $sugerenciaId);
                if ($stmtRespuesta->execute()) {
                    $mensajeExito = 'Respuesta guardada correctamente.';
                } else {
                    $mensajeError = 'No se pudo guardar la respuesta.';
                }
                $stmtRespuesta->close();
            } else {
                $mensajeError = 'No se pudo preparar la respuesta.';
            }
        }
    } elseif ($accion === 'bloquear_usuario_7dias' || $accion === 'bloquear_usuario_permanente') {
        if ($usuarioObjetivoId <= 0) {
            $mensajeError = 'Usuario invalido para bloqueo.';
        } elseif ($usuarioObjetivoId === $adminId) {
            $mensajeError = 'No puedes bloquear tu propio usuario admin.';
        } else {
            $motivoBloqueo = trim($_POST['motivo_bloqueo'] ?? '');
            if ($accion === 'bloquear_usuario_7dias') {
                $bloqueadoHasta = date('Y-m-d H:i:s', strtotime('+7 days'));
                $sqlBloquear = "INSERT INTO sugerencias_bloqueos (user_id, bloqueado_hasta, motivo)
                                VALUES (?, ?, ?)
                                ON DUPLICATE KEY UPDATE bloqueado_hasta = VALUES(bloqueado_hasta), motivo = VALUES(motivo)";
                $stmtBloquear = $conn->prepare($sqlBloquear);
                if ($stmtBloquear) {
                    $stmtBloquear->bind_param("iss", $usuarioObjetivoId, $bloqueadoHasta, $motivoBloqueo);
                }
            } else {
                $sqlBloquear = "INSERT INTO sugerencias_bloqueos (user_id, bloqueado_hasta, motivo)
                                VALUES (?, NULL, ?)
                                ON DUPLICATE KEY UPDATE bloqueado_hasta = NULL, motivo = VALUES(motivo)";
                $stmtBloquear = $conn->prepare($sqlBloquear);
                if ($stmtBloquear) {
                    $stmtBloquear->bind_param("is", $usuarioObjetivoId, $motivoBloqueo);
                }
            }

            if ($stmtBloquear) {
                if ($stmtBloquear->execute()) {
                    $mensajeExito = $accion === 'bloquear_usuario_7dias'
                        ? 'Usuario bloqueado para enviar sugerencias por 7 dias.'
                        : 'Usuario bloqueado de forma permanente para enviar sugerencias.';
                } else {
                    $mensajeError = 'No se pudo aplicar el bloqueo al usuario.';
                }
                $stmtBloquear->close();
            } else {
                $mensajeError = 'No se pudo preparar el bloqueo del usuario.';
            }
        }
    } elseif ($accion === 'desbloquear_usuario') {
        if ($usuarioObjetivoId <= 0) {
            $mensajeError = 'Usuario invalido para desbloquear.';
        } else {
            $stmtDesbloquear = $conn->prepare("DELETE FROM sugerencias_bloqueos WHERE user_id = ?");
            if ($stmtDesbloquear) {
                $stmtDesbloquear->bind_param("i", $usuarioObjetivoId);
                if ($stmtDesbloquear->execute()) {
                    $mensajeExito = 'Usuario desbloqueado para enviar sugerencias.';
                } else {
                    $mensajeError = 'No se pudo desbloquear al usuario.';
                }
                $stmtDesbloquear->close();
            } else {
                $mensajeError = 'No se pudo preparar el desbloqueo del usuario.';
            }
        }
    }
}

$usuariosBloqueados = [];
$resBloqueados = $conn->query("SELECT sb.user_id, sb.bloqueado_hasta, sb.motivo, u.usuario
                               FROM sugerencias_bloqueos sb
                               JOIN usuarios u ON u.id = sb.user_id
                               ORDER BY sb.actualizado_en DESC");
if ($resBloqueados) {
    while ($filaBloqueado = $resBloqueados->fetch_assoc()) {
        $usuariosBloqueados[] = $filaBloqueado;
    }
}

$bloqueosPorUsuario = [];
foreach ($usuariosBloqueados as $registroBloqueo) {
    $bloqueosPorUsuario[(int) $registroBloqueo['user_id']] = $registroBloqueo;
}

$sugerencias = [];
$sql = "SELECT s.id, s.user_id, s.mensaje, s.respuesta_admin, s.creado_en, s.respondida_en, u.usuario
        FROM sugerencias s
        JOIN usuarios u ON u.id = s.user_id
        ORDER BY (s.respuesta_admin IS NULL) DESC, s.creado_en DESC";
$res = $conn->query($sql);
if ($res) {
    while ($fila = $res->fetch_assoc()) {
        $sugerencias[] = $fila;
    }
}

$conn->close();
?>

<?php include 'componentes/encabezado.php'; ?>

<section class="perfil-section">
    <div class="perfil-container sugerencias-container">
        <h2>Gestionar sugerencias</h2>
        <p>Panel exclusivo de administrador para revisar, responder y eliminar sugerencias.</p>

        <?php if ($mensajeError !== ''): ?>
            <p class="error"><?php echo htmlspecialchars($mensajeError); ?></p>
        <?php endif; ?>

        <?php if ($mensajeExito !== ''): ?>
            <p class="success"><?php echo htmlspecialchars($mensajeExito); ?></p>
        <?php endif; ?>

        <div class="perfil-stat-card sugerencias-list-card">
            <h3>Bandeja de sugerencias</h3>
            <?php if (empty($sugerencias)): ?>
                <p class="no-data">No hay sugerencias pendientes o registradas.</p>
            <?php else: ?>
                <div class="sugerencias-list">
                    <?php foreach ($sugerencias as $sugerencia): ?>
                        <article class="sugerencia-item">
                            <p class="sugerencia-meta">
                                <strong>Usuario:</strong> <?php echo htmlspecialchars($sugerencia['usuario']); ?>
                                | <strong>Enviada:</strong> <?php echo date('d/m/Y H:i', strtotime($sugerencia['creado_en'])); ?>
                                <?php $usuarioBloqueado = isset($bloqueosPorUsuario[(int) $sugerencia['user_id']]); ?>
                                <?php if ($usuarioBloqueado): ?>
                                    <span class="perfil-resultado resultado-perdiste">Usuario bloqueado</span>
                                <?php endif; ?>
                                <?php if (!empty($sugerencia['respuesta_admin'])): ?>
                                    <span class="perfil-resultado resultado-ganaste">Respondida</span>
                                <?php else: ?>
                                    <span class="perfil-resultado resultado-perdiste">Pendiente</span>
                                <?php endif; ?>
                            </p>

                            <p class="sugerencia-texto"><?php echo nl2br(htmlspecialchars($sugerencia['mensaje'])); ?></p>

                            <?php if (!empty($sugerencia['respuesta_admin'])): ?>
                                <div class="sugerencia-respuesta-admin">
                                    <strong>Respuesta actual:</strong>
                                    <p><?php echo nl2br(htmlspecialchars($sugerencia['respuesta_admin'])); ?></p>
                                    <?php if (!empty($sugerencia['respondida_en'])): ?>
                                        <p class="perfil-fecha">Respondida el <?php echo date('d/m/Y H:i', strtotime($sugerencia['respondida_en'])); ?></p>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <form method="POST" action="adminSugerencias.php" class="sugerencia-admin-form">
                                <input type="hidden" name="accion" value="responder">
                                <input type="hidden" name="sugerencia_id" value="<?php echo (int) $sugerencia['id']; ?>">
                                <label for="respuesta_<?php echo (int) $sugerencia['id']; ?>">Responder sugerencia:</label>
                                <textarea id="respuesta_<?php echo (int) $sugerencia['id']; ?>" name="respuesta_admin" maxlength="2000" required><?php echo htmlspecialchars($sugerencia['respuesta_admin'] ?? ''); ?></textarea>
                                <button type="submit" class="btn">Guardar respuesta</button>
                            </form>

                            <form method="POST" action="adminSugerencias.php" class="sugerencia-admin-delete" onsubmit="return confirm('¿Seguro que deseas eliminar esta sugerencia?');">
                                <input type="hidden" name="accion" value="eliminar">
                                <input type="hidden" name="sugerencia_id" value="<?php echo (int) $sugerencia['id']; ?>">
                                <button type="submit" class="btn-cancelar">Eliminar sugerencia</button>
                            </form>

                            <form method="POST" action="adminSugerencias.php" class="sugerencia-admin-form">
                                <input type="hidden" name="usuario_id" value="<?php echo (int) $sugerencia['user_id']; ?>">
                                <label for="motivo_bloqueo_<?php echo (int) $sugerencia['id']; ?>">Bloquear envio de sugerencias a este usuario:</label>
                                <input id="motivo_bloqueo_<?php echo (int) $sugerencia['id']; ?>" type="text" name="motivo_bloqueo" maxlength="255" placeholder="Motivo opcional (spam, abuso, etc.)">
                                <div class="sugerencia-admin-acciones">
                                    <button type="submit" name="accion" value="bloquear_usuario_7dias" class="btn-cancelar">Bloquear 7 dias</button>
                                    <button type="submit" name="accion" value="bloquear_usuario_permanente" class="btn-cancelar">Bloquear permanente</button>
                                    <?php if ($usuarioBloqueado): ?>
                                        <button type="submit" name="accion" value="desbloquear_usuario" class="btn">Desbloquear usuario</button>
                                    <?php endif; ?>
                                </div>
                            </form>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="perfil-stat-card sugerencias-list-card">
            <h3>Usuarios bloqueados de sugerencias</h3>
            <?php if (empty($usuariosBloqueados)): ?>
                <p class="no-data">No hay usuarios bloqueados actualmente.</p>
            <?php else: ?>
                <div class="sugerencias-list">
                    <?php foreach ($usuariosBloqueados as $bloqueado): ?>
                        <article class="sugerencia-item">
                            <p class="sugerencia-meta">
                                <strong>Usuario:</strong> <?php echo htmlspecialchars($bloqueado['usuario']); ?>
                            </p>
                            <p class="sugerencia-texto">
                                <?php if ($bloqueado['bloqueado_hasta'] === null): ?>
                                    Bloqueo: Permanente
                                <?php else: ?>
                                    Bloqueo hasta: <?php echo date('d/m/Y H:i', strtotime($bloqueado['bloqueado_hasta'])); ?>
                                <?php endif; ?>
                                <?php if (!empty($bloqueado['motivo'])): ?>
                                    <br>Motivo: <?php echo htmlspecialchars($bloqueado['motivo']); ?>
                                <?php endif; ?>
                            </p>
                            <form method="POST" action="adminSugerencias.php" class="sugerencia-admin-delete" onsubmit="return confirm('¿Quitar bloqueo de sugerencias a este usuario?');">
                                <input type="hidden" name="accion" value="desbloquear_usuario">
                                <input type="hidden" name="usuario_id" value="<?php echo (int) $bloqueado['user_id']; ?>">
                                <button type="submit" class="btn">Desbloquear usuario</button>
                            </form>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include 'componentes/pie.php'; ?>
