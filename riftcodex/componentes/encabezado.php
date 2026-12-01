<?php require_once dirname(__DIR__) . '/servicios/autorizacion.php'; ?>
<?php
if (!function_exists('asset_url')) {
    function asset_url($path) {
        $normalizedPath = ltrim((string) $path, '/');
        $absolutePath = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalizedPath);
        $version = is_file($absolutePath) ? (string) filemtime($absolutePath) : '1';

        return htmlspecialchars($normalizedPath . '?v=' . rawurlencode($version), ENT_QUOTES, 'UTF-8');
    }
}

$currentPage = basename($_SERVER['PHP_SELF']);
$usesFeatureScript = in_array($currentPage, ['index.php', 'campeones.php'], true);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rift Codex</title>
    <link rel="stylesheet" href="<?php echo asset_url('css/estilos.css'); ?>">
    <?php if (basename($_SERVER['PHP_SELF']) === 'campeones.php' && ($_GET['retorno'] ?? '') === 'edicion'): ?>
    <script>
        try {
            if (sessionStorage.getItem('riftcodexChampionsReturnState')) {
                document.documentElement.classList.add('champions-restoring-position');
                setTimeout(function () {
                    document.documentElement.classList.remove('champions-restoring-position');
                }, 1500);
            }
        } catch (error) {}
    </script>
    <?php endif; ?>
    <script src="<?php echo asset_url($usesFeatureScript ? 'js/interacciones.js' : 'js/sitio.js'); ?>" defer></script>
</head>
<body>

<?php
$pendingSuggestionReplies = 0;

if (isset($_SESSION['user_id']) && !is_admin()) {
    $headerOpenedConn = false;

    if (!isset($conn) || !($conn instanceof mysqli) || !@$conn->ping()) {
        include dirname(__DIR__) . '/conexion.php';
        $headerOpenedConn = true;
    }

    if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
        $stmtPending = $conn->prepare("SELECT COUNT(*) AS total
                                       FROM sugerencias
                                       WHERE user_id = ?
                                         AND respuesta_admin IS NOT NULL
                                         AND respuesta_leida = 0
                                         AND creado_en >= (NOW() - INTERVAL 7 DAY)");
        if ($stmtPending) {
            $userIdHeader = (int) $_SESSION['user_id'];
            $stmtPending->bind_param("i", $userIdHeader);
            $stmtPending->execute();
            $resPending = $stmtPending->get_result();
            if ($resPending) {
                $filaPending = $resPending->fetch_assoc();
                $pendingSuggestionReplies = (int) ($filaPending['total'] ?? 0);
            }
            $stmtPending->close();
        }
    }

    if (!empty($headerOpenedConn) && isset($conn) && $conn instanceof mysqli) {
        $conn->close();
    }
}
?>

<header class="header">
    <div class="header-shell">
        <?php if ($currentPage != 'iniciarSesion.php'): ?>
        <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="site-navigation" aria-label="Abrir menu de navegacion">
            <span></span>
            <span></span>
            <span></span>
        </button>
        <?php endif; ?>

        <a href="index.php" class="logo-link" aria-label="Ir al inicio">
            <div class="logo">
                <span class="logo-mark">Rift</span>
                <span class="logo-text">Codex</span>
            </div>
        </a>
    </div>

    <?php if ($currentPage != 'iniciarSesion.php'): ?>
    <div class="menu-overlay" data-close-menu></div>
    <nav class="main-nav" id="site-navigation">
        <div class="menu-panel-head">
            <picture>
                <source srcset="<?php echo asset_url('assets/logo.webp'); ?>" type="image/webp">
                <img src="<?php echo asset_url('assets/logo.png'); ?>" alt="Rift Codex logo" class="menu-logo-img" width="1024" height="1024" loading="lazy" decoding="async">
            </picture>
            <p class="menu-site-title">Rift Codex</p>
            <p class="menu-eyebrow">Navegacion</p>
            <h2>Explora Rift Codex</h2>
            <p class="menu-subtitle">Accede rapido a campeones, meta y matchups.</p>
        </div>
        <ul class="menu">
            <li class="menu-section-title">Principal</li>
            <li><a href="index.php" class="<?php echo $currentPage === 'index.php' ? 'active' : ''; ?>">Inicio</a></li>
            <li><a href="campeones.php" class="<?php echo $currentPage === 'campeones.php' ? 'active' : ''; ?>">Campeones</a></li>
            <li><a href="meta.php" class="<?php echo $currentPage === 'meta.php' ? 'active' : ''; ?>">Meta</a></li>
            <li><a href="enfrentamientos.php" class="<?php echo $currentPage === 'enfrentamientos.php' ? 'active' : ''; ?>">Match up</a></li>

            <li class="menu-section-title">Cuenta</li>
            <?php if (isset($_SESSION['user_id'])): ?>
                <li><a href="perfil.php" class="<?php echo $currentPage === 'perfil.php' ? 'active' : ''; ?>">Perfil</a></li>
                <li>
                    <a href="sugerencias.php" class="<?php echo $currentPage === 'sugerencias.php' ? 'active' : ''; ?>">
                        Sugerencias
                        <?php if ($pendingSuggestionReplies > 0): ?>
                            <span class="menu-badge"><?php echo $pendingSuggestionReplies; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li><a href="cerrarSesion.php">Cerrar sesion</a></li>
            <?php else: ?>
                <li><a href="iniciarSesion.php" class="<?php echo $currentPage === 'iniciarSesion.php' ? 'active' : ''; ?>">Iniciar sesion</a></li>
                <li><a href="registro.php" class="<?php echo $currentPage === 'registro.php' ? 'active' : ''; ?>">Crear cuenta</a></li>
            <?php endif; ?>

            <?php if (is_admin()): ?>
                <li class="menu-section-title">Administracion</li>
                <li><a href="agregarCampeon.php" class="<?php echo $currentPage === 'agregarCampeon.php' ? 'active' : ''; ?>">Agregar campeones</a></li>
                <li><a href="agregarItem.php" class="<?php echo $currentPage === 'agregarItem.php' ? 'active' : ''; ?>">Agregar items</a></li>
                <li><a href="adminSugerencias.php" class="<?php echo $currentPage === 'adminSugerencias.php' ? 'active' : ''; ?>">Gestionar sugerencias</a></li>
                <li><a href="migrar.php" class="<?php echo $currentPage === 'migrar.php' ? 'active' : ''; ?>">Migraciones</a></li>
            <?php endif; ?>
        </ul>
    </nav>
    <?php endif; ?>
</header>

<main class="contenido">
