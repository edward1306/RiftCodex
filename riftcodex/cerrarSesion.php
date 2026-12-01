<?php
require_once __DIR__ . '/servicios/sesion.php';
session_destroy();
header("Location: iniciarSesion.php");
exit();
?>
