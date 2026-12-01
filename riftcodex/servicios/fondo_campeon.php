<?php
function obtener_fondo_detalle_campeon($campeon) {
    $fondoPersonalizado = trim($campeon['imagen_fondo'] ?? '');
    if ($fondoPersonalizado !== '') return $fondoPersonalizado;

    $imagenPrincipal = trim($campeon['imagen_principal'] ?? $campeon['imagen'] ?? '');
    $partesUrl = parse_url($imagenPrincipal);
    $host = strtolower($partesUrl['host'] ?? '');
    $ruta = $partesUrl['path'] ?? '';

    if ($host === 'ddragon.leagueoflegends.com' && preg_match('~/img/champion/([^/]+)\.(?:png|jpg|jpeg|webp)$~i', $ruta, $coincidencias)) {
        return 'https://ddragon.leagueoflegends.com/cdn/img/champion/splash/'
            . rawurlencode($coincidencias[1]) . '_0.jpg';
    }

    return $imagenPrincipal;
}
