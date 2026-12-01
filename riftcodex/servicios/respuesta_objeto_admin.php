<?php
require_once dirname(__DIR__) . '/servicios/autorizacion.php';
require_once dirname(__DIR__) . '/servicios/categorias_objetos.php';

function item_admin_wants_json() {
    return strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
}

function item_admin_respond($success, $message, $data = [], $status = 200) {
    if (item_admin_wants_json()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(array_merge(['success' => $success, 'message' => $message], $data), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    } else {
        header('Location: agregarItem.php?' . ($success ? 'ok' : 'error') . '=' . rawurlencode($message));
    }
    exit;
}

function item_admin_require_access() {
    if (item_admin_wants_json() && (!isset($_SESSION['user_id']) || !is_admin())) {
        item_admin_respond(false, 'Tu sesion ha terminado o no tienes permiso. Inicia sesion y vuelve a intentarlo.', [], 403);
    }
    require_admin('iniciarSesion.php');
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
}

function item_admin_post_text($field) {
    return isset($_POST[$field]) && is_string($_POST[$field]) ? trim($_POST[$field]) : '';
}

function item_admin_post_categories() {
    $categories = $_POST['categorias'] ?? [item_admin_post_text('categoria')];
    if (!is_array($categories)) item_admin_respond(false, 'Selecciona las areas del item.', [], 422);
    foreach ($categories as $category) {
        if (!is_string($category) || ($category !== '' && !array_key_exists($category, item_categories()))) {
            item_admin_respond(false, 'Selecciona areas validas para el item.', [], 422);
        }
    }
    return array_values(array_intersect(array_keys(item_categories()), $categories));
}
