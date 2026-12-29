<section class="cat-workspace" id="cat-workspace">
    <div class="cat-tabs" role="group" aria-label="Catálogos">
        @foreach(['familia'=>'Familias','categoria'=>'Categorías','marca'=>'Marcas','unidad'=>'Unidades','deposito'=>'Ubicaciones'] as $tipo=>$nombre)
            <button type="button" data-cat-tipo="{{ $tipo }}" class="cat-tab" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $nombre }}</button>
        @endforeach
    </div>
    <div class="cat-body">
        <div class="cat-toolbar">
            <div class="cat-search"><i class="bi bi-search" aria-hidden="true"></i><input type="search" id="cat-buscar" placeholder="Buscar registro..." aria-label="Buscar catálogo"></div>
            <button type="button" class="inv-button inv-primary" id="cat-nuevo"><i class="bi bi-plus-lg"></i> Nuevo registro</button>
        </div>
        <p id="cat-mensaje" role="status" class="cat-message"></p>
        <div class="cat-table-wrap"><table class="cat-table"><thead><tr><th>Nombre</th><th>Información</th><th>Referencias</th><th>Estado</th><th>Acciones</th></tr></thead><tbody id="cat-filas"></tbody></table></div>
    </div>
</section>
<div class="modal fade inv-product-modal" id="cat-modal" tabindex="-1" aria-labelledby="cat-titulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="--bs-modal-width:480px">
        <form class="modal-content" id="cat-form">
            <div class="modal-header"><h2 class="modal-title" id="cat-titulo">Registro</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
            <div class="modal-body cat-form-body">
                <label for="cat-nombre" class="inv-label">Nombre</label><input class="form-control" id="cat-nombre" required maxlength="100">
                <div id="cat-familia-campo" hidden><label for="cat-familia" class="inv-label">Familia</label><select class="form-select" id="cat-familia"></select></div>
                <div id="cat-codigo-campo" hidden><label for="cat-codigo" class="inv-label">Código</label><input class="form-control" id="cat-codigo" maxlength="40"></div>
                <div id="cat-decimales-campo" hidden><label for="cat-decimales" class="inv-label">Decimales</label><select class="form-select" id="cat-decimales">@for($i=0;$i<=3;$i++)<option value="{{ $i }}">{{ $i }}</option>@endfor</select></div>
                <div id="cat-deposito-campo" hidden><label for="cat-deposito-tipo" class="inv-label">Tipo</label><select class="form-select" id="cat-deposito-tipo"><option value="tienda">Tienda</option><option value="deposito">Depósito</option></select></div>
                <label id="cat-activo-campo" class="cat-active" hidden><input type="checkbox" id="cat-activo" checked> Activo</label>
                <p class="cat-message" id="cat-form-error" role="alert"></p>
            </div>
            <div class="modal-footer"><button type="button" class="inv-button" data-bs-dismiss="modal">Cancelar</button><button type="submit" class="inv-button inv-primary" id="cat-guardar">Guardar</button></div>
        </form>
    </div>
</div>
