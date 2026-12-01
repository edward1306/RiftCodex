(function () {
    var input = document.getElementById('foto-registro');
    var preview = document.getElementById('registro-photo-preview');
    var username = document.getElementById('usuario');
    var filename = document.getElementById('registro-photo-name');
    if (!input || !preview || !username) return;
    var objectUrl = null;

    function showInitial() {
        preview.textContent = (username.value.trim().charAt(0) || 'R').toLocaleUpperCase('es');
    }
    username.addEventListener('input', function () {
        if (!input.files || !input.files.length) showInitial();
    });
    input.addEventListener('change', function () {
        input.setCustomValidity('');
        if (objectUrl) { URL.revokeObjectURL(objectUrl); objectUrl = null; }
        var file = input.files && input.files[0];
        if (!file) { showInitial(); filename.textContent = 'Sin foto seleccionada'; return; }
        if (file.size > 7 * 1024 * 1024) {
            input.setCustomValidity('La foto debe pesar como máximo 7 MB.');
            input.reportValidity(); input.value = ''; showInitial(); filename.textContent = 'Sin foto seleccionada'; return;
        }
        if (file.type !== 'image/jpeg' && file.type !== 'image/png') {
            input.setCustomValidity('Elige una foto JPEG o PNG.');
            input.reportValidity(); input.value = ''; showInitial(); filename.textContent = 'Sin foto seleccionada'; return;
        }
        filename.textContent = file.name;
        objectUrl = URL.createObjectURL(file);
        var image = new Image();
        image.alt = 'Vista previa de la foto elegida';
        image.src = objectUrl;
        image.onload = function () {
            while (preview.firstChild) preview.removeChild(preview.firstChild);
            preview.appendChild(image);
        };
        image.onerror = function () { showInitial(); };
    });
})();
