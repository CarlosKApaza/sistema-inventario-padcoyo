<div class="pos-layout">
    <section class="pos-catalogo" aria-label="Catálogo de productos">
        <div class="pos-toolbar">
            <label for="buscar-pos" class="visually-hidden">Buscar productos en punto de venta</label>
            <div class="context-search">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" id="buscar-pos" data-context-search
                    placeholder="Buscar por código, nombre, marca o descripción...">
            </div>

            <button type="button" class="pos-filter-button" id="pos-toggle-filtros"
                aria-expanded="false" aria-controls="pos-panel-filtros">
                <i class="bi bi-sliders" aria-hidden="true"></i>
                <span>Filtros</span>
            </button>
        </div>

        <div class="pos-filter-panel" id="pos-panel-filtros" hidden>
            <div class="pos-filter-field">
                <label for="filtro-marca">Marca</label>
                <select id="filtro-marca" class="form-select form-select-sm">
                    <option value="">Todas las marcas</option>
                    @foreach($marcas as $marca)
                        <option value="{{ $marca->id }}">{{ $marca->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="pos-limpiar-filtros">
                Limpiar filtros
            </button>
        </div>

        <div class="pos-category-bar" aria-label="Categorías de productos">
            <button type="button" class="pos-category-arrow" id="pos-categorias-anterior"
                aria-label="Ver categorías anteriores" disabled>
                <i class="bi bi-chevron-left" aria-hidden="true"></i>
            </button>

            <div class="pos-category-track" id="pos-categorias">
                <button type="button" class="pos-category-chip is-active" data-categoria="" aria-pressed="true">
                    <i class="bi bi-grid" aria-hidden="true"></i>
                    Todos
                </button>
                @foreach($categorias as $categoria)
                    <button type="button" class="pos-category-chip" data-categoria="{{ $categoria->id }}" aria-pressed="false">
                        {{ $categoria->nombre }}
                    </button>
                @endforeach
            </div>

            <button type="button" class="pos-category-arrow" id="pos-categorias-siguiente"
                aria-label="Ver más categorías" disabled>
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
            </button>

            <input type="hidden" id="filtro-categoria" value="">
        </div>

        <div class="visually-hidden" id="pos-resultados" role="status" aria-live="polite"></div>
        <div class="productos-scroll-area">
            <div class="row g-3" id="contenedor-productos">
            </div>
        </div>
    </section>

    <section class="pos-carrito" aria-label="Carrito de venta">
        <div class="cart-container p-3 shadow-sm d-flex flex-column">
            <div class="cart-header d-flex justify-content-between align-items-center">
                <div class="cart-title-group">
                    <h5 class="cart-heading m-0"><i class="bi bi-cart3 me-2" aria-hidden="true"></i> Carrito de Venta</h5>
                    <span id="cart-count" class="cart-count" aria-live="polite" hidden></span>
                </div>
                <button type="button" id="cart-clear" onclick="vaciarCarrito()" class="btn btn-sm btn-outline-danger border-0" disabled><i class="bi bi-trash" aria-hidden="true"></i> Vaciar</button>
            </div>

            <p id="cart-feedback" class="cart-feedback" role="status" hidden></p>
            <div id="cart-items-container" class="cart-items flex-grow-1 overflow-auto mb-3">
                <div class="cart-empty d-flex flex-column align-items-center justify-content-center text-muted">
                    <i class="bi bi-bag-x display-4 mb-3 opacity-50" aria-hidden="true"></i>
                    <span class="small fw-semibold">El carrito está vacío.</span>
                </div>
            </div>

            <div class="cart-totals mt-auto pt-3 border-top">
                <div class="d-flex justify-content-between mb-4">
                    <span class="fs-5 text-muted fw-semibold">Total Neto:</span>
                    <span id="cart-total-text" aria-live="polite" class="fs-4 fw-bold text-dark">Bs. 0.00</span>
                </div>
                <div class="d-grid gap-2">
                    <button type="button" class="btn btn-dark btn-lg fw-bold" disabled title="Cobro pendiente de implementación"><i class="bi bi-cash me-2"></i> Cobrar Efectivo</button>
                    <div class="row g-2">
                        <div class="col-6">
                            <button type="button" class="btn btn-outline-dark w-100" disabled title="QR pendiente de implementación"><i class="bi bi-qr-code me-1"></i> QR</button>
                        </div>
                        <div class="col-6">
                            <button type="button" id="cart-quote" class="btn btn-outline-secondary w-100" onclick="abrirModalCotizar()" disabled>
                                <i class="bi bi-file-pdf me-1"></i> Cotizar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Modal Detalle del Producto Modificado -->
<div class="modal fade" id="modalDetalleProducto" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 pt-1">
                <div class="row">
                    <div class="col-md-5 text-center mb-3 mb-md-0">
                        <img id="detalle-img" src="" class="img-fluid rounded object-fit-cover shadow-sm" style="height: 250px; width: 100%;" alt="Producto">
                    </div>
                    <div class="col-md-7">
                        <span id="detalle-categoria" class="badge bg-secondary mb-2"></span>
                        <h4 id="detalle-nombre" class="fw-bold mb-1"></h4>
                        <p class="text-muted small mb-3">Código: <span id="detalle-codigo"></span> | Marca: <span id="detalle-marca" class="fw-semibold"></span></p>

                        <div class="bg-light rounded p-3 mb-3">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted"><i class="bi bi-geo-alt me-1"></i>Ubicación:</span>
                                <span id="detalle-ubicacion" class="fw-medium"></span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted"><i class="bi bi-box me-1"></i>Stock actual:</span>
                                <span id="detalle-stock" class="fw-bold text-dark fs-5"></span>
                            </div>
                        </div>

                        <!-- AQUÍ ESTÁ EL NUEVO CONTADOR -->
                        <div class="d-flex justify-content-between align-items-center mt-4">
                            <h3 id="detalle-precio" class="fw-bold text-primary mb-0"></h3>

                            <div class="d-flex align-items-center gap-2">
                                <div class="input-group" style="width: 140px;">
                                    <button class="btn btn-outline-secondary" type="button" onclick="ajustarContadorModal(-1)">-</button>
                                    <input type="number" id="detalle-cantidad-input" class="form-control text-center fw-bold" value="1" min="1">
                                    <button class="btn btn-outline-secondary" type="button" onclick="ajustarContadorModal(1)">+</button>
                                </div>
                                <button id="btn-detalle-agregar" class="btn btn-dark px-4 rounded-pill fw-semibold shadow-sm">
                                    <i class="bi bi-cart-plus me-2"></i> Agregar
                                </button>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


<div class="modal fade" id="modalCotizacionCliente" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-file-earmark-text me-2"></i> Datos de la Cotización</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label for="cotizar-cliente-nombre" class="form-label fw-semibold">Nombre del Cliente / Empresa</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-person"></i></span>
                        <input type="text" class="form-control" id="cotizar-cliente-nombre" placeholder="Ej. Ing. Juan Carlos Mendoza o Constructora ...">
                    </div>
                </div>

                <div class="mb-0">
                    <label for="cotizar-cliente-contacto" class="form-label fw-semibold">Celular / Teléfono (Opcional)</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-telephone"></i></span>
                        <input type="text" class="form-control" id="cotizar-cliente-contacto" placeholder="Ej. 76543210">
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-outline-secondary fw-semibold" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-dark fw-bold px-4" onclick="procesarGenerarCotizacion()">
                    <i class="bi bi-printer me-1"></i> Generar Cotización
                </button>
            </div>
        </div>
    </div>
</div>