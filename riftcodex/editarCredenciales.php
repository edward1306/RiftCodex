<?php
require_once __DIR__ . '/servicios/sesion.php';
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/servicios/foto_perfil.php';
if (!isset($_SESSION['user_id'])) { header('Location: iniciarSesion.php'); exit(); }
$userId = (int) $_SESSION['user_id'];
if (!isset($_SESSION['profile_csrf'])) $_SESSION['profile_csrf'] = bin2hex(random_bytes(32));
function account_redirect(string $section, string $type, string $message): void {
    $_SESSION['account_flash'] = compact('section', 'type', 'message');
    header('Location: editarCredenciales.php#' . $section); exit();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $section = in_array($action, ['photo_upload', 'photo_remove'], true) ? 'foto' : ($action === 'password' ? 'contrasena' : 'datos');
    if (!hash_equals($_SESSION['profile_csrf'], (string) ($_POST['csrf'] ?? ''))) account_redirect($section, 'error', 'La sesion del formulario vencio. Recarga la pagina.');
    if ($action === 'photo_upload') {
        $upload = $_FILES['foto'] ?? [];
        [$jpeg, $error] = riftcodex_prepare_profile_photo(is_array($upload) ? $upload : []);
        if ($error !== null) account_redirect('foto', 'error', $error);
        $stmt = $conn->prepare('UPDATE usuarios SET foto_perfil = ? WHERE id = ?');
        $stmt->bind_param('si', $jpeg, $userId); $saved = $stmt->execute(); $stmt->close();
        account_redirect('foto', $saved ? 'success' : 'error', $saved ? 'Foto actualizada.' : 'No se pudo guardar la foto.');
    }
    if ($action === 'photo_remove') {
        $stmt = $conn->prepare('UPDATE usuarios SET foto_perfil = NULL WHERE id = ?');
        $stmt->bind_param('i', $userId); $saved = $stmt->execute(); $stmt->close();
        account_redirect('foto', $saved ? 'success' : 'error', $saved ? 'Foto eliminada.' : 'No se pudo eliminar la foto.');
    }
    if (!in_array($action, ['identity', 'password'], true)) account_redirect('datos', 'error', 'Accion no valida.');
    $stmt = $conn->prepare('SELECT usuario, correo, contrasena FROM usuarios WHERE id = ?');
    $stmt->bind_param('i', $userId); $stmt->execute(); $actual = $stmt->get_result()->fetch_assoc(); $stmt->close();
    if (!$actual || !password_verify((string) ($_POST['contrasena_actual'] ?? ''), $actual['contrasena'])) account_redirect($section, 'error', 'La contrasena actual no es correcta.');
    if ($action === 'identity') {
        $usuario = trim((string) ($_POST['usuario'] ?? '')); $correo = trim((string) ($_POST['correo'] ?? ''));
        if ($usuario === '' || $correo === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) account_redirect('datos', 'error', 'Completa un usuario y un correo validos.');
        $stmt = $conn->prepare('SELECT id FROM usuarios WHERE (usuario = ? OR correo = ?) AND id <> ? LIMIT 1');
        $stmt->bind_param('ssi', $usuario, $correo, $userId); $stmt->execute(); $stmt->store_result(); $taken = $stmt->num_rows > 0; $stmt->close();
        if ($taken) account_redirect('datos', 'error', 'Ese usuario o correo ya esta en uso.');
        $stmt = $conn->prepare('UPDATE usuarios SET usuario = ?, correo = ? WHERE id = ?');
        $stmt->bind_param('ssi', $usuario, $correo, $userId); $saved = $stmt->execute(); $stmt->close();
        if ($saved) $_SESSION['usuario'] = $usuario;
        account_redirect('datos', $saved ? 'success' : 'error', $saved ? 'Datos de cuenta actualizados.' : 'No se pudieron actualizar los datos.');
    }
    $nueva = (string) ($_POST['contrasena_nueva'] ?? ''); $confirmar = (string) ($_POST['confirmar_contrasena'] ?? '');
    if (strlen($nueva) < 6) account_redirect('contrasena', 'error', 'La nueva contrasena debe tener al menos 6 caracteres.');
    if ($nueva !== $confirmar) account_redirect('contrasena', 'error', 'La confirmacion no coincide.');
    $hash = password_hash($nueva, PASSWORD_DEFAULT);
    $stmt = $conn->prepare('UPDATE usuarios SET contrasena = ? WHERE id = ?');
    $stmt->bind_param('si', $hash, $userId); $saved = $stmt->execute(); $stmt->close();
    account_redirect('contrasena', $saved ? 'success' : 'error', $saved ? 'Contrasena actualizada.' : 'No se pudo actualizar la contrasena.');
}
$stmt = $conn->prepare('SELECT usuario, correo, foto_perfil IS NOT NULL AS tiene_foto FROM usuarios WHERE id = ?');
$stmt->bind_param('i', $userId); $stmt->execute(); $user = $stmt->get_result()->fetch_assoc(); $stmt->close();
if (!$user) { header('Location: perfil.php'); exit(); }
$flash = $_SESSION['account_flash'] ?? null; unset($_SESSION['account_flash']);
$initial = function_exists('mb_substr') ? mb_strtoupper(mb_substr($user['usuario'], 0, 1)) : strtoupper(substr($user['usuario'], 0, 1));
include 'componentes/encabezado.php';
?>
<section class="perfil-section"><div class="perfil-container perfil-account">
    <div class="perfil-account-heading"><div><p class="perfil-eyebrow">Tu espacio</p><h1>Editar cuenta</h1></div><a href="perfil.php" class="btn-cancelar">Volver al perfil</a></div>
    <div class="perfil-account-grid">
        <div class="perfil-account-card" id="foto">
            <h2>Foto y datos de cuenta</h2><p class="perfil-account-description">Tu foto solo se muestra en Perfil y Editar cuenta.</p>
            <?php if ($flash && $flash['section'] === 'foto'): ?><p class="perfil-account-message <?php echo $flash['type'] === 'success' ? 'is-success' : 'is-error'; ?>" role="status"><?php echo htmlspecialchars($flash['message']); ?></p><?php endif; ?>
            <div class="profile-photo-control" data-photo-control>
                <span class="perfil-avatar perfil-avatar-preview" data-photo-preview aria-label="Vista previa de tu foto"><?php if ($user['tiene_foto']): ?><img src="fotoPerfil.php" alt="Foto de perfil actual"><?php else: ?><span><?php echo htmlspecialchars($initial); ?></span><?php endif; ?></span>
                <div class="profile-photo-content">
                    <strong>Tu foto de perfil</strong>
                    <p>Elige una imagen y ajusta el recorte antes de guardarla.</p>
                    <form method="post" enctype="multipart/form-data" action="editarCredenciales.php" data-photo-form>
                        <input type="hidden" name="action" value="photo_upload"><input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION['profile_csrf']); ?>">
                        <input id="foto-input" type="file" name="foto" class="profile-photo-input" data-photo-input accept="image/jpeg,image/png" required>
                        <div class="profile-photo-buttons">
                            <label for="foto-input" class="profile-photo-picker"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h4l2-3h4l2 3h4v13H4z"/><circle cx="12" cy="13" r="3.5"/></svg>Elegir foto</label>
                            <button type="button" class="profile-photo-adjust" data-photo-adjust hidden>Ajustar recorte</button>
                            <button type="submit" class="profile-photo-save" data-photo-save>Guardar foto</button>
                        </div>
                        <span class="profile-photo-filename" data-photo-filename>No has elegido una foto nueva</span>
                        <span class="profile-photo-error" data-photo-error role="alert" hidden></span>
                    </form>
                    <?php if ($user['tiene_foto']): ?><form method="post" action="editarCredenciales.php" class="profile-photo-remove-form"><input type="hidden" name="action" value="photo_remove"><input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION['profile_csrf']); ?>"><button type="submit" class="perfil-photo-remove">Quitar foto actual</button></form><?php endif; ?>
                </div>
            </div><p class="perfil-account-hint">JPEG o PNG hasta 7 MB. Puedes usar imágenes de cualquier proporción y ajustar qué parte aparece en el círculo.</p>
            <?php if ($flash && $flash['section'] === 'datos'): ?><p class="perfil-account-message <?php echo $flash['type'] === 'success' ? 'is-success' : 'is-error'; ?>" role="status"><?php echo htmlspecialchars($flash['message']); ?></p><?php endif; ?>
            <form method="post" action="editarCredenciales.php" class="perfil-account-form" id="datos"><input type="hidden" name="action" value="identity"><input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION['profile_csrf']); ?>">
                <div class="perfil-account-fields"><div><label for="usuario">Usuario</label><input id="usuario" name="usuario" type="text" value="<?php echo htmlspecialchars($user['usuario']); ?>" required></div><div><label for="correo">Correo</label><input id="correo" name="correo" type="email" value="<?php echo htmlspecialchars($user['correo']); ?>" required></div></div>
                <div><label for="datos-contrasena">Contrasena actual</label><input id="datos-contrasena" name="contrasena_actual" type="password" autocomplete="current-password" required></div><button type="submit" class="btn-guardar">Guardar datos</button>
            </form>
        </div>
        <div class="perfil-account-card" id="contrasena"><h2>Cambiar contrasena</h2><p class="perfil-account-description">Confirma tu contrasena actual antes de crear una nueva.</p>
            <?php if ($flash && $flash['section'] === 'contrasena'): ?><p class="perfil-account-message <?php echo $flash['type'] === 'success' ? 'is-success' : 'is-error'; ?>" role="status"><?php echo htmlspecialchars($flash['message']); ?></p><?php endif; ?>
            <form method="post" action="editarCredenciales.php" class="perfil-account-form"><input type="hidden" name="action" value="password"><input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION['profile_csrf']); ?>">
                <div><label for="clave-actual">Contrasena actual</label><input id="clave-actual" name="contrasena_actual" type="password" autocomplete="current-password" required></div>
                <div><label for="clave-nueva">Nueva contrasena</label><input id="clave-nueva" name="contrasena_nueva" type="password" autocomplete="new-password" minlength="6" required></div>
                <div><label for="clave-confirmar">Confirmar nueva contrasena</label><input id="clave-confirmar" name="confirmar_contrasena" type="password" autocomplete="new-password" minlength="6" required></div><button type="submit" class="btn-guardar">Cambiar contrasena</button>
            </form>
        </div>
    </div>
</div></section>
<?php include __DIR__ . '/componentes/dialogo_recorte_foto.php'; ?>
<script src="<?php echo asset_url('js/recorte-foto-perfil.js'); ?>" defer></script>
<?php include 'componentes/pie.php'; $conn->close(); ?>
