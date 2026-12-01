<?php
// Ejecutar con Apache local y la migracion 014 aplicada: php pruebas/integracion_cuenta_perfil.php
require_once __DIR__ . '/../conexion.php';

function check(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}
function request_page(string $path, string $cookie, array $fields = null): array {
    $curl = curl_init('http://localhost/riftcodex/' . $path);
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_COOKIEJAR => $cookie, CURLOPT_COOKIEFILE => $cookie, CURLOPT_TIMEOUT => 15]);
    if ($fields !== null) { curl_setopt($curl, CURLOPT_POST, true); curl_setopt($curl, CURLOPT_POSTFIELDS, $fields); }
    $body = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error = curl_error($curl);
    curl_close($curl);
    check($body !== false, $error);
    return [$status, $body];
}
function csrf(string $html): string {
    check((bool) preg_match('/name="csrf" value="([a-f0-9]+)"/', $html, $match), 'Falta CSRF');
    return $match[1];
}

$suffix = bin2hex(random_bytes(5));
$ids = []; $files = [];
try {
    foreach (['uno', 'dos'] as $label) {
        $name = 'test_foto_' . $label . '_' . $suffix;
        $email = $name . '@example.test';
        $hash = password_hash('ClavePrueba123', PASSWORD_DEFAULT);
        $role = 'user';
        $stmt = $conn->prepare('INSERT INTO usuarios (usuario, correo, contrasena, rol) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('ssss', $name, $email, $hash, $role);
        check($stmt->execute(), 'No se pudo crear usuario de prueba');
        $ids[] = $conn->insert_id; $stmt->close();
    }
    $cookieOne = tempnam(sys_get_temp_dir(), 'rift_cookie_');
    $cookieTwo = tempnam(sys_get_temp_dir(), 'rift_cookie_');
    $files[] = $cookieOne; $files[] = $cookieTwo;
    [$status] = request_page('procesar_inicio_sesion.php', $cookieOne, ['usuario' => 'test_foto_uno_' . $suffix, 'contrasena' => 'ClavePrueba123']);
    check($status === 200, 'Login de usuario 1');
    [$status] = request_page('procesar_inicio_sesion.php', $cookieTwo, ['usuario' => 'test_foto_dos_' . $suffix, 'contrasena' => 'ClavePrueba123']);
    check($status === 200, 'Login de usuario 2');
    [$status, $profile] = request_page('perfil.php', $cookieOne);
    check($status === 200 && strpos($profile, 'test_foto_uno_') !== false, 'Perfil sin foto');
    [$status, $edit] = request_page('editarCredenciales.php', $cookieOne);
    check($status === 200 && strpos($edit, 'foto-input') !== false, 'Editar cuenta sin foto');
    $token = csrf($edit);
    [$status] = request_page('fotoPerfil.php', $cookieOne);
    check($status === 404, 'Sin foto debe responder 404');

    $invalid = tempnam(sys_get_temp_dir(), 'rift_invalid_'); file_put_contents($invalid, 'texto'); $files[] = $invalid;
    [, $body] = request_page('editarCredenciales.php', $cookieOne, ['action' => 'photo_upload', 'csrf' => $token, 'foto' => new CURLFile($invalid, 'text/plain', 'invalid.txt')]);
    check(strpos($body, 'imagen JPEG o PNG valida') !== false, 'Formato invalido rechazado');

    $photo = tempnam(sys_get_temp_dir(), 'rift_photo_'); $files[] = $photo;
    $image = imagecreatetruecolor(400, 200); $color = imagecolorallocate($image, 10, 150, 100); imagefill($image, 0, 0, $color);
    imagepng($image, $photo); imagedestroy($image);
    $validPng = file_get_contents($photo);
    file_put_contents($photo, $validPng . str_repeat('x', 3 * 1024 * 1024));
    check(filesize($photo) > 2 * 1024 * 1024, 'Imagen de prueba mayor de 2 MB');
    [, $body] = request_page('editarCredenciales.php', $cookieOne, ['action' => 'photo_upload', 'csrf' => $token, 'foto' => new CURLFile($photo, 'image/png', 'photo.png')]);
    check(strpos($body, 'Foto actualizada') !== false, 'Carga de PNG mayor de 2 MB');
    [$status, $jpegOne] = request_page('fotoPerfil.php', $cookieOne);
    $info = getimagesizefromstring($jpegOne);
    check($status === 200 && substr($jpegOne, 0, 2) === "\xFF\xD8" && $info[0] === 256 && $info[1] === 256 && $info[2] === IMAGETYPE_JPEG, 'Foto recortada a JPEG 256');
    file_put_contents($photo, $validPng . str_repeat('x', 7 * 1024 * 1024 - strlen($validPng)));
    clearstatcache(true, $photo);
    check(filesize($photo) === 7 * 1024 * 1024, 'Imagen exactamente de 7 MB');
    [, $body] = request_page('editarCredenciales.php', $cookieOne, ['action' => 'photo_upload', 'csrf' => $token, 'foto' => new CURLFile($photo, 'image/png', 'exact.png')]);
    check(strpos($body, 'Foto actualizada') !== false, 'Imagen de 7 MB aceptada');
    $large = tempnam(sys_get_temp_dir(), 'rift_large_'); file_put_contents($large, $validPng . str_repeat('x', 7 * 1024 * 1024)); $files[] = $large;
    [, $body] = request_page('editarCredenciales.php', $cookieOne, ['action' => 'photo_upload', 'csrf' => $token, 'foto' => new CURLFile($large, 'image/png', 'large.png')]);
    check(strpos($body, 'maximo 7 MB') !== false, 'Imagen mayor de 7 MB rechazada');
    [$status] = request_page('fotoPerfil.php?id=' . $ids[0], $cookieTwo);
    check($status === 404, 'El segundo usuario no puede leer la primera foto');

    $image = imagecreatetruecolor(300, 500); $color = imagecolorallocate($image, 180, 60, 30); imagefill($image, 0, 0, $color);
    imagejpeg($image, $photo); imagedestroy($image);
    [, $body] = request_page('editarCredenciales.php', $cookieOne, ['action' => 'photo_upload', 'csrf' => $token, 'foto' => new CURLFile($photo, 'image/jpeg', 'new.jpg')]);
    check(strpos($body, 'Foto actualizada') !== false, 'Sustitucion de JPEG');
    [, $jpegTwo] = request_page('fotoPerfil.php', $cookieOne);
    check($jpegOne !== $jpegTwo, 'La foto se sustituyo');

    [, $body] = request_page('editarCredenciales.php', $cookieOne, ['action' => 'identity', 'csrf' => 'incorrecto', 'usuario' => 'alterado', 'correo' => 'alterado@example.test', 'contrasena_actual' => 'ClavePrueba123']);
    check(strpos($body, 'formulario vencio') !== false, 'CSRF rechazado');
    [, $body] = request_page('editarCredenciales.php', $cookieOne, ['action' => 'identity', 'csrf' => $token, 'usuario' => 'test_foto_uno_' . $suffix, 'correo' => 'nuevo_' . $suffix . '@example.test', 'contrasena_actual' => 'mal']);
    check(strpos($body, 'no es correcta') !== false, 'Contrasena actual requerida');
    [, $body] = request_page('editarCredenciales.php', $cookieOne, ['action' => 'identity', 'csrf' => $token, 'usuario' => 'test_foto_uno_' . $suffix, 'correo' => 'nuevo_' . $suffix . '@example.test', 'contrasena_actual' => 'ClavePrueba123']);
    check(strpos($body, 'Datos de cuenta actualizados') !== false, 'Cambio de correo');
    [, $body] = request_page('editarCredenciales.php', $cookieOne, ['action' => 'password', 'csrf' => $token, 'contrasena_actual' => 'ClavePrueba123', 'contrasena_nueva' => 'NuevaClave123', 'confirmar_contrasena' => 'NuevaClave123']);
    check(strpos($body, 'Contrasena actualizada') !== false, 'Cambio de contrasena');
    $stmt = $conn->prepare('SELECT correo, contrasena FROM usuarios WHERE id = ?'); $stmt->bind_param('i', $ids[0]); $stmt->execute(); $row = $stmt->get_result()->fetch_assoc(); $stmt->close();
    check($row['correo'] === 'nuevo_' . $suffix . '@example.test' && password_verify('NuevaClave123', $row['contrasena']), 'Datos persistidos');

    [, $body] = request_page('editarCredenciales.php', $cookieOne, ['action' => 'photo_remove', 'csrf' => $token]);
    check(strpos($body, 'Foto eliminada') !== false, 'Eliminacion de foto');
    [$status] = request_page('fotoPerfil.php', $cookieOne);
    check($status === 404, 'Foto eliminada no disponible');
    echo "OK: foto, reemplazo, eliminacion, invalidos, aislamiento, CSRF y cuenta\n";
} finally {
    foreach ($ids as $id) { $stmt = $conn->prepare('DELETE FROM usuarios WHERE id = ?'); $stmt->bind_param('i', $id); $stmt->execute(); $stmt->close(); }
    foreach ($files as $file) if (is_file($file)) unlink($file);
    $conn->close();
}
