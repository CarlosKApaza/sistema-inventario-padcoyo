<div class="pos-layout">
    <section class="pos-catalogo" aria-label="Catálogo de productos">
        <div class="pos-toolbar">
            <label for="buscar-pos" class="visually-hidden">Buscar productos en punto de venta</label>
            <div class="context-search">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" id="buscar-pos" data-context-search
                    placeholder="Buscar producto, código o marca...">
            </div>

            <button type="button" class="pos-filter-button" id="pos-toggle-filtros"
                aria-haspopup="dialog" aria-controls="pos-modal-filtros">
                <i class="bi bi-sliders" aria-hidden="true"></i>
                <span>Filtros</span><span id="pos-filtros-contador" class="pos-filter-count" hidden></span>
            </button>
        </div>

        <div class="pos-modo-panel" id="pos-modo-panel">
            <i class="bi bi-file-earmark-text pos-modo-icon" aria-hidden="true"></i>
            <div class="pos-modo-texto">
                <label for="pos-modo-cotizacion">Modo cotización</label>
                <small id="pos-modo-descripcion">Para presupuestar productos sin stock confirmado, activa el modo cotización.</small>
            </div>
            <div class="form-check form-switch m-0">
                <input class="form-check-input" role="switch" type="checkbox" id="pos-modo-cotizacion" aria-label="Cotización sin reserva de stock" aria-describedby="pos-modo-descripcion" onchange="cambiarModoCotizacionPOS(this)">
            </div>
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

<!-- Filtros: ventana independiente, no desplaza el catálogo -->
<div class="modal fade pos-filters-modal" id="pos-modal-filtros" tabindex="-1" aria-labelledby="pos-filtros-titulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="pos-filtros-titulo">Filtros</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar filtros"></button>
            </div>
            <div class="modal-body">
                <div class="pos-filter-tabs" role="group" aria-label="Tipo de filtro">
                    @foreach(['familia' => 'Familia', 'categoria' => 'Categoría', 'marca' => 'Marca'] as $tipo => $nombre)
                        <button type="button" data-pos-filter-tab="{{ $tipo }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $nombre }}</button>
                    @endforeach
                </div>
                <label class="pos-filter-search">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" id="pos-buscar-filtro" placeholder="Buscar familia..." aria-label="Buscar opciones de filtro">
                </label>
                <div class="pos-filter-options" id="pos-opciones-filtro">
                    @foreach(['familia' => $familias, 'categoria' => $categorias->sortBy('nombre'), 'marca' => $marcas->sortBy('nombre')] as $tipo => $registros)
                        @foreach($registros as $registro)
                            <label class="pos-filter-option" data-pos-filter-group="{{ $tipo }}" @if($tipo !== 'familia') hidden @endif>
                                <input type="checkbox" value="{{ $registro->id }}" data-pos-filter="{{ $tipo }}">
                                <span>{{ $registro->nombre }}</span>
                            </label>
                        @endforeach
                    @endforeach
                    <p id="pos-filtro-sin-opciones" class="pos-filter-empty" hidden>No hay opciones que coincidan.</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="pos-filter-clear" id="pos-limpiar-filtros"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Limpiar filtros</button>
                <span id="pos-filtros-resumen" class="pos-filter-summary" role="status" aria-live="polite">0 seleccionados</span>
            </div>
        </div>
    </div>
</div>

<!-- Detalle del producto: escritorio, tablet y teléfono -->
<div class="modal fade" id="modalDetalleProducto" tabindex="-1" aria-labelledby="detalle-nombre" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg modal-fullscreen-sm-down">
        <div class="modal-content detalle-panel">
            <div class="modal-header detalle-header">
                <span class="detalle-header-title"><i class="bi bi-info-circle" aria-hidden="true"></i> Detalle del producto</span>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body detalle-body">
                <div class="detalle-grid">
                    <div class="detalle-foto">
                        <img id="detalle-img" decoding="async" alt="Producto">
                    </div>
                    <div class="detalle-info">
                        <span id="detalle-categoria" class="detalle-categoria"></span>
                        <h2 id="detalle-nombre"></h2>
                        <div class="detalle-meta">
                            <span>Código: <strong id="detalle-codigo"></strong></span>
                            <span>Marca: <strong id="detalle-marca"></strong></span>
                        </div>
                        <dl class="detalle-datos">
                            <div class="detalle-dato">
                                <dt><i class="bi bi-geo-alt" aria-hidden="true"></i> Ubicación registrada</dt>
                                <dd id="detalle-ubicacion"></dd>
                            </div>
                            <div class="detalle-dato">
                                <dt><i class="bi bi-box" aria-hidden="true"></i> Stock actual</dt>
                                <dd id="detalle-stock"></dd>
                            </div>
                        </dl>
                        <div id="detalle-caracteristicas" hidden>
                            <p id="detalle-descripcion" class="small mb-2" hidden></p>
                            <dl id="detalle-atributos" class="detalle-datos mb-2"></dl>
                        </div>
                        <p id="detalle-disponible" class="detalle-disponible" role="status"></p>
                    </div>
                </div>
            </div>
            <div class="modal-footer detalle-footer">
                <p id="detalle-error" class="detalle-error" role="status" hidden></p>
                <div class="detalle-precio-grupo">
                    <span>Precio unitario</span>
                    <strong id="detalle-precio"></strong>
                </div>
                <div class="detalle-cantidad-grupo">
                    <label for="detalle-cantidad-input">Cantidad</label>
                    <div class="detalle-cantidad">
                        <button id="detalle-menos" type="button" onclick="ajustarContadorModal(-1)" aria-label="Disminuir cantidad">−</button>
                        <input type="number" id="detalle-cantidad-input" value="1" min="1" step="1" inputmode="numeric" oninput="actualizarCantidadModal()" aria-describedby="detalle-disponible detalle-error">
                        <button id="detalle-mas" type="button" onclick="ajustarContadorModal(1)" aria-label="Aumentar cantidad">+</button>
                    </div>
                </div>
                <button type="button" id="btn-detalle-agregar" class="detalle-agregar">
                    <i class="bi bi-cart-plus" aria-hidden="true"></i> Agregar al carrito
                </button>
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
            <div class="px-4 pb-3">
                <label for="cotizar-vigencia" class="form-label">Vigencia (días)</label>
                <input class="form-control" id="cotizar-vigencia" type="number" min="1" max="30" step="1" value="2">
                <p class="small text-muted mt-2">Presupuesto informativo; no reserva ni descuenta existencias.</p>
                <div id="cotizar-estado" class="small" role="status" hidden></div>
                <a id="cotizar-documento" target="_blank" rel="noopener" class="btn btn-outline-dark mt-2" hidden>Ver cotización guardada</a>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-outline-secondary fw-semibold" data-bs-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-dark fw-bold px-4" id="cotizar-guardar" onclick="procesarGenerarCotizacion()">
                    <i class="bi bi-printer me-1"></i> Generar Cotización
                </button>
            </div>
        </div>
    </div>
</div>