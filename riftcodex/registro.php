<?php
require_once __DIR__ . '/servicios/sesion.php';
if (!isset($_SESSION['registration_csrf'])) $_SESSION['registration_csrf'] = bin2hex(random_bytes(32));
$error = $_SESSION['registration_error'] ?? '';
$values = $_SESSION['registration_values'] ?? [];
unset($_SESSION['registration_error'], $_SESSION['registration_values']);
include 'componentes/encabezado.php';
?>
<video class="auth-video-bg" autoplay muted loop playsinline preload="metadata" aria-hidden="true" width="848" height="478">
    <source src="<?php echo asset_url('assets/videos/loginFondo.optimized.mp4'); ?>" type="video/mp4">
</video>
<div class="auth-video-overlay"></div>
<section class="registro-section video-auth">
    <div class="auth-shell">
        <div class="auth-intro">
            <span class="auth-kicker">Rift Codex</span>
            <h1>Tu camino empieza aquí</h1>
            <p>Crea tu cuenta para guardar partidas, descubrir tus mejores campeones y seguir tu progreso por posición.</p>
            <div class="auth-highlights" aria-label="Funciones disponibles"><span>Historial</span><span>Perfil</span><span>Match Up</span></div>
        </div>
        <div class="registro-container video-auth">
            <div class="auth-card-header"><span class="auth-kicker">Nueva cuenta</span><h2>Crear cuenta</h2><p>La foto es opcional. Puedes agregarla o cambiarla después desde tu perfil.</p></div>
            <?php if ($error !== ''): ?><p class="error auth-message" role="alert"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>
            <form action="procesar_registro.php" method="post" enctype="multipart/form-data" class="auth-form">
                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION['registration_csrf']); ?>">
                <div class="form-group"><label for="usuario">Usuario</label><input type="text" id="usuario" name="usuario" maxlength="50" autocomplete="username" value="<?php echo htmlspecialchars($values['usuario'] ?? ''); ?>" required></div>
                <div class="form-group"><label for="correo">Correo</label><input type="email" id="correo" name="correo" maxlength="100" autocomplete="email" value="<?php echo htmlspecialchars($values['correo'] ?? ''); ?>" required></div>
                <div class="form-group"><label for="contrasena">Contraseña</label><input type="password" id="contrasena" name="contrasena" minlength="6" autocomplete="new-password" required></div>
                <div class="profile-photo-control profile-photo-control-register" data-photo-control>
                    <span class="registro-photo-preview" data-photo-preview aria-label="Vista previa de foto"><?php echo htmlspecialchars(function_exists('mb_substr') ? mb_strtoupper(mb_substr($values['usuario'] ?? 'R', 0, 1)) : strtoupper(substr($values['usuario'] ?? 'R', 0, 1))); ?></span>
                    <div class="profile-photo-content"><strong>Foto de perfil <small>(opcional)</small></strong><p>Elige cómo aparecerá tu foto. También puedes añadirla después.</p>
                        <input type="file" id="foto-registro" name="foto" class="profile-photo-input" data-photo-input accept="image/jpeg,image/png">
                        <div class="profile-photo-buttons"><label for="foto-registro" class="profile-photo-picker"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h4l2-3h4l2 3h4v13H4z"/><circle cx="12" cy="13" r="3.5"/></svg>Elegir foto</label><button type="button" class="profile-photo-adjust" data-photo-adjust hidden>Ajustar recorte</button></div>
                        <span class="profile-photo-filename" data-photo-filename>Sin foto seleccionada</span>
                        <span class="profile-photo-error" data-photo-error role="alert" hidden></span>
                    </div>
                </div>
                <p class="profile-photo-hint">JPEG o PNG hasta 7 MB · Recorte ajustable</p>
                <button type="submit" class="btn auth-submit">Crear cuenta</button>
            </form>
            <p class="auth-switch">¿Ya tienes cuenta? <a href="iniciarSesion.php" class="btn-link">Iniciar sesión</a></p>
        </div>
    </div>
</section>
<?php include __DIR__ . '/componentes/dialogo_recorte_foto.php'; ?>
<script src="<?php echo asset_url('js/recorte-foto-perfil.js'); ?>" defer></script>
<?php include 'componentes/pie.php'; ?>
