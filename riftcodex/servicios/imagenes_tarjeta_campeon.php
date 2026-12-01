<?php
// Biblioteca de imagenes de tarjeta. Solo admite archivos raster verificados.
function champion_card_folder($name) {
    $folder = preg_replace('/[^A-Za-z0-9_-]+/', '-', trim((string) $name));
    return trim($folder, '-') ?: 'Campeon';
}

function champion_card_directory($name) {
    $path = dirname(__DIR__) . '/assets/campeones/' . champion_card_folder($name);
    if (!is_dir($path) && !mkdir($path, 0755, true) && !is_dir($path)) {
        throw new RuntimeException('No se pudo crear la carpeta de imagenes del campeon.');
    }
    return $path;
}

function champion_card_image_type($path) {
    $info = @getimagesize($path);
    $types = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    return $info && isset($types[$info['mime']]) ? $types[$info['mime']] : null;
}

function champion_card_images($name) {
    $directory = dirname(__DIR__) . '/assets/campeones/' . champion_card_folder($name);
    $images = [];
    if (!is_dir($directory)) return $images;
    foreach (scandir($directory) as $file) {
        if (!preg_match('/\.(png|jpe?g|webp|gif)$/i', $file)) continue;
        $path = $directory . '/' . $file;
        if (!is_file($path) || is_link($path) || !champion_card_image_type($path)) continue;
        $images['assets/campeones/' . champion_card_folder($name) . '/' . $file] = $file;
    }
    natcasesort($images);
    return $images;
}

function champion_card_image_resolve($name, $post, $files) {
    $source = $post['imagen_origen'] ?? 'enlace';
    if ($source === 'biblioteca') {
        $selected = trim($post['imagen_biblioteca'] ?? '');
        if (!isset(champion_card_images($name)[$selected])) {
            throw new RuntimeException('Selecciona una imagen disponible en la carpeta del campeon.');
        }
        return $selected;
    }
    if ($source === 'archivo') {
        $upload = $files['imagen_archivo'] ?? [];
        $error = $upload['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException('No se pudo subir la imagen. Selecciona un archivo y revisa el limite de subida del servidor.');
        }
        if (($upload['size'] ?? 0) > 10 * 1024 * 1024) {
            throw new RuntimeException('La imagen debe pesar como maximo 10 MB.');
        }
        $temporary = $upload['tmp_name'] ?? '';
        if (!is_uploaded_file($temporary)) throw new RuntimeException('El archivo subido no es valido.');
        $extension = champion_card_image_type($temporary);
        if (!$extension) throw new RuntimeException('Usa una imagen PNG, JPG, WebP o GIF valida.');
        $original = pathinfo($upload['name'] ?? 'tarjeta', PATHINFO_FILENAME);
        $base = substr(champion_card_folder($original), 0, 70);
        $filename = $base . '-' . bin2hex(random_bytes(8)) . '.' . $extension;
        $directory = champion_card_directory($name);
        if (!move_uploaded_file($temporary, $directory . '/' . $filename)) {
            throw new RuntimeException('No se pudo guardar la imagen en la carpeta del campeon.');
        }
        return 'assets/campeones/' . champion_card_folder($name) . '/' . $filename;
    }
    if ($source !== 'enlace') throw new RuntimeException('Selecciona un origen de imagen valido.');
    $image = trim($post['imagen'] ?? '');
    if ($image === '') throw new RuntimeException('Introduce el enlace o la ruta de la imagen de tarjeta.');
    if (preg_match('~^https?://~i', $image) && filter_var($image, FILTER_VALIDATE_URL)) return $image;
    // Permite rutas locales de imagen existentes dentro del proyecto.
    $real = realpath(dirname(__DIR__) . '/' . $image);
    $root = realpath(dirname(__DIR__)) . DIRECTORY_SEPARATOR;
    if ($real && strpos($real, $root) === 0 && preg_match('/\.(png|jpe?g|webp|gif)$/i', $real) && champion_card_image_type($real)) {
        return str_replace(DIRECTORY_SEPARATOR, '/', substr($real, strlen($root)));
    }
    throw new RuntimeException('Introduce un enlace HTTP/HTTPS o una ruta de imagen local valida.');
}
