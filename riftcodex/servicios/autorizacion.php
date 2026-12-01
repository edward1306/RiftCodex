<?php
require_once dirname(__DIR__) . '/servicios/sesion.php';

// ID usado solo para bootstrap de rol admin en el proceso de login.
const ADMIN_USER_ID = 1;

function is_admin() {
    return isset($_SESSION['rol']) && is_string($_SESSION['rol']) && strtolower(trim($_SESSION['rol'])) === 'admin';
}

function require_admin($loginRedirect = 'iniciarSesion.php', $deniedRedirect = 'accesoDenegado.php') {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . $loginRedirect . '?error=debes_iniciar_sesion');
        exit();
    }

    if (!is_admin()) {
        header('Location: ' . $deniedRedirect);
        exit();
    }
}
?>
