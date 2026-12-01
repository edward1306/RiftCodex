(() => {
    const control = document.querySelector('[data-photo-control]');
    const dialog = document.querySelector('[data-photo-dialog]');
    if (!control || !dialog) return;
    const input = control.querySelector('[data-photo-input]');
    const preview = control.querySelector('[data-photo-preview]');
    const filename = control.querySelector('[data-photo-filename]');
    const message = control.querySelector('[data-photo-error]');
    const adjust = control.querySelector('[data-photo-adjust]');
    const save = control.querySelector('[data-photo-save]');
    const canvas = dialog.querySelector('[data-crop-canvas]');
    const zoomInput = dialog.querySelector('[data-crop-zoom]');
    const cropError = dialog.querySelector('[data-crop-error]');
    const ctx = canvas.getContext('2d');
    const size = canvas.width;
    if (save) save.disabled = true;
    let committedFile = null;
    let committedOriginal = null;
    let committedPosition = null;
    let draftOriginal = null;
    let image = null;
    let imageUrl = null;
    let previewUrl = null;
    let zoom = 1;
    let offsetX = 0;
    let offsetY = 0;
    let pointer = null;

    const clamp = (value, limit) => Math.max(-limit, Math.min(limit, value));
    const drawing = () => {
        const scale = Math.max(size / image.naturalWidth, size / image.naturalHeight) * zoom;
        const width = image.naturalWidth * scale;
        const height = image.naturalHeight * scale;
        offsetX = clamp(offsetX, Math.max(0, (width - size) / 2));
        offsetY = clamp(offsetY, Math.max(0, (height - size) / 2));
        return {x: (size - width) / 2 + offsetX, y: (size - height) / 2 + offsetY, width, height};
    };
    const render = () => {
        if (!image) return;
        const area = drawing();
        ctx.fillStyle = '#111827';
        ctx.fillRect(0, 0, size, size);
        ctx.drawImage(image, area.x, area.y, area.width, area.height);
    };
    const showError = text => { message.textContent = text; message.hidden = false; };
    const clearError = () => { message.textContent = ''; message.hidden = true; cropError.hidden = true; };
    const restoreInput = () => {
        if (committedFile) {
            const transfer = new DataTransfer();
            transfer.items.add(committedFile);
            input.files = transfer.files;
        } else input.value = '';
    };
    const releaseImage = () => {
        if (imageUrl) URL.revokeObjectURL(imageUrl);
        imageUrl = null;
        image = null;
        pointer = null;
    };
    const closeCrop = () => {
        if (dialog.open) dialog.close();
        draftOriginal = null;
        restoreInput();
        releaseImage();
    };
    const openCrop = file => {
        clearError();
        if (!dialog.showModal || !ctx || !window.DataTransfer || !HTMLCanvasElement.prototype.toBlob) {
            showError('Tu navegador no permite ajustar la foto. Prueba con una versión reciente.');
            restoreInput();
            return;
        }
        releaseImage();
        draftOriginal = file;
        imageUrl = URL.createObjectURL(file);
        const candidate = new Image();
        candidate.onload = () => {
            if (draftOriginal !== file) return;
            if (!candidate.naturalWidth || !candidate.naturalHeight) {
                showError('No se pudo leer la imagen. Elige otro archivo.');
                closeCrop();
                return;
            }
            image = candidate;
            const previous = file === committedOriginal ? committedPosition : null;
            zoom = previous ? previous.zoom : 1;
            offsetX = previous ? previous.x : 0;
            offsetY = previous ? previous.y : 0;
            zoomInput.value = String(zoom);
            render();
            dialog.showModal();
            canvas.focus({preventScroll: true});
        };
        candidate.onerror = () => {
            showError('No se pudo abrir la imagen. Elige un JPEG o PNG válido.');
            closeCrop();
        };
        candidate.src = imageUrl;
    };

    input.addEventListener('change', () => {
        const file = input.files && input.files[0];
        if (!file) return;
        clearError();
        if (file.size > 7 * 1024 * 1024 || file.size === 0) {
            showError('La foto debe pesar como máximo 7 MB.');
            restoreInput();
            return;
        }
        if (!['image/jpeg', 'image/png'].includes(file.type)) {
            showError('Elige una imagen JPEG o PNG.');
            restoreInput();
            return;
        }
        openCrop(file);
    });
    adjust.addEventListener('click', () => { if (committedOriginal) openCrop(committedOriginal); });
    dialog.querySelectorAll('[data-crop-cancel]').forEach(button => button.addEventListener('click', closeCrop));
    dialog.addEventListener('cancel', event => { event.preventDefault(); closeCrop(); });
    zoomInput.addEventListener('input', () => { zoom = Number(zoomInput.value); render(); });
    canvas.addEventListener('pointerdown', event => {
        if (!image) return;
        pointer = {id: event.pointerId, x: event.clientX, y: event.clientY};
        canvas.setPointerCapture(event.pointerId);
    });
    canvas.addEventListener('pointermove', event => {
        if (!pointer || pointer.id !== event.pointerId) return;
        const factor = size / canvas.getBoundingClientRect().width;
        offsetX += (event.clientX - pointer.x) * factor;
        offsetY += (event.clientY - pointer.y) * factor;
        pointer.x = event.clientX;
        pointer.y = event.clientY;
        render();
    });
    const endPointer = () => { pointer = null; };
    canvas.addEventListener('pointerup', endPointer);
    canvas.addEventListener('pointercancel', endPointer);
    canvas.addEventListener('keydown', event => {
        const steps = {ArrowLeft: [10, 0], ArrowRight: [-10, 0], ArrowUp: [0, 10], ArrowDown: [0, -10]};
        if (!steps[event.key]) return;
        event.preventDefault();
        offsetX += steps[event.key][0];
        offsetY += steps[event.key][1];
        render();
    });
    dialog.querySelector('[data-crop-confirm]').addEventListener('click', () => {
        if (!image || !draftOriginal) return;
        const area = drawing();
        const output = document.createElement('canvas');
        output.width = 256;
        output.height = 256;
        const result = output.getContext('2d');
        result.fillStyle = '#111827';
        result.fillRect(0, 0, 256, 256);
        result.drawImage(image, area.x * .8, area.y * .8, area.width * .8, area.height * .8);
        output.toBlob(blob => {
            if (!blob) {
                cropError.textContent = 'No se pudo preparar la foto. Inténtalo de nuevo.';
                cropError.hidden = false;
                return;
            }
            committedFile = new File([blob], 'foto-perfil.jpg', {type: 'image/jpeg'});
            committedOriginal = draftOriginal;
            committedPosition = {zoom, x: offsetX, y: offsetY};
            restoreInput();
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            previewUrl = URL.createObjectURL(blob);
            const avatar = new Image();
            avatar.src = previewUrl;
            avatar.alt = 'Vista previa del recorte elegido';
            preview.replaceChildren(avatar);
            control.dataset.photoReady = 'true';
            filename.textContent = `${committedOriginal.name} · recorte listo`;
            adjust.hidden = false;
            if (save) save.disabled = false;
            closeCrop();
        }, 'image/jpeg', .9);
    });

    const username = document.getElementById('usuario');
    if (username && control.classList.contains('profile-photo-control-register')) {
        username.addEventListener('input', () => {
            if (!committedFile) preview.textContent = (username.value.trim().charAt(0) || 'R').toLocaleUpperCase('es');
        });
    }
})();
