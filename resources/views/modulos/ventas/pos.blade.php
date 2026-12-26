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
        <div class="cart-container shadow-sm d-flex flex-column">
            <div class="cart-header d-flex justify-content-between align-items-center">
                <div class="cart-title-group">
                    <h5 class="cart-heading m-0">
                        <i class="bi bi-cart3" aria-hidden="true"></i>
                        Carrito de Venta <span id="cart-count" class="cart-count" aria-live="polite">(0)</span>
                    </h5>
                </div>
                <button type="button" id="cart-clear" onclick="vaciarCarrito()" class="cart-clear" disabled>
                    <i class="bi bi-trash" aria-hidden="true"></i> Vaciar
                </button>
            </div>

            <p id="cart-feedback" class="cart-feedback" role="status" hidden></p>
            <div id="cart-items-container" class="cart-items flex-grow-1 overflow-auto">
                <div class="cart-empty d-flex flex-column align-items-center justify-content-center text-muted">
                    <i class="bi bi-bag-x display-4 mb-3 opacity-50" aria-hidden="true"></i>
                    <span class="small fw-semibold">El carrito está vacío.</span>
                </div>
            </div>

            <div class="cart-totals mt-auto">
                <div class="cart-client">
                    <i class="bi bi-person" aria-hidden="true"></i>
                    <div>
                        <label for="cart-client-select">Cliente</label>
                        <select id="cart-client-select" disabled title="Registro y selección de clientes pendientes">
                            <option>Cliente de mostrador</option>
                        </select>
                    </div>
                    <button type="button" disabled title="Módulo de clientes pendiente" aria-label="Registrar cliente (pendiente)">
                        <i class="bi bi-plus-lg" aria-hidden="true"></i>
                    </button>
                </div>

                <details id="cart-discount" class="cart-discount" ontoggle="recordarPanelDescuento(this.open)">
                    <summary>
                        <i class="bi bi-tag" aria-hidden="true"></i>
                        <span>Descuento</span>
                        <span id="cart-discount-value" class="cart-discount-value" hidden></span>
                        <i class="bi bi-chevron-down cart-discount-chevron" aria-hidden="true"></i>
                    </summary>
                    <div class="cart-discount-controls">
                        <div class="cart-discount-types" role="group" aria-label="Tipo de descuento">
                            <button type="button" id="cart-discount-percent" aria-label="Porcentaje" aria-pressed="true" onclick="cambiarTipoDescuento('porcentaje')">%</button>
                            <button type="button" id="cart-discount-fixed" aria-label="Bolivianos" aria-pressed="false" onclick="cambiarTipoDescuento('fijo')">Bs</button>
                        </div>
                        <label class="cart-discount-input">
                            <span class="visually-hidden">Valor del descuento</span>
                            <input type="number" id="cart-discount-input" min="0" max="100" step="0.01" inputmode="decimal" value="0" oninput="editarDescuento(this.value)" onchange="actualizarResumenCarrito()">
                            <span id="cart-discount-unit">%</span>
                        </label>
                        <button type="button" class="cart-discount-reset" onclick="quitarDescuento()">Quitar</button>
                    </div>
                    <p class="cart-discount-note">Descuento de venta en borrador; aún no se guarda en cotizaciones.</p>
                </details>

                <div id="cart-breakdown" class="cart-breakdown" hidden>
                    <div><span>Subtotal</span><strong id="cart-subtotal-text">Bs. 0.00</strong></div>
                    <div><span id="cart-discount-label">Descuento</span><strong id="cart-discount-text" class="cart-discount-amount">− Bs. 0.00</strong></div>
                </div>

                <div class="cart-total-line">
                    <span>Total a Cobrar</span>
                    <strong id="cart-total-text" aria-live="polite">Bs. 0.00</strong>
                </div>

                <div class="cart-actions" role="group" aria-label="Método de pago y cotización">
                    <button type="button" class="cart-action" data-cart-payment="efectivo" aria-pressed="true" onclick="seleccionarPagoCarrito('efectivo')" disabled>
                        <i class="bi bi-cash" aria-hidden="true"></i> Efectivo
                    </button>
                    <button type="button" class="cart-action" data-cart-payment="transferencia" aria-pressed="false" onclick="seleccionarPagoCarrito('transferencia')" disabled title="Transferencia bancaria manual (auxiliar)">
                        <i class="bi bi-arrow-left-right" aria-hidden="true"></i> Transferencia
                    </button>
                    <button type="button" class="cart-action" data-cart-payment="qr" aria-pressed="false" onclick="seleccionarPagoCarrito('qr')" disabled>
                        <i class="bi bi-qr-code" aria-hidden="true"></i> QR
                    </button>
                    <button type="button" id="cart-quote" class="cart-action" onclick="abrirModalCotizar()" disabled>
                        <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Cotizar
                    </button>
                </div>

                <button type="button" id="cart-checkout" class="cart-checkout" disabled title="Registro de ventas y cobro pendientes">
                    <i class="bi bi-cash-register" aria-hidden="true"></i>
                    <span id="cart-checkout-label">Cobrar Venta (Bs. 0.00)</span>
                </button>
                <p id="cart-quote-note" class="cart-payment-note" hidden>Para cotizar, quita el descuento: la cotización actual aún no lo admite.</p>
                <p class="cart-payment-note">Cobro pendiente de implementación. Selección de pago solo para el borrador.</p>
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