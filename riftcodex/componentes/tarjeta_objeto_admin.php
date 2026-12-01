<?php $selectedItemCategories = $item['categorias'] ?? []; ?>
<article class="item-admin-card" data-item-id="<?php echo (int) $item['id']; ?>" data-item-name="<?php echo htmlspecialchars($item['nombre'], ENT_QUOTES, 'UTF-8'); ?>" data-item-categories="<?php echo htmlspecialchars(implode(',', $selectedItemCategories), ENT_QUOTES, 'UTF-8'); ?>">
    <div class="item-admin-card-summary">
        <img <?php if ($item['imagen'] !== ''): ?>src="<?php echo htmlspecialchars($item['imagen'], ENT_QUOTES, 'UTF-8'); ?>"<?php endif; ?> alt="<?php echo htmlspecialchars($item['nombre'], ENT_QUOTES, 'UTF-8'); ?>" loading="lazy" decoding="async">
        <div>
            <span data-item-category-label><?php echo htmlspecialchars($selectedItemCategories ? implode(' · ', array_map('item_category_label', $selectedItemCategories)) : 'Sin clasificar'); ?></span>
            <h3><?php echo htmlspecialchars($item['nombre']); ?></h3>
        </div>
    </div>

    <div class="item-admin-actions">
        <details class="item-edit-disclosure">
            <summary>Editar</summary>
            <form action="actualizarItem.php" method="POST" class="item-edit-form" data-item-action="edit">
                <input type="hidden" name="id" value="<?php echo (int) $item['id']; ?>">
                <label>
                    <span>Nombre</span>
                    <input type="text" name="nombre" value="<?php echo htmlspecialchars($item['nombre'], ENT_QUOTES, 'UTF-8'); ?>" required>
                </label>
                <fieldset class="item-category-options">
                    <legend>Areas del item</legend>
                    <input type="hidden" name="categorias[]" value="">
                    <div>
                        <?php foreach (item_categories() as $category => $label): ?>
                            <label class="item-category-option"><input type="checkbox" name="categorias[]" value="<?php echo $category; ?>" <?php echo in_array($category, $selectedItemCategories, true) ? 'checked' : ''; ?>><span><?php echo htmlspecialchars($label); ?></span></label>
                        <?php endforeach; ?>
                    </div>
                    <small>Marca todas las que correspondan.</small>
                </fieldset>
                <label>
                    <span>Enlace o ruta de la imagen</span>
                    <input type="text" name="imagen" value="<?php echo htmlspecialchars($item['imagen'], ENT_QUOTES, 'UTF-8'); ?>" required>
                </label>
                <div class="item-edit-preview">
                    <img <?php if ($item['imagen'] !== ''): ?>src="<?php echo htmlspecialchars($item['imagen'], ENT_QUOTES, 'UTF-8'); ?>"<?php endif; ?> alt="Vista previa del item" loading="lazy">
                    <small>Vista previa</small>
                </div>
                <div class="item-edit-buttons">
                    <button type="submit">Guardar cambios</button>
                    <button type="button" class="item-edit-cancel" data-cancel-item>Cancelar</button>
                </div>
                <p class="item-form-feedback" data-item-feedback role="status" aria-live="polite"></p>
            </form>
        </details>

        <form action="eliminarItem.php" method="POST" class="item-delete-form" data-item-action="delete" onsubmit="return confirm('Eliminar este item? Tambien se quitara de las builds donde aparezca.');">
            <input type="hidden" name="id" value="<?php echo (int) $item['id']; ?>">
            <button type="submit">Eliminar</button>
        </form>
    </div>
</article>
