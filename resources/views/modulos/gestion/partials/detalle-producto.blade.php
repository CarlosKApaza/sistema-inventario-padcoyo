<div class="modal fade inv-detail-modal" id="inv-detalle-producto" tabindex="-1" aria-labelledby="inv-detalle-titulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="inv-detalle-titulo">Detalle del producto</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p id="inv-detalle-estado" class="inv-detail-status" role="status"></p>
                <div id="inv-detalle-contenido" hidden>
                    <div class="inv-detail-identity">
                        <img id="inv-detalle-img" alt="Fotografía del producto">
                        <div>
                            <h3 id="inv-detalle-nombre"></h3>
                            <div id="inv-detalle-codigo" class="inv-detail-muted"></div>
                            <span id="inv-detalle-stock" class="inv-stock"></span>
                        </div>
                    </div>
                    <dl id="inv-detalle-clasificacion" class="inv-detail-list"></dl>
                    <section class="inv-detail-section">
                        <h3>Precios</h3>
                        <dl id="inv-detalle-precios" class="inv-detail-list"></dl>
                    </section>
                    <section class="inv-detail-section">
                        <h3>Existencias por ubicación</h3>
                        <div id="inv-detalle-ubicaciones"></div>
                    </section>
                    <section class="inv-detail-section" id="inv-detalle-extra">
                        <h3>Información adicional</h3>
                        <p id="inv-detalle-descripcion"></p>
                        <dl id="inv-detalle-atributos" class="inv-detail-list"></dl>
                    </section>
                    <section class="inv-detail-section">
                        <div class="inv-history-head">
                            <h3>Historial de precios</h3>
                            <select class="form-select form-select-sm" id="inv-historial-tipo" aria-label="Tipo de precio">
                                <option value="">Todos</option>
                                <option value="compra">Compra</option>
                                <option value="venta">Venta</option>
                            </select>
                        </div>
                        <p id="inv-historial-estado" class="inv-detail-muted" role="status"></p>
                        <div id="inv-historial-filas" class="inv-history-list"></div>
                        <div class="inv-history-nav">
                            <button type="button" class="inv-button" id="inv-historial-anterior" disabled>Anterior</button>
                            <span id="inv-historial-pagina"></span>
                            <button type="button" class="inv-button" id="inv-historial-siguiente" disabled>Siguiente</button>
                        </div>
                    </section>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="inv-button" data-bs-dismiss="modal">Cerrar</button>
                <button type="button" id="inv-detalle-editar" class="inv-button inv-primary" disabled><i class="bi bi-pencil" aria-hidden="true"></i> Editar producto</button>
            </div>
        </div>
    </div>
</div>
