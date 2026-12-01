<?php
require_once __DIR__ . '/servicios/sesion.php';
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit();
}

require_once __DIR__ . '/conexion.php';
$userId = (int) $_SESSION['user_id'];
$stmt = $conn->prepare('SELECT foto_perfil FROM usuarios WHERE id = ?');
$stmt->bind_param('i', $userId);
$stmt->execute();
$photo = $stmt->get_result()->fetch_assoc();
$stmt->close();
$conn->close();

if (!$photo || $photo['foto_perfil'] === null) {
    http_response_code(404);
    exit();
}

header('Content-Type: image/jpeg');
echo $photo['foto_perfil'];
