<?php
require_once 'servicios/autorizacion.php';
require_admin('iniciarSesion.php');
include 'conexion.php';
require_once 'servicios/categorias_objetos.php';
include 'componentes/encabezado.php';

$items = [];
$itemCategories = item_categories_load_all($conn);
$resItems = $conn->query("SELECT id, nombre, imagen, categoria FROM items ORDER BY nombre ASC");
if ($resItems) {
    while ($item = $resItems->fetch_assoc()) {
        $item['categorias'] = $itemCategories[(int) $item['id']] ?? [];
        $items[] = $item;
    }
}

$mensajeExito = isset($_GET['ok']) ? trim($_GET['ok']) : '';
$mensajeError = isset($_GET['error']) ? trim($_GET['error']) : '';
?>

<section class="item-admin-page">
    <div class="champions-page-head">
        <div>
            <p class="champions-eyebrow">Administracion</p>
            <h1 class="titulo">Items</h1>
            <p class="champions-subtitle">Agrega y edita los items de tus builds. Los cambios se guardan sin salir de la lista.</p>
        </div>

        <div class="champions-head-actions">
            <div class="champions-stat">
                <span>Total</span>
                <strong data-item-total><?php echo count($items); ?></strong>
            </div>
            <a class="champions-admin-add" href="migrar.php">Gestionar migraciones</a>
        </div>
    </div>

    <?php if ($mensajeExito !== ''): ?>
        <p class="success meta-feedback"><?php echo htmlspecialchars($mensajeExito); ?></p>
    <?php endif; ?>
    <?php if ($mensajeError !== ''): ?>
        <p class="error meta-feedback"><?php echo htmlspecialchars($mensajeError); ?></p>
    <?php endif; ?>

    <div class="item-admin-layout">
        <form action="guardarItem.php" method="POST" class="champion-form-card item-admin-form" data-item-action="create">
            <div class="champion-form-card-head">
                <span class="form-step">01</span>
                <div>
                    <h2>Agregar item</h2>
                    <p>Marca todas las areas que correspondan. Si el nombre ya existe, se actualizaran su imagen y areas.</p>
                </div>
            </div>

            <div class="grupo-formulario">
                <label for="nombre">Nombre del item</label>
                <input type="text" id="nombre" name="nombre" placeholder="Ej: Infinity Edge" required>
            </div>

            <fieldset class="item-category-options">
                <legend>Areas del item</legend>
                <input type="hidden" name="categorias[]" value="">
                <div>
                    <?php foreach (item_categories() as $category => $label): ?>
                        <label class="item-category-option"><input type="checkbox" name="categorias[]" value="<?php echo $category; ?>"><span><?php echo htmlspecialchars($label); ?></span></label>
                    <?php endforeach; ?>
                </div>
                <small>Puedes marcar varias. Sin ninguna seleccion, el item queda sin clasificar.</small>
            </fieldset>

            <div class="grupo-formulario">
                <label for="imagen">Enlace o ruta de la imagen</label>
                <input type="text" id="imagen" name="imagen" placeholder="https://... o assets/logo.png" required>
            </div>

            <div class="item-create-preview" id="itemCreatePreview">
                <img id="itemCreatePreviewImage" src="" alt="">
                <span>Vista previa del item</span>
            </div>

            <p class="item-form-feedback" data-item-feedback role="status" aria-live="polite"></p>
            <div class="acciones-formulario item-create-actions">
                <button type="submit" class="btn-guardar">Guardar item</button>
                <a href="index.php" class="btn-cancelar">Cancelar</a>
            </div>
        </form>

        <section class="champion-form-card item-gallery-card">
            <div class="champion-form-card-head">
                <span class="form-step">02</span>
                <div>
                    <h2>Items agregados</h2>
                    <p>Estos son los items que apareceran al crear builds.</p>
                </div>
            </div>

            <div class="item-gallery-toolbar">
                <label for="itemSearch" class="sr-only">Buscar item</label>
                <input type="search" id="itemSearch" placeholder="Buscar item..." autocomplete="off">
                <button type="button" class="item-search-clear" id="itemSearchClear" hidden>Limpiar</button>
                <span id="itemSearchCount" role="status"><?php echo count($items); ?> items</span>
            </div>

            <div class="item-area-filter">
                <label for="itemCategoryFilter">Filtrar por area</label>
                <select id="itemCategoryFilter">
                    <option value="all">Todas las areas</option>
                    <option value="">Sin clasificar</option>
                    <?php foreach (item_categories() as $category => $label): ?>
                        <option value="<?php echo $category; ?>"><?php echo htmlspecialchars($label); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="item-admin-grid">
                <?php if (empty($items)): ?>
                    <p class="no-data" data-items-empty>No hay items registrados todavia.</p>
                <?php endif; ?>

                <?php foreach ($items as $item): ?>
                    <?php include 'componentes/tarjeta_objeto_admin.php'; ?>
                <?php endforeach; ?>
            </div>
            <p class="sin-resultados item-no-results" id="itemNoResults">No se encontraron items.</p>
        </section>
    </div>
</section>

<template id="itemCardTemplate">
    <?php $item = ['id' => 0, 'nombre' => '', 'imagen' => '', 'categorias' => []]; include 'componentes/tarjeta_objeto_admin.php'; ?>
</template>
<div class="item-admin-notice" id="itemAdminNotice" role="status" aria-live="polite" hidden></div>
<script src="<?php echo asset_url('js/administrar-objetos.js'); ?>" defer></script>

<?php include 'componentes/pie.php'; ?>
