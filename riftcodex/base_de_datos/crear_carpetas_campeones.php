<?php
// Ejecutar una vez desde la terminal. No modifica registros de la base de datos.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require_once dirname(__DIR__) . '/conexion.php';
require_once dirname(__DIR__) . '/servicios/imagenes_tarjeta_campeon.php';
$result = $conn->query('SELECT nombre FROM campeones ORDER BY nombre');
$count = 0;
while ($champion = $result->fetch_assoc()) {
    champion_card_directory($champion['nombre']);
    $count++;
}
echo 'Carpetas disponibles para ' . $count . ' campeones.' . PHP_EOL;
