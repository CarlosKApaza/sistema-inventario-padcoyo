<div class="module-heading module-heading-icon"><i class="bi bi-cart3" aria-hidden="true"></i><div><h1>Punto de Venta</h1><p>Consulta productos y prepara cotizaciones.</p></div></div>
<div class="pos-layout">
    <section class="pos-catalogo" aria-label="Catálogo de productos">
        <label for="buscar-pos" class="visually-hidden">Buscar productos en punto de venta</label>
        <div class="context-search"><i class="bi bi-search" aria-hidden="true"></i><input type="search" id="buscar-pos" data-context-search placeholder="Buscar producto por nombre o código..." oninput="filtrarProductos()"></div>
        <div class="filter-bar d-flex justify-content-between align-items-center">
            <div class="pos-filtros">

                <select id="filtro-categoria" aria-label="Filtrar por categoría" onchange="filtrarProductos()" class="form-select form-select-sm">
                    <option value="" selected>Por Categoría</option>
                    @foreach($categorias as $categoria)
                    <option value="{{ $categoria->id }}">{{ $categoria->nombre }}</option>
                    @endforeach
                </select>

                <select id="filtro-marca" aria-label="Filtrar por marca" onchange="filtrarProductos()" class="form-select form-select-sm">
                    <option value="" selected>Por Marca</option>
                    @foreach($marcas as $marca)
                    <option value="{{ $marca->id }}">{{ $marca->nombre }}</option>
                    @endforeach
                </select>

            </div>
            <div class="pos-vistas">
                <span class="text-muted">Vista:</span>
                <button class="btn btn-sm btn-dark"><i class="bi bi-grid-fill"></i></button>
                <button class="btn btn-sm btn-outline-secondary border-0" disabled title="Vista de lista pendiente"><i class="bi bi-list-ul"></i></button>
            </div>
        </div>

        <div class="productos-scroll-area">
            <div class="row g-3" id="contenedor-productos">
            </div>
        </div>
    </section>

    <section class="pos-carrito" aria-label="Carrito de venta">
        <div class="cart-container p-3 shadow-sm d-flex flex-column">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="cart-heading m-0"><i class="bi bi-cart3 me-2" aria-hidden="true"></i> Carrito de Venta</h5>
                <button onclick="vaciarCarrito()" class="btn btn-sm btn-outline-danger border-0"><i class="bi bi-trash"></i> Vaciar</button>
            </div>
            <hr class="text-muted mt-0">

            <div id="cart-items-container" class="cart-items flex-grow-1 overflow-auto mb-3">
                <div class="text-center text-muted my-5">
                    <i class="bi bi-bag-x display-4 d-block mb-3 opacity-50"></i>
                    <span class="small">El carrito está vacío.</span>
                </div>
            </div>

            <div class="cart-totals mt-auto pt-3 border-top">
                <div class="d-flex justify-content-between mb-4">
                    <span class="fs-5 text-muted fw-semibold">Total Neto:</span>
                    <span id="cart-total-text" class="fs-4 fw-bold text-dark">Bs. 0.00</span>
                </div>
                <div class="d-grid gap-2">
                    <button type="button" class="btn btn-dark btn-lg fw-bold" disabled title="Cobro pendiente de implementación"><i class="bi bi-cash me-2"></i> Cobrar Efectivo</button>
                    <div class="row g-2">
                        <div class="col-6">
                            <button type="button" class="btn btn-outline-dark w-100" disabled title="QR pendiente de implementación"><i class="bi bi-qr-code me-1"></i> QR</button>
                        </div>
                        <div class="col-6">
                            <button class="btn btn-outline-secondary w-100" onclick="abrirModalCotizar()">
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