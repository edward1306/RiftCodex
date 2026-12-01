<dialog class="profile-crop-dialog" data-photo-dialog aria-labelledby="profileCropTitle">
    <div class="profile-crop-header">
        <div><span>FOTO DE PERFIL</span><h2 id="profileCropTitle">Ajustar foto</h2></div>
        <button type="button" class="profile-crop-close" data-crop-cancel aria-label="Cerrar recorte">×</button>
    </div>
    <p class="profile-crop-description">Arrastra la imagen para centrarla dentro del círculo. Usa el control para acercarla; con teclado, usa las flechas para moverla.</p>
    <div class="profile-crop-stage" data-crop-stage>
        <canvas width="320" height="320" tabindex="0" data-crop-canvas aria-label="Recorte de foto. Arrastra o usa las flechas para mover la imagen."></canvas>
        <span class="profile-crop-ring" aria-hidden="true"></span>
    </div>
    <label class="profile-crop-zoom" for="profileCropZoom"><span>Acercar imagen</span><input id="profileCropZoom" type="range" min="1" max="3" step="0.01" value="1" data-crop-zoom></label>
    <p class="profile-crop-error" data-crop-error role="alert" hidden></p>
    <div class="profile-crop-actions"><button type="button" class="profile-crop-cancel" data-crop-cancel>Cancelar</button><button type="button" class="profile-crop-confirm" data-crop-confirm>Usar este recorte</button></div>
</dialog>
