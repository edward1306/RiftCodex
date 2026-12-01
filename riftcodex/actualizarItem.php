<?php
require_once 'servicios/respuesta_objeto_admin.php';
item_admin_require_access();
include 'conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    item_admin_respond(false, 'Usa el formulario para editar un item.', [], 405);
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$nombre = item_admin_post_text('nombre');
$imagen = item_admin_post_text('imagen');
$categorias = item_admin_post_categories();
$categoria = $categorias[0] ?? '';

if ($id <= 0 || $nombre === '' || $imagen === '') {
    item_admin_respond(false, 'Completa nombre e imagen para actualizar el item.', [], 422);
}

try {
    $stmtActual = $conn->prepare('SELECT id FROM items WHERE id = ?');
    $stmtActual->bind_param('i', $id);
    $stmtActual->execute();
    $actual = $stmtActual->get_result()->fetch_assoc();
    $stmtActual->close();
    if (!$actual) {
        item_admin_respond(false, 'Este item ya no existe. Recarga la lista para actualizarla.', [], 404);
    }

    $stmtDuplicado = $conn->prepare("SELECT id FROM items WHERE nombre = ? AND id <> ? LIMIT 1");
    $stmtDuplicado->bind_param("si", $nombre, $id);
    $stmtDuplicado->execute();
    $duplicado = $stmtDuplicado->get_result()->fetch_assoc();
    $stmtDuplicado->close();

    if ($duplicado) {
        item_admin_respond(false, 'Ya existe otro item con ese nombre.', [], 409);
    }

    $conn->begin_transaction();
    $stmt = $conn->prepare("UPDATE items SET nombre = ?, imagen = ?, categoria = NULLIF(?, '') WHERE id = ?");
    $stmt->bind_param("sssi", $nombre, $imagen, $categoria, $id);
    $stmt->execute();
    $stmt->close();
    item_categories_save($conn, $id, $categorias);
    $conn->commit();

    item_admin_respond(true, 'Cambios guardados.', ['item' => ['id' => $id, 'nombre' => $nombre, 'imagen' => $imagen, 'categoria' => $categoria, 'categorias' => $categorias]]);
} catch (Throwable $e) {
    $conn->rollback();
    item_admin_respond(false, 'No se pudo actualizar el item. Tus cambios siguen en el formulario.', [], 500);
}
