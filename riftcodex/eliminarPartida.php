<?php
require_once __DIR__ . '/servicios/sesion.php';
include 'conexion.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: iniciarSesion.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: perfil.php");
    exit();
}

$partida_id = isset($_POST['partida_id']) ? (int) $_POST['partida_id'] : 0;
$user_id = (int) $_SESSION['user_id'];

if ($partida_id <= 0) {
    header("Location: perfil.php?error=partida_invalida");
    exit();
}

// Verificar que la partida pertenece al usuario antes de eliminar
$stmtCheck = $conn->prepare("SELECT id FROM historial_matchups WHERE id = ? AND user_id = ?");
$stmtCheck->bind_param("ii", $partida_id, $user_id);
$stmtCheck->execute();
$resCheck = $stmtCheck->get_result();

if ($resCheck->num_rows === 0) {
    $stmtCheck->close();
    header("Location: perfil.php?error=no_autorizado");
    exit();
}
$stmtCheck->close();

// Eliminar campeones de la partida primero (integridad referencial)
$stmtCampeones = $conn->prepare("DELETE FROM historial_matchup_campeones WHERE matchup_id = ?");
$stmtCampeones->bind_param("i", $partida_id);
$stmtCampeones->execute();
$stmtCampeones->close();

// Eliminar la partida
$stmtPartida = $conn->prepare("DELETE FROM historial_matchups WHERE id = ? AND user_id = ?");
$stmtPartida->bind_param("ii", $partida_id, $user_id);
$stmtPartida->execute();
$stmtPartida->close();

$conn->close();

$rol = isset($_POST['rol']) ? urlencode($_POST['rol']) : 'todos';
header("Location: perfil.php?rol={$rol}&eliminada=1");
exit();
?>
