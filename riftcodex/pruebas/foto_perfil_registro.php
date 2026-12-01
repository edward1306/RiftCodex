<?php
// Requiere Apache local, MySQL y la migracion 014: php pruebas/foto_perfil_registro.php
require_once __DIR__ . '/../conexion.php';
function ensure(bool $condition, string $message): void { if (!$condition) throw new RuntimeException($message); }
function visit(string $path, string $cookie, array $fields = null): array {
    $curl = curl_init('http://localhost/riftcodex/' . $path);
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_COOKIEJAR => $cookie, CURLOPT_COOKIEFILE => $cookie, CURLOPT_TIMEOUT => 15]);
    if ($fields !== null) { curl_setopt($curl, CURLOPT_POST, true); curl_setopt($curl, CURLOPT_POSTFIELDS, $fields); }
    $body = curl_exec($curl); $status = curl_getinfo($curl, CURLINFO_HTTP_CODE); $error = curl_error($curl); curl_close($curl);
    ensure($body !== false, $error); return [$status, $body];
}
function token_from(string $html): string {
    ensure((bool) preg_match('/name="csrf" value="([a-f0-9]+)"/', $html, $match), 'CSRF ausente en registro');
    return $match[1];
}
$suffix = bin2hex(random_bytes(5));
$names = ['test_reg_sin_' . $suffix, 'test_reg_con_' . $suffix];
$files = [];
try {
    $cookieOne = tempnam(sys_get_temp_dir(), 'rift_reg_cookie_'); $files[] = $cookieOne;
    [$status, $page] = visit('registro.php', $cookieOne);
    ensure($status === 200 && strpos($page, 'foto-registro') !== false, 'Formulario con foto opcional');
    $token = token_from($page);
    [, $page] = visit('procesar_registro.php', $cookieOne, ['usuario' => $names[0], 'correo' => $names[0] . '@example.test', 'contrasena' => 'ClavePrueba123', 'csrf' => 'incorrecto']);
    ensure(strpos($page, 'formulario venció') !== false, 'CSRF de registro rechazado');
    [, $page] = visit('procesar_registro.php', $cookieOne, ['usuario' => $names[0], 'correo' => $names[0] . '@example.test', 'contrasena' => 'ClavePrueba123', 'csrf' => $token]);
    ensure(strpos($page, 'Registro exitoso') !== false, 'Registro sin foto');
    $stmt = $conn->prepare('SELECT foto_perfil FROM usuarios WHERE usuario = ?'); $stmt->bind_param('s', $names[0]); $stmt->execute(); $row = $stmt->get_result()->fetch_assoc(); $stmt->close();
    ensure($row && $row['foto_perfil'] === null, 'Cuenta sin foto conserva inicial');

    $cookieTwo = tempnam(sys_get_temp_dir(), 'rift_reg_cookie_'); $files[] = $cookieTwo;
    [, $page] = visit('registro.php', $cookieTwo); $token = token_from($page);
    $invalid = tempnam(sys_get_temp_dir(), 'rift_reg_invalid_'); file_put_contents($invalid, 'archivo invalido'); $files[] = $invalid;
    [, $page] = visit('procesar_registro.php', $cookieTwo, ['usuario' => $names[1], 'correo' => $names[1] . '@example.test', 'contrasena' => 'ClavePrueba123', 'csrf' => $token,
        'foto' => new CURLFile($invalid, 'image/png', 'invalid.png')]);
    ensure(strpos($page, 'imagen JPEG o PNG válida') !== false || strpos($page, 'imagen JPEG o PNG valida') !== false, 'Foto invalida rechazada');
    $photo = tempnam(sys_get_temp_dir(), 'rift_reg_photo_'); $files[] = $photo;
    $image = imagecreatetruecolor(400, 240); imagefill($image, 0, 0, imagecolorallocate($image, 52, 110, 180)); imagepng($image, $photo); imagedestroy($image);
    [, $page] = visit('procesar_registro.php', $cookieTwo, ['usuario' => $names[1], 'correo' => $names[1] . '@example.test', 'contrasena' => 'ClavePrueba123', 'csrf' => $token,
        'foto' => new CURLFile($photo, 'image/png', 'photo.png')]);
    ensure(strpos($page, 'Registro exitoso') !== false, 'Registro con foto');
    $stmt = $conn->prepare('SELECT foto_perfil FROM usuarios WHERE usuario = ?'); $stmt->bind_param('s', $names[1]); $stmt->execute(); $row = $stmt->get_result()->fetch_assoc(); $stmt->close();
    $info = $row ? getimagesizefromstring($row['foto_perfil']) : false;
    ensure($info && $info[0] === 256 && $info[1] === 256 && $info[2] === IMAGETYPE_JPEG, 'Foto de registro recortada');

    [, $page] = visit('procesar_inicio_sesion.php', $cookieTwo, ['usuario' => $names[1], 'contrasena' => 'ClavePrueba123']);
    [$status, $profile] = visit('perfil.php?rol=top', $cookieTwo);
    ensure($status === 200 && strpos($profile, 'js/perfil-roles.js') !== false && strpos($profile, 'Top</a>') !== false, 'Perfil por rol y script de navegación');
    [$status, $profile] = visit('perfil.php?rol=mid', $cookieTwo);
    ensure($status === 200 && strpos($profile, 'Mid</a>') !== false, 'Segundo rol disponible');
    echo "OK: registro opcional con/sin foto, CSRF, formato invalido y roles de perfil\n";
} finally {
    foreach ($names as $name) { $stmt = $conn->prepare('DELETE FROM usuarios WHERE usuario = ?'); $stmt->bind_param('s', $name); $stmt->execute(); $stmt->close(); }
    foreach ($files as $file) if (is_file($file)) unlink($file);
    $conn->close();
}
