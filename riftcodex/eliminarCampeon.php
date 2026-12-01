<?php
require_once 'servicios/autorizacion.php';
require_admin('iniciarSesion.php');
include 'conexion.php';
require_once 'servicios/posiciones_imagen_campeon.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Eliminar relaciones primero
$stmtItems = $conn->prepare("DELETE FROM campeon_items WHERE campeon_id = ?");
$stmtItems->bind_param("i", $id);
$stmtItems->execute();

$stmtCounters = $conn->prepare("DELETE FROM campeon_counters WHERE campeon_id = ?");
$stmtCounters->bind_param("i", $id);
$stmtCounters->execute();

$stmtFuertes = $conn->prepare("DELETE FROM campeon_fuertes WHERE campeon_id = ?");
$stmtFuertes->bind_param("i", $id);
$stmtFuertes->execute();

// Eliminar el campeón
$stmtCampeon = $conn->prepare("DELETE FROM campeones WHERE id = ?");
$stmtCampeon->bind_param("i", $id);
$stmtCampeon->execute();

champion_image_position_remove($id);

header("Location: campeones.php");
?>
