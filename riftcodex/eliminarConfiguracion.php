<?php
require_once 'servicios/autorizacion.php';
require_admin('iniciarSesion.php');
include 'conexion.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$campeonId = isset($_GET['campeon_id']) ? (int) $_GET['campeon_id'] : 0;

if ($id > 0) {
    $stmt = $conn->prepare("DELETE FROM champion_builds WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
}

header('Location: gestionarConfiguraciones.php?campeon_id=' . $campeonId . '&ok=Build eliminada');
exit;
