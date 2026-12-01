<?php
require_once __DIR__ . '/servicios/sesion.php';
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/servicios/foto_perfil.php';

function registration_fail(string $message): void {
    $_SESSION['registration_error'] = $message;
    $_SESSION['registration_values'] = [
        'usuario' => trim((string) ($_POST['usuario'] ?? '')),
        'correo' => trim((string) ($_POST['correo'] ?? '')),
    ];
    header('Location: registro.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: registro.php'); exit(); }
if (!isset($_SESSION['registration_csrf']) || !hash_equals($_SESSION['registration_csrf'], (string) ($_POST['csrf'] ?? ''))) {
    registration_fail('La sesión del formulario venció. Recarga la página e inténtalo de nuevo.');
}

$usuario = trim((string) ($_POST['usuario'] ?? ''));
$correo = trim((string) ($_POST['correo'] ?? ''));
$plainPassword = (string) ($_POST['contrasena'] ?? '');
if ($usuario === '' || strlen($usuario) > 50) registration_fail('Ingresa un usuario de hasta 50 caracteres.');
if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($correo) > 100) registration_fail('Ingresa un correo válido.');
if (strlen($plainPassword) < 6) registration_fail('La contraseña debe tener al menos 6 caracteres.');

$jpeg = null;
$upload = $_FILES['foto'] ?? [];
if (is_array($upload) && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    [$jpeg, $photoError] = riftcodex_prepare_profile_photo($upload);
    if ($photoError !== null) registration_fail($photoError);
}

$stmt = $conn->prepare('SELECT id FROM usuarios WHERE usuario = ? OR correo = ? LIMIT 1');
$stmt->bind_param('ss', $usuario, $correo);
$stmt->execute();
$stmt->store_result();
$exists = $stmt->num_rows > 0;
$stmt->close();
if ($exists) registration_fail('El usuario o correo ya están registrados.');

$hash = password_hash($plainPassword, PASSWORD_DEFAULT);
$role = 'user';
$stmt = $conn->prepare('INSERT INTO usuarios (usuario, correo, contrasena, rol, foto_perfil) VALUES (?, ?, ?, ?, ?)');
$stmt->bind_param('sssss', $usuario, $correo, $hash, $role, $jpeg);
$saved = $stmt->execute();
$stmt->close();
if (!$saved) registration_fail('No se pudo crear la cuenta. Inténtalo de nuevo.');

unset($_SESSION['registration_csrf'], $_SESSION['registration_values'], $_SESSION['registration_error']);
$_SESSION['success'] = 'Registro exitoso. Ahora puedes iniciar sesión.';
header('Location: iniciarSesion.php');
exit();
