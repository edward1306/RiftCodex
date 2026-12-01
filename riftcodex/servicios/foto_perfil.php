<?php

function riftcodex_prepare_profile_photo(array $file): array
{
    if (in_array(($file['error'] ?? UPLOAD_ERR_NO_FILE), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        return [null, 'La foto supera el limite de carga del servidor.'];
    }
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return [null, 'Selecciona una imagen JPEG o PNG valida.'];
    }
    $path = $file['tmp_name'] ?? '';
    if (!is_string($path) || !is_uploaded_file($path)) {
        return [null, 'No se pudo verificar el archivo enviado.'];
    }
    $size = (int) ($file['size'] ?? 0);
    if ($size < 1 || $size > 7 * 1024 * 1024) {
        return [null, 'La foto debe pesar como maximo 7 MB.'];
    }
    if (!extension_loaded('gd')) {
        return [null, 'El servidor no tiene habilitada la extension GD.'];
    }

    $info = @getimagesize($path);
    $mime = (string) ($info['mime'] ?? '');
    $width = (int) ($info[0] ?? 0);
    $height = (int) ($info[1] ?? 0);
    $type = (int) ($info[2] ?? 0);
    if ($width < 1 || $height < 1 || $width > 4096 || $height > 4096 || $width * $height > 6000000
        || !in_array($mime, ['image/jpeg', 'image/png'], true)
        || ($mime === 'image/jpeg' && $type !== IMAGETYPE_JPEG)
        || ($mime === 'image/png' && $type !== IMAGETYPE_PNG)) {
        return [null, 'Usa una imagen JPEG o PNG valida de hasta 4096 px por lado.'];
    }

    $source = $mime === 'image/jpeg' ? @imagecreatefromjpeg($path) : @imagecreatefrompng($path);
    if (!$source) {
        return [null, 'No se pudo leer la imagen.'];
    }
    $target = imagecreatetruecolor(256, 256);
    if (!$target) {
        imagedestroy($source);
        return [null, 'No se pudo procesar la imagen.'];
    }
    $background = imagecolorallocate($target, 17, 24, 39);
    imagefill($target, 0, 0, $background);
    $square = min($width, $height);
    imagecopyresampled($target, $source, 0, 0, (int) floor(($width - $square) / 2),
        (int) floor(($height - $square) / 2), 256, 256, $square, $square);
    ob_start();
    $encoded = imagejpeg($target, null, 85);
    $jpeg = ob_get_clean();
    imagedestroy($source);
    imagedestroy($target);
    if (!$encoded || !is_string($jpeg) || $jpeg === '') {
        return [null, 'No se pudo guardar la imagen.'];
    }
    return [$jpeg, null];
}
