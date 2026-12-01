<?php
require_once dirname(__DIR__) . '/servicios/imagenes_tarjeta_campeon.php';
$cardName = $cardChampion['nombre'] ?? '';
$cardValue = $cardChampion['imagen'] ?? '';
$cardLibrary = $cardName !== '' ? champion_card_images($cardName) : [];
?>
<div class="grupo-formulario champion-card-image-picker">
    <label for="imagen_origen">Imagen de tarjeta</label>
    <select id="imagen_origen" name="imagen_origen" onchange="riftcodexCardImageSource(this)">
        <option value="enlace">Enlace o ruta actual</option>
        <option value="archivo">Subir desde mi dispositivo</option>
        <?php if ($cardName !== ''): ?><option value="biblioteca">Elegir de la carpeta del campeon</option><?php endif; ?>
    </select>
    <div data-card-image-source="enlace">
        <label for="imagen">Enlace o ruta de la imagen</label>
        <input type="text" id="imagen" name="imagen" value="<?php echo htmlspecialchars($cardValue, ENT_QUOTES, 'UTF-8'); ?>" placeholder="https://... o assets/campeones/..." required>
    </div>
    <div data-card-image-source="archivo" hidden>
        <label for="imagen_archivo">Elegir imagen</label>
        <input type="file" id="imagen_archivo" name="imagen_archivo" accept="image/png,image/jpeg,image/webp,image/gif" disabled>
        <small>PNG, JPG, WebP o GIF. Hasta 10 MB; tambien se aplica el limite de tu hosting.</small>
    </div>
    <?php if ($cardName !== ''): ?>
    <div data-card-image-source="biblioteca" hidden>
        <label for="imagen_biblioteca">Imagen disponible</label>
        <select id="imagen_biblioteca" name="imagen_biblioteca" onchange="riftcodexCardLibraryPreview(this)" disabled>
            <option value="">Selecciona una imagen</option>
            <?php foreach ($cardLibrary as $path => $filename): ?>
            <option value="<?php echo htmlspecialchars($path, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($filename, ENT_QUOTES, 'UTF-8'); ?></option>
            <?php endforeach; ?>
        </select>
        <small>Carpeta: assets/campeones/<?php echo htmlspecialchars(champion_card_folder($cardName)); ?>/</small>
        <?php if (!$cardLibrary): ?><small>Aun no hay imagenes. Sube una desde tu dispositivo o coloca un archivo en esta carpeta y recarga.</small><?php endif; ?>
    </div>
    <?php endif; ?>
    <small>La vista previa muestra la imagen elegida; pulsa Guardar para aplicarla.</small>
</div>
<script>
// El cambio de origen funciona incluso si el script general esta en cache.
function riftcodexCardLibraryPreview(select) {
    const preview = document.getElementById('championPreviewImg');
    const container = document.getElementById('championPreviewImage');
    if (preview) {
        if (select.value) preview.src = select.value;
        else preview.removeAttribute('src');
    }
    if (container) container.classList.toggle('has-image', !!select.value);
}

function riftcodexCardImageSource(select) {
    const picker = select.closest('.champion-card-image-picker');
    if (!picker) return;
    picker.querySelectorAll('[data-card-image-source]').forEach(section => {
        const active = section.dataset.cardImageSource === select.value;
        section.hidden = !active;
        section.style.display = active ? 'block' : 'none';
        section.querySelectorAll('input, select').forEach(input => {
            input.disabled = !active;
            input.required = active;
        });
    });
    const library = picker.querySelector('#imagen_biblioteca');
    if (select.value === 'biblioteca' && library) {
        if (!library.value && library.options.length === 2) library.selectedIndex = 1;
        library.dispatchEvent(new Event('change', {bubbles: true}));
    }
}
</script>
