<?php
require_once 'servicios/autorizacion.php';
require_admin('iniciarSesion.php');
include 'conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: campeones.php');
    exit;
}

$campeonId = (int) ($_POST['campeon_id'] ?? 0);
$kitId = (int) ($_POST['kit_id'] ?? 0);
if ($campeonId > 0 && $kitId > 0) {
    $stmt = $conn->prepare('DELETE FROM champion_ability_kits WHERE id = ? AND campeon_id = ?');
    $stmt->bind_param('ii', $kitId, $campeonId);
    $stmt->execute();
    $stmt->close();
}
header('Location: gestionarKits.php?campeon_id=' . $campeonId . '&ok=Kit eliminado');
exit;
