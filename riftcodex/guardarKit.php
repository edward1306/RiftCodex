<?php
require_once 'servicios/autorizacion.php';
require_admin('iniciarSesion.php');
include 'conexion.php';
require_once 'servicios/kits_campeon.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: campeones.php');
    exit;
}

$campeonId = (int) ($_POST['campeon_id'] ?? 0);
$kitId = (int) ($_POST['kit_id'] ?? 0);
$nombre = trim((string) ($_POST['nombre'] ?? ''));
if ($campeonId <= 0 || $nombre === '') {
    header('Location: gestionarKits.php?campeon_id=' . $campeonId . '&error=El kit necesita un nombre');
    exit;
}

try {
    $savedId = champion_kit_save($conn, $campeonId, $kitId, $nombre, $_POST['abilities'] ?? []);
    if ($savedId <= 0) {
        throw new RuntimeException('No se encontro el kit');
    }
    header('Location: gestionarKits.php?campeon_id=' . $campeonId . '&kit_id=' . $savedId . '&ok=Kit guardado correctamente');
    exit;
} catch (Throwable $e) {
    header('Location: gestionarKits.php?campeon_id=' . $campeonId . '&error=No se pudo guardar el kit');
    exit;
}
