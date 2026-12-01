<?php
require_once __DIR__ . '/servicios/sesion.php';
include 'conexion.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: iniciarSesion.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT usuario, correo, foto_perfil IS NOT NULL AS tiene_foto FROM usuarios WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();
if (!$user) { header('Location: iniciarSesion.php'); exit(); }
$initial = function_exists('mb_substr') ? mb_strtoupper(mb_substr($user['usuario'], 0, 1)) : strtoupper(substr($user['usuario'], 0, 1));

$rolesValidos = ['top', 'jungla', 'mid', 'adc', 'support'];
$rolSeleccionado = isset($_GET['rol']) ? strtolower(trim($_GET['rol'])) : 'todos';
if (!in_array($rolSeleccionado, array_merge(['todos'], $rolesValidos), true)) {
    $rolSeleccionado = 'todos';
}

$topPerdidas = [];
$topSinergia = [];
$winrates = [];
$peorWinrates = [];
$ultimasPartidas = [];
$resumenPerfil = [
    'partidas' => 0,
    'victorias' => 0,
    'derrotas' => 0,
    'winrate' => 0
];
$campeonMasJugado = null;

$filtroRolPerdidas = $rolSeleccionado !== 'todos'
    ? " AND FIND_IN_SET(?, REPLACE(LOWER(c.rol), ' ', '')) > 0"
    : "";

$filtroRolSinergia = $rolSeleccionado !== 'todos'
    ? " AND FIND_IN_SET(?, REPLACE(LOWER(c.rol), ' ', '')) > 0"
    : "";

$filtroRolWinrate = $rolSeleccionado !== 'todos'
    ? " AND FIND_IN_SET(?, REPLACE(LOWER(c.rol), ' ', '')) > 0"
    : "";

$filtroRolHistorial = $rolSeleccionado !== 'todos'
    ? " AND FIND_IN_SET(?, REPLACE(LOWER(mc.rol), ' ', '')) > 0"
    : "";

$sqlResumen = "
    SELECT COUNT(*) AS partidas,
           SUM(CASE WHEN hm.resultado = 'ganaste' THEN 1 ELSE 0 END) AS victorias,
           SUM(CASE WHEN hm.resultado = 'perdiste' THEN 1 ELSE 0 END) AS derrotas
    FROM historial_matchups hm
    JOIN campeones c ON c.id = hm.mi_campeon_id
    WHERE hm.user_id = ?
      {$filtroRolWinrate}
";

if ($stmtResumen = $conn->prepare($sqlResumen)) {
    if ($rolSeleccionado !== 'todos') {
        $stmtResumen->bind_param("is", $user_id, $rolSeleccionado);
    } else {
        $stmtResumen->bind_param("i", $user_id);
    }
    $stmtResumen->execute();
    $filaResumen = $stmtResumen->get_result()->fetch_assoc();
    if ($filaResumen) {
        $resumenPerfil['partidas'] = (int) ($filaResumen['partidas'] ?? 0);
        $resumenPerfil['victorias'] = (int) ($filaResumen['victorias'] ?? 0);
        $resumenPerfil['derrotas'] = (int) ($filaResumen['derrotas'] ?? 0);
        $resumenPerfil['winrate'] = $resumenPerfil['partidas'] > 0
            ? round(($resumenPerfil['victorias'] / $resumenPerfil['partidas']) * 100, 1)
            : 0;
    }
    $stmtResumen->close();
}

$sqlMasJugado = "
    SELECT c.nombre, COALESCE(NULLIF(c.imagen_icono, ''), c.imagen) AS retrato, COUNT(*) AS partidas
    FROM historial_matchups hm
    JOIN campeones c ON c.id = hm.mi_campeon_id
    WHERE hm.user_id = ?
      {$filtroRolWinrate}
    GROUP BY c.id, c.nombre, c.imagen_icono, c.imagen
    ORDER BY partidas DESC, c.nombre ASC
    LIMIT 1
";

if ($stmtMasJugado = $conn->prepare($sqlMasJugado)) {
    if ($rolSeleccionado !== 'todos') {
        $stmtMasJugado->bind_param("is", $user_id, $rolSeleccionado);
    } else {
        $stmtMasJugado->bind_param("i", $user_id);
    }
    $stmtMasJugado->execute();
    $campeonMasJugado = $stmtMasJugado->get_result()->fetch_assoc() ?: null;
    $stmtMasJugado->close();
}

$sqlPerdidas = "
    SELECT c.nombre, COUNT(*) AS veces
    FROM historial_matchups hm
    JOIN historial_matchup_campeones hmc ON hmc.matchup_id = hm.id
    JOIN campeones c ON c.id = hmc.campeon_id
    WHERE hm.user_id = ?
      AND hm.resultado = 'perdiste'
      AND hmc.team = 'enemigo'
      {$filtroRolPerdidas}
    GROUP BY c.id, c.nombre
    ORDER BY veces DESC, c.nombre ASC
    LIMIT 10
";

if ($stmtPerdidas = $conn->prepare($sqlPerdidas)) {
    if ($rolSeleccionado !== 'todos') {
        $stmtPerdidas->bind_param("is", $user_id, $rolSeleccionado);
    } else {
        $stmtPerdidas->bind_param("i", $user_id);
    }
    $stmtPerdidas->execute();
    $resPerdidas = $stmtPerdidas->get_result();
    while ($fila = $resPerdidas->fetch_assoc()) {
        $topPerdidas[] = $fila;
    }
    $stmtPerdidas->close();
}

$sqlSinergia = "
    SELECT c.nombre, COUNT(*) AS veces
    FROM historial_matchups hm
    JOIN historial_matchup_campeones hmc ON hmc.matchup_id = hm.id
    JOIN campeones c ON c.id = hmc.campeon_id
    WHERE hm.user_id = ?
      AND hm.resultado = 'ganaste'
      AND hmc.team = 'aliado'
      AND hmc.is_self = 0
      {$filtroRolSinergia}
    GROUP BY c.id, c.nombre
    ORDER BY veces DESC, c.nombre ASC
    LIMIT 10
";

if ($stmtSinergia = $conn->prepare($sqlSinergia)) {
    if ($rolSeleccionado !== 'todos') {
        $stmtSinergia->bind_param("is", $user_id, $rolSeleccionado);
    } else {
        $stmtSinergia->bind_param("i", $user_id);
    }
    $stmtSinergia->execute();
    $resSinergia = $stmtSinergia->get_result();
    while ($fila = $resSinergia->fetch_assoc()) {
        $topSinergia[] = $fila;
    }
    $stmtSinergia->close();
}

$sqlWinrate = "
    SELECT c.nombre,
           COUNT(*) AS partidas,
           SUM(CASE WHEN hm.resultado = 'ganaste' THEN 1 ELSE 0 END) AS victorias,
           ROUND((SUM(CASE WHEN hm.resultado = 'ganaste' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 1) AS winrate
    FROM historial_matchups hm
    JOIN campeones c ON c.id = hm.mi_campeon_id
    WHERE hm.user_id = ?
      {$filtroRolWinrate}
    GROUP BY c.id, c.nombre
    ORDER BY winrate DESC, partidas DESC, c.nombre ASC
    LIMIT 10
";

if ($stmtWinrate = $conn->prepare($sqlWinrate)) {
    if ($rolSeleccionado !== 'todos') {
        $stmtWinrate->bind_param("is", $user_id, $rolSeleccionado);
    } else {
        $stmtWinrate->bind_param("i", $user_id);
    }
    $stmtWinrate->execute();
    $resWinrate = $stmtWinrate->get_result();
    while ($fila = $resWinrate->fetch_assoc()) {
        $winrates[] = $fila;
    }
    $stmtWinrate->close();
}

$sqlPeorWinrate = "
    SELECT c.nombre,
           COUNT(*) AS partidas,
           SUM(CASE WHEN hm.resultado = 'ganaste' THEN 1 ELSE 0 END) AS victorias,
           ROUND((SUM(CASE WHEN hm.resultado = 'ganaste' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 1) AS winrate
    FROM historial_matchups hm
    JOIN campeones c ON c.id = hm.mi_campeon_id
    WHERE hm.user_id = ?
      {$filtroRolWinrate}
    GROUP BY c.id, c.nombre
    ORDER BY winrate ASC, partidas DESC, c.nombre ASC
    LIMIT 10
";

if ($stmtPeorWinrate = $conn->prepare($sqlPeorWinrate)) {
    if ($rolSeleccionado !== 'todos') {
        $stmtPeorWinrate->bind_param("is", $user_id, $rolSeleccionado);
    } else {
        $stmtPeorWinrate->bind_param("i", $user_id);
    }
    $stmtPeorWinrate->execute();
    $resPeorWinrate = $stmtPeorWinrate->get_result();
    while ($fila = $resPeorWinrate->fetch_assoc()) {
        $peorWinrates[] = $fila;
    }
    $stmtPeorWinrate->close();
}

$sqlHistorial = "
    SELECT hm.id,
           hm.resultado,
           hm.creado_en,
           mc.nombre AS mi_campeon,
           COALESCE(NULLIF(mc.imagen_icono, ''), mc.imagen) AS mi_retrato,
           GROUP_CONCAT(DISTINCT CASE WHEN hmc.team = 'aliado' AND hmc.is_self = 0 THEN c.nombre END ORDER BY c.nombre SEPARATOR ', ') AS aliados,
           GROUP_CONCAT(DISTINCT CASE WHEN hmc.team = 'enemigo' THEN c.nombre END ORDER BY c.nombre SEPARATOR ', ') AS enemigos
    FROM historial_matchups hm
    JOIN campeones mc ON mc.id = hm.mi_campeon_id
    LEFT JOIN historial_matchup_campeones hmc ON hmc.matchup_id = hm.id
    LEFT JOIN campeones c ON c.id = hmc.campeon_id
    WHERE hm.user_id = ?
      {$filtroRolHistorial}
    GROUP BY hm.id, hm.resultado, hm.creado_en, mc.nombre, mc.imagen_icono, mc.imagen
    ORDER BY hm.creado_en DESC, hm.id DESC
    LIMIT 5
";

if ($stmtHistorial = $conn->prepare($sqlHistorial)) {
    if ($rolSeleccionado !== 'todos') {
        $stmtHistorial->bind_param("is", $user_id, $rolSeleccionado);
    } else {
        $stmtHistorial->bind_param("i", $user_id);
    }
    $stmtHistorial->execute();
    $resHistorial = $stmtHistorial->get_result();
    while ($fila = $resHistorial->fetch_assoc()) {
        $ultimasPartidas[] = $fila;
    }
    $stmtHistorial->close();
}

?>

<?php include 'componentes/encabezado.php'; ?>

<section class="perfil-section">
    <div class="perfil-container">
        <header class="perfil-hero">
            <div class="perfil-identidad">
                <span class="perfil-avatar" aria-label="Foto de perfil"><?php if ($user['tiene_foto']): ?><img src="fotoPerfil.php" alt="Foto de perfil de <?php echo htmlspecialchars($user['usuario']); ?>"><?php else: ?><?php echo htmlspecialchars($initial); ?><?php endif; ?></span>
                <div>
                    <p class="perfil-eyebrow">Perfil de invocador</p>
                    <h1><?php echo htmlspecialchars($user['usuario']); ?></h1>
                    <p class="perfil-correo"><?php echo htmlspecialchars($user['correo']); ?></p>
                </div>
            </div>
            <div class="perfil-acciones perfil-acciones-top">
                <a href="editarCredenciales.php" class="perfil-action perfil-action-edit"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z"/></svg><span>Editar cuenta</span></a>
                <a href="cerrarSesion.php" class="perfil-action perfil-action-logout"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg><span>Cerrar sesión</span></a>
            </div>
        </header>

        <div class="perfil-resumen" aria-label="Resumen de rendimiento">
            <div class="perfil-resumen-item"><span>Partidas</span><strong><?php echo $resumenPerfil['partidas']; ?></strong></div>
            <div class="perfil-resumen-item is-win"><span>Victorias</span><strong><?php echo $resumenPerfil['victorias']; ?></strong></div>
            <div class="perfil-resumen-item is-loss"><span>Derrotas</span><strong><?php echo $resumenPerfil['derrotas']; ?></strong></div>
            <div class="perfil-resumen-item is-rate"><span>Winrate</span><strong><?php echo $resumenPerfil['winrate']; ?>%</strong></div>
            <div class="perfil-resumen-item is-main">
                <span>Mas jugado</span>
                <div class="perfil-main-champion"><?php if ($campeonMasJugado && $campeonMasJugado['retrato']): ?><img src="<?php echo htmlspecialchars($campeonMasJugado['retrato']); ?>" alt="" loading="lazy"><?php endif; ?><div><strong><?php echo $campeonMasJugado ? htmlspecialchars($campeonMasJugado['nombre']) : 'Sin datos'; ?></strong><?php if ($campeonMasJugado): ?><small><?php echo (int) $campeonMasJugado['partidas']; ?> partidas</small><?php endif; ?></div></div>
            </div>
        </div>

        <?php $filtrosPerfil = ['todos' => 'Todos', 'top' => 'Top', 'jungla' => 'Jungla', 'mid' => 'Mid', 'adc' => 'ADC', 'support' => 'Support']; ?>
        <nav class="perfil-role-nav" aria-label="Filtrar estadisticas por rol">
            <span>Rendimiento por rol</span>
            <div>
                <?php foreach ($filtrosPerfil as $valorRol => $nombreRol): ?>
                    <a href="perfil.php<?php echo $valorRol === 'todos' ? '' : '?rol=' . urlencode($valorRol); ?>" class="<?php echo $rolSeleccionado === $valorRol ? 'is-active' : ''; ?>" <?php echo $rolSeleccionado === $valorRol ? 'aria-current="page"' : ''; ?>><?php echo $nombreRol; ?></a>
                <?php endforeach; ?>
            </div>
        </nav>

        <div class="perfil-section-heading">
            <div><p class="perfil-eyebrow">Analisis personal</p><h2>Fortalezas y oportunidades</h2></div>
            <p>Datos de tus partidas guardadas<?php echo $rolSeleccionado !== 'todos' ? ' en ' . htmlspecialchars($filtrosPerfil[$rolSeleccionado]) : ''; ?>.</p>
        </div>

        <div class="perfil-stats-grid">
            <div class="perfil-stat-card">
                <div class="perfil-card-heading"><span class="perfil-card-kicker is-danger">Amenazas</span><h3>Rivales mas dificiles</h3></div>
                <?php if (empty($topPerdidas)): ?>
                    <p class="no-data">Aun no hay suficientes partidas guardadas.</p>
                <?php else: ?>
                    <ol class="perfil-ranking-list">
                        <?php foreach ($topPerdidas as $indice => $fila): ?>
                            <li><span class="perfil-rank"><?php echo $indice + 1; ?></span><strong><?php echo htmlspecialchars($fila['nombre']); ?></strong><small><?php echo (int) $fila['veces']; ?> derrotas</small></li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            </div>

            <div class="perfil-stat-card">
                <div class="perfil-card-heading"><span class="perfil-card-kicker is-success">Fortaleza</span><h3>Mejor winrate</h3></div>
                <?php if (empty($winrates)): ?>
                    <p class="no-data">Aun no hay suficientes partidas guardadas.</p>
                <?php else: ?>
                    <ul class="perfil-winrate-list">
                        <?php foreach (array_slice($winrates, 0, 10) as $fila): ?>
                            <li class="perfil-winrate-item">
                                <div class="perfil-winrate-header">
                                    <span class="perfil-winrate-nombre"><?php echo htmlspecialchars($fila['nombre']); ?></span>
                                    <span class="perfil-winrate-label"><?php echo (float) $fila['winrate']; ?>% (<?php echo (int) $fila['victorias']; ?>/<?php echo (int) $fila['partidas']; ?>)</span>
                                </div>
                                <div class="perfil-winrate-bar-bg">
                                    <div class="perfil-winrate-bar perfil-winrate-bar--bueno" style="width: <?php echo (float) $fila['winrate']; ?>%"></div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <div class="perfil-stat-card">
                <div class="perfil-card-heading"><span class="perfil-card-kicker">Equipo</span><h3>Mejores sinergias</h3></div>
                <?php if (empty($topSinergia)): ?>
                    <p class="no-data">Aun no hay suficientes victorias guardadas.</p>
                <?php else: ?>
                    <ol class="perfil-ranking-list">
                        <?php foreach ($topSinergia as $indice => $fila): ?>
                            <li><span class="perfil-rank"><?php echo $indice + 1; ?></span><strong><?php echo htmlspecialchars($fila['nombre']); ?></strong><small><?php echo (int) $fila['veces']; ?> victorias</small></li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            </div>

            <div class="perfil-stat-card">
                <div class="perfil-card-heading"><span class="perfil-card-kicker is-warning">Practica</span><h3>Winrate por mejorar</h3></div>
                <?php if (empty($peorWinrates)): ?>
                    <p class="no-data">Aun no hay suficientes partidas guardadas.</p>
                <?php else: ?>
                    <ul class="perfil-winrate-list">
                        <?php foreach (array_slice($peorWinrates, 0, 10) as $fila): ?>
                            <li class="perfil-winrate-item">
                                <div class="perfil-winrate-header">
                                    <span class="perfil-winrate-nombre"><?php echo htmlspecialchars($fila['nombre']); ?></span>
                                    <span class="perfil-winrate-label"><?php echo (float) $fila['winrate']; ?>% (<?php echo (int) $fila['victorias']; ?>/<?php echo (int) $fila['partidas']; ?>)</span>
                                </div>
                                <div class="perfil-winrate-bar-bg">
                                    <div class="perfil-winrate-bar perfil-winrate-bar--neutro" style="width: <?php echo (float) $fila['winrate']; ?>%"></div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

        <section class="perfil-historial-card">
            <div class="perfil-section-heading perfil-historial-heading">
                <div><p class="perfil-eyebrow">Actividad reciente</p><h2>Ultimas partidas</h2></div>
            </div>
            <?php if (isset($_GET['eliminada']) && $_GET['eliminada'] === '1'): ?>
                <p class="perfil-msg-exito">Partida eliminada correctamente.</p>
            <?php endif; ?>
            <?php if (empty($ultimasPartidas)): ?>
                <p class="no-data">Aun no hay partidas guardadas.</p>
            <?php else: ?>
                <div class="perfil-historial-lista">
                    <?php foreach ($ultimasPartidas as $partida): ?>
                        <div class="perfil-historial-item <?php echo $partida['resultado'] === 'ganaste' ? 'is-win' : 'is-loss'; ?>">
                            <div class="perfil-historial-topline">
                                <?php if ($partida['mi_retrato']): ?><img src="<?php echo htmlspecialchars($partida['mi_retrato']); ?>" alt="" loading="lazy"><?php endif; ?>
                                <strong><?php echo htmlspecialchars($partida['mi_campeon']); ?></strong>
                                <span class="perfil-resultado <?php echo $partida['resultado'] === 'ganaste' ? 'resultado-ganaste' : 'resultado-perdiste'; ?>">
                                    <?php echo ucfirst(htmlspecialchars($partida['resultado'])); ?>
                                </span>
                            </div>
                            <div class="perfil-historial-equipos">
                                <p><span>Aliados</span><?php echo htmlspecialchars($partida['aliados'] ?: 'Sin aliados adicionales'); ?></p>
                                <p><span>Enemigos</span><?php echo htmlspecialchars($partida['enemigos'] ?: 'Sin enemigos'); ?></p>
                            </div>
                            <p class="perfil-fecha"><?php echo date('d/m/Y H:i', strtotime($partida['creado_en'])); ?></p>
                            <form method="POST" action="eliminarPartida.php" onsubmit="return confirm('¿Seguro que quieres eliminar esta partida? Esta acción no se puede deshacer.');">
                                <input type="hidden" name="partida_id" value="<?php echo (int) $partida['id']; ?>">
                                <input type="hidden" name="rol" value="<?php echo htmlspecialchars($rolSeleccionado); ?>">
                                <button type="submit" class="btn-eliminar-partida">Eliminar partida</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

    </div>
</section>

<?php
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}
?>

<script src="<?php echo asset_url('js/perfil-roles.js'); ?>" defer></script>
<?php include 'componentes/pie.php'; ?>
