<?php
require_once 'servicios/respuesta_objeto_admin.php';
item_admin_require_access();
include 'conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    item_admin_respond(false, 'Usa el formulario para eliminar un item.', [], 405);
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
if ($id <= 0) {
    item_admin_respond(false, 'Item invalido.', [], 422);
}

try {
    $conn->begin_transaction();
    foreach (['champion_build_items', 'campeon_items'] as $table) {
        $stmtRelation = $conn->prepare("DELETE FROM {$table} WHERE item_id = ?");
        $stmtRelation->bind_param('i', $id);
        $stmtRelation->execute();
        $stmtRelation->close();
    }

    $stmt = $conn->prepare('DELETE FROM items WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $deleted = $stmt->affected_rows > 0;
    $stmt->close();

    if (!$deleted) {
        throw new Exception('Item no encontrado');
    }

    $conn->commit();
    item_admin_respond(true, 'Item eliminado correctamente.', ['id' => $id]);
} catch (Throwable $e) {
    $conn->rollback();
    item_admin_respond(false, 'No se pudo eliminar el item. Intentalo de nuevo.', [], 500);
}
