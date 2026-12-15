<div class="modal" data-media-modal data-url="{{ route('admin.media.index') }}" hidden>
    <div class="modal-box">
        <div class="modal-head">
            <strong>Biblioteca de imagens</strong>
            <input type="search" data-media-search placeholder="Buscar imagem" style="max-width:260px">
            <label class="btn btn-sm" style="margin:0">Enviar do computador<input type="file" accept="image/*" data-media-upload hidden></label>
            <button type="button" class="modal-close" data-media-close aria-label="Fechar">×</button>
        </div>
        <div class="modal-body"><div class="pick-grid" data-media-grid></div></div>
    </div>
</div>
