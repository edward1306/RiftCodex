<?php
require_once 'servicios/respuesta_objeto_admin.php';
item_admin_require_access();
include 'conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    item_admin_respond(false, 'Usa el formulario para agregar un item.', [], 405);
}

$nombre = item_admin_post_text('nombre');
$imagen = item_admin_post_text('imagen');
$categorias = item_admin_post_categories();
$categoria = $categorias[0] ?? '';

if ($nombre === '' || $imagen === '') {
    item_admin_respond(false, 'Completa nombre e imagen.', [], 422);
}

try {
    $conn->begin_transaction();
    $stmtExiste = $conn->prepare("SELECT id, nombre FROM items WHERE nombre = ? LIMIT 1");
    $stmtExiste->bind_param("s", $nombre);
    $stmtExiste->execute();
    $existe = $stmtExiste->get_result()->fetch_assoc();
    $stmtExiste->close();

    if ($existe) {
        $stmt = $conn->prepare("UPDATE items SET imagen = ?, categoria = NULLIF(?, '') WHERE id = ?");
        $stmt->bind_param("ssi", $imagen, $categoria, $existe['id']);
        $stmt->execute();
        $stmt->close();
        item_categories_save($conn, (int) $existe['id'], $categorias);
        $conn->commit();
        item_admin_respond(true, 'Item actualizado.', ['item' => ['id' => (int) $existe['id'], 'nombre' => $existe['nombre'], 'imagen' => $imagen, 'categoria' => $categoria, 'categorias' => $categorias]]);
    }

    $stmt = $conn->prepare("INSERT INTO items(nombre, imagen, categoria) VALUES(?, ?, NULLIF(?, ''))");
    $stmt->bind_param("sss", $nombre, $imagen, $categoria);
    $stmt->execute();
    $id = (int) $conn->insert_id;
    $stmt->close();
    item_categories_save($conn, $id, $categorias);
    $conn->commit();

    item_admin_respond(true, 'Item agregado.', ['item' => ['id' => $id, 'nombre' => $nombre, 'imagen' => $imagen, 'categoria' => $categoria, 'categorias' => $categorias]]);
} catch (Throwable $e) {
    $conn->rollback();
    item_admin_respond(false, 'No se pudo guardar el item. Tus datos siguen en el formulario.', [], 500);
}
