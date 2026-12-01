<?php
require_once __DIR__ . '/servicios/sesion.php';
include 'conexion.php';
?>

<?php include 'componentes/encabezado.php'; ?>
<video class="auth-video-bg" autoplay muted loop playsinline preload="metadata" aria-hidden="true" width="848" height="478">
    <source src="<?php echo asset_url('assets/videos/loginFondo.optimized.mp4'); ?>" type="video/mp4">
</video>
<div class="auth-video-overlay"></div>

<section class="login-section video-auth">
    <div class="auth-shell">
        <div class="auth-intro">
            <span class="auth-kicker">Rift Codex</span>
            <h1>Entra a tu centro de estrategia</h1>
            <p>Mira builds, revisa campeones y consulta el meta con una experiencia mas pulida para preparar cada partida.</p>
            <div class="auth-highlights" aria-label="Funciones disponibles">
                <span>Builds</span>
                <span>Meta</span>
                <span>Match Up</span>
            </div>
        </div>

        <div class="login-container video-auth">
            <div class="auth-card-header">
                <span class="auth-kicker">Bienvenido</span>
                <h2>Iniciar sesion</h2>
                <p>Accede con tu usuario o correo registrado.</p>
            </div>

            <?php
            if (isset($_SESSION['user_id'])) {
                echo '<p class="error auth-message">Ya tienes una sesion activa como <strong>' . htmlspecialchars(($_SESSION['usuario'] ?? 'usuario')) . '</strong>. Para cambiar de cuenta, primero debes <a href="cerrarSesion.php">cerrar sesion</a>.</p>';
                echo '<p class="auth-note">Tambien puedes iniciar con otra cuenta y la sesion actual se reemplazara automaticamente.</p>';
            } else {
                if (isset($_SESSION['error'])) {
                    echo '<p class="error auth-message">' . $_SESSION['error'] . '</p>';
                    unset($_SESSION['error']);
                }
                if (isset($_SESSION['success'])) {
                    echo '<p class="success auth-message">' . $_SESSION['success'] . '</p>';
                    unset($_SESSION['success']);
                }
            }
            ?>

            <form action="procesar_inicio_sesion.php" method="POST" class="auth-form">
                <div class="form-group">
                    <label for="usuario">Usuario o correo</label>
                    <input type="text" id="usuario" name="usuario" placeholder="Tu usuario o email" autocomplete="username" required>
                </div>
                <div class="form-group">
                    <label for="contrasena">Contrasena</label>
                    <input type="password" id="contrasena" name="contrasena" placeholder="Tu contrasena" autocomplete="current-password" required>
                </div>
                <button type="submit" class="btn auth-submit">Iniciar sesion</button>
            </form>

            <p class="auth-switch">No tienes cuenta? <a href="registro.php" class="btn-link">Crear cuenta</a></p>
        </div>
    </div>
</section>

<?php include 'componentes/pie.php'; ?>
