<?php
function item_categories() {
    return [
        'peleadores' => 'Peleadores',
        'asesinos' => 'Asesinos',
        'tiradores' => 'Tiradores',
        'magicos' => 'Mágicos',
        'defensivos' => 'Defensivos',
        'soporte' => 'Soporte',
        'botas' => 'Botas',
    ];
}

function item_category_label($category) {
    return item_categories()[$category ?? ''] ?? 'Sin clasificar';
}

function item_categories_save($conn, $itemId, $categories) {
    $delete = $conn->prepare('DELETE FROM item_category_assignments WHERE item_id = ?');
    $delete->bind_param('i', $itemId);
    $delete->execute();
    $delete->close();
    $insert = $conn->prepare('INSERT INTO item_category_assignments (item_id, categoria) VALUES (?, ?)');
    foreach ($categories as $category) {
        $insert->bind_param('is', $itemId, $category);
        $insert->execute();
    }
    $insert->close();
}

function item_categories_load_all($conn) {
    $categories = [];
    $result = $conn->query('SELECT item_id, categoria FROM item_category_assignments ORDER BY item_id, categoria');
    while ($row = $result->fetch_assoc()) $categories[(int) $row['item_id']][] = $row['categoria'];
    return $categories;
}
