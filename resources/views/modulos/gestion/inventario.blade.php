<section class="inv-panel inv-workspace" id="inv-workspace" data-pagina="1">
    <div class="inv-overview" aria-label="Resumen general del inventario">
        <div class="inv-metric"><i class="bi bi-box-seam" aria-hidden="true"></i><div><span class="inv-metric-label">Productos</span><strong id="inv-total-productos">—</strong></div></div>
        <div class="inv-metric"><i class="bi bi-buildings" aria-hidden="true"></i><div><span class="inv-metric-label">Ubicaciones activas</span><strong>{{ $depositos->count() }}</strong></div></div>
        <div class="inv-metric inv-metric-warning"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i><div><span class="inv-metric-label">Stock bajo</span><strong id="inv-total-bajo">—</strong></div></div>
        <div class="inv-metric inv-metric-empty"><i class="bi bi-box" aria-hidden="true"></i><div><span class="inv-metric-label">Sin stock</span><strong id="inv-total-agotado">—</strong></div></div>
        <div class="inv-metric"><i class="bi bi-clipboard" aria-hidden="true"></i><div><span class="inv-metric-label">Por inventariar</span><strong id="inv-total-pendiente">—</strong></div></div>
    </div>
    <aside class="inv-sidebar" id="inv-sidebar" aria-label="Filtros del inventario">
        <div class="inv-sidebar-head">
            <span><i class="bi bi-sliders" aria-hidden="true"></i> Filtros</span>
            <span id="inv-filtros-resumen" class="inv-filter-total" aria-live="polite">0</span>
        </div>
        <div id="inv-opciones-filtro" class="inv-sidebar-options">
            @foreach(['familia'=>$familias,'categoria'=>$categorias->sortBy('nombre'),'marca'=>$marcas->sortBy('nombre'),'ubicacion'=>$depositosFiltro] as $tipo=>$registros)
                <div class="inv-filter-field">
                    <div class="inv-filter-label">{{ ['familia'=>'Familia','categoria'=>'Categoría','marca'=>'Marca','ubicacion'=>'Ubicación'][$tipo] }}</div>
                    <details class="inv-filter-dropdown" data-inv-filter-container="{{ $tipo }}">
                        <summary><span data-inv-filter-caption>Todas</span><i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
                        <div class="inv-filter-list">
                            <input type="search" class="inv-filter-query" placeholder="Buscar..." aria-label="Buscar {{ $tipo }}" data-inv-filter-query="{{ $tipo }}">
                            @foreach($registros as $registro)
                                <label class="inv-filter-option" data-inv-filter-group="{{ $tipo }}">
                                    <input type="checkbox" value="{{ $registro->id }}" data-inv-filter="{{ $tipo }}">
                                    <span>{{ $registro->nombre }}</span>
                                </label>
                            @endforeach
                            <label class="inv-filter-option" data-inv-filter-group="{{ $tipo }}">
                                <input type="checkbox" value="sin_registro" data-inv-filter="{{ $tipo }}">
                                <span>{{ ['familia'=>'Sin familia','categoria'=>'Sin categoría','marca'=>'Sin marca','ubicacion'=>'Sin depósito registrado'][$tipo] }}</span>
                            </label>
                        </div>
                    </details>
                </div>
            @endforeach
            <fieldset class="inv-filter-stock">
                <legend class="inv-filter-label">Estado de stock</legend>
                @foreach(['disponible'=>'Con stock (no bajo)','bajo'=>'Stock bajo','agotado'=>'Sin stock','pendiente'=>'Por inventariar'] as $valor=>$nombre)
                    <label class="inv-filter-option" data-inv-filter-group="stock">
                        <input type="checkbox" value="{{ $valor }}" data-inv-filter="stock">
                        <span>{{ $nombre }}</span>
                    </label>
                @endforeach
            </fieldset>
            <p class="inv-filter-note">Stock total del producto, no solo del depósito seleccionado.</p>
        </div>
        <button type="button" class="inv-button inv-clear-filters" id="inv-limpiar-filtros" disabled><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Limpiar filtros</button>
    </aside>
    <div class="inv-main">
        <div class="inv-toolbar">
            <div class="inv-toolbar-search">
                <button type="button" id="inv-toggle-filtros" class="inv-button inv-filter-button" aria-expanded="true" aria-controls="inv-sidebar" title="Mostrar u ocultar filtros">
                    <i class="bi bi-sliders" aria-hidden="true"></i><span>Filtros</span>
                </button>
                <label for="buscar-inventario" class="visually-hidden">Buscar en inventario</label>
                <div class="context-search inv-search"><i class="bi bi-search" aria-hidden="true"></i><input type="search" id="buscar-inventario" data-context-search placeholder="Buscar producto, código, marca..." oninput="filtrarInventarioContexto(true)"></div>
            </div>
            <div class="inv-toolbar-actions">
                <button type="button" class="inv-button" onclick="abrirLecturaExcelInventario()" title="Analizar archivo Excel"><i class="bi bi-upload"></i> Importar</button>
                <button type="button" class="inv-button" onclick="exportarExcelInventario(this)" title="Descargar catálogo Excel con códigos permanentes"><i class="bi bi-download"></i> Exportar</button>
                <button class="inv-button inv-primary" onclick="abrirModalProducto()"><i class="bi bi-plus-lg"></i> Nuevo producto</button>
            </div>
        </div>
    <div class="inv-table-wrap table-responsive">
        <table class="table inv-table align-middle m-0">
            <thead><tr>
                <th scope="col">Producto</th><th scope="col">Unidad</th><th scope="col">Categoría</th><th scope="col">Marca</th><th scope="col">Ubicación</th><th scope="col">Compra (Bs)</th><th scope="col">Venta (Bs)</th><th scope="col">Stock</th><th scope="col">Acciones</th>
            </tr></thead>
            <tbody id="tabla-inventario-body">
                <tr>
                    <td colspan="9" class="text-center py-4 text-muted">
                        <div class="spinner-border spinner-border-sm text-secondary me-2" role="status"></div>
                        Cargando inventario...
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

        <div class="inv-pagination">
            <label class="inv-page-size">Mostrar
                <select id="inv-tamano-pagina" aria-label="Productos por página">
                    <option value="10">10</option><option value="25" selected>25</option><option value="50">50</option>
                </select>
                por página
            </label>
            <div class="inv-resultados" id="inv-resultados" role="status" aria-live="polite"></div>
            <nav id="inv-paginas" class="inv-pages" aria-label="Páginas de inventario"></nav>
        </div>
    </div>
</section>

@include('modulos.gestion.partials.lectura-excel')
@include('modulos.gestion.partials.detalle-producto')

<!-- ================= MODAL DE PRODUCTOS ================= -->

<div class="modal fade inv-product-modal" id="modalProducto" tabindex="-1" aria-labelledby="modalProductoLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalProductoLabel">Nuevo producto</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <form id="formProducto" class="d-flex flex-column overflow-hidden" onsubmit="guardarProducto(event)">
                <div class="modal-body overflow-auto">
                    <!-- ID Oculto para saber si editamos o creamos -->
                    <input type="hidden" id="producto_id" name="producto_id">

                    <div class="inv-form-layout">
                        <aside class="inv-form-media" aria-label="Fotografía y características">
                            <div class="inv-section-title">Fotografía</div>
                            <div class="inv-photo">
                                <input type="file" class="visually-hidden" id="imagen" name="imagen"
                                    accept="image/png,image/jpeg,image/webp" onchange="mostrarVistaPrevia(this)" aria-describedby="inv-photo-help">
                                <label class="inv-photo-target" for="imagen">
                                    <img id="vista-previa-img" class="inv-preview" alt="Vista previa del producto">
                                    <span class="inv-photo-action"><i class="bi bi-camera" aria-hidden="true"></i> <span id="inv-photo-action">Subir fotografía</span></span>
                                </label>
                            </div>
                            <p class="form-text inv-photo-note" id="inv-photo-help">JPG, PNG o WEBP · máx. 5 MB</p>
                            <div class="inv-photo-meta">
                                <span id="inv-photo-filename" class="inv-photo-filename" aria-live="polite"></span>
                                <button type="button" id="inv-photo-reset" class="inv-button inv-photo-reset" onclick="descartarFotoProducto()" hidden>Deshacer selección</button>
                            </div>
                            <p id="inv-photo-error" class="inv-error" role="alert"></p>
                    <fieldset class="inv-attributes">
                        <legend class="inv-section-title">Características <span class="fw-normal">(opcional)</span></legend>
                        <div id="filas-atributos-producto" class="d-flex flex-column gap-2"></div>
                        <button type="button" class="inv-button inv-add-attribute" id="agregar-atributo-producto" onclick="agregarFilaAtributoProducto()">
                            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Añadir atributo
                        </button>
                        <p class="form-text mb-0">Ej. Diámetro = 6 mm.</p>
                    </fieldset>


                        </aside>
                        <div class="inv-form-fields">
                            <section class="inv-form-section" aria-label="Datos básicos">
                                <h6 class="inv-section-title">Datos básicos</h6>
                    <div class="row g-2">
                        <div class="col-sm-8">
                            <label for="nombre" class="inv-label" >Nombre del producto</label>
                            <input type="text" class="form-control" name="nombre" id="nombre" maxlength="150" required>
                        </div>
                        <div class="col-sm-4">
                            <label for="codigo" class="inv-label" >Código (SKU)</label>
                            <input type="text" class="form-control" id="codigo" readonly placeholder="Automático">
                        </div>
                        <div class="col-sm-6">
                            <label for="familia_producto" class="inv-label" >Familia</label>
                            <div class="inv-select-add"><select id="familia_producto" class="form-select" onchange="filtrarCategoriasProducto()">
                                <option value="">Sin familia</option>
                                @foreach($familias as $familia)
                                    <option value="{{ $familia->id }}" @if($familia->activo === false) data-inactivo="1" @endif>{{ $familia->nombre }}{{ $familia->activo === false ? ' (inactiva)' : '' }}</option>
                                @endforeach
                            </select><button type="button" class="inv-button inv-add" onclick="abrirAltaCatalogo('familia')" aria-label="Añadir familia"><i class="bi bi-plus-lg"></i></button></div>
                        </div>
                        <div class="col-sm-6">
                            <label for="categoria_id" class="inv-label" >Categoría</label>
                            <div class="inv-select-add"><select class="form-select" name="categoria_id" id="categoria_id">
                                <option value="">Seleccionar categoría</option>
                                @foreach($categorias as $cat)
                                    <option value="{{ $cat->id }}" data-familia="{{ $cat->familia_id ?? '' }}" @if($cat->activo === false || $cat->familia?->activo === false) data-inactivo="1" @endif>{{ $cat->nombre }}{{ $cat->activo === false || $cat->familia?->activo === false ? ' (inactiva)' : '' }}</option>
                                @endforeach
                            </select><button type="button" class="inv-button inv-add" onclick="abrirAltaCatalogo('categoria')" aria-label="Añadir categoría"><i class="bi bi-plus-lg"></i></button></div>
                        </div>
                        <div class="col-sm-6">
                            <label for="marca_id" class="inv-label" >Marca</label>
                            <div class="inv-select-add"><select class="form-select" name="marca_id" id="marca_id">
                                <option value="">Sin marca</option>
                                @foreach($marcas as $mar)
                                    <option value="{{ $mar->id }}" @if($mar->activo === false) data-inactivo="1" @endif>{{ $mar->nombre }}{{ $mar->activo === false ? ' (inactiva)' : '' }}</option>
                                @endforeach
                            </select><button type="button" class="inv-button inv-add" onclick="abrirAltaCatalogo('marca')" aria-label="Añadir marca"><i class="bi bi-plus-lg"></i></button></div>
                        </div>
                        <div class="col-sm-6">
                            <label for="unidad_medida" class="inv-label" >Unidad de medida</label>
                            <div class="inv-select-add"><select name="unidad_medida" id="unidad_medida" onchange="ajustarPasoStockInventario(); actualizarConfirmacionExistencias(true)" class="form-select" required>
                                <option value="" selected>Seleccionar unidad</option>
                                @foreach($unidades as $unidad)
                                    <option value="{{ $unidad->codigo }}" data-decimales="{{ $unidad->decimales }}" @if($unidad->activo === false) data-inactivo="1" @endif>{{ $unidad->nombre }} ({{ $unidad->codigo }}){{ $unidad->activo === false ? ' (inactiva)' : '' }}</option>
                                @endforeach
                            </select><button type="button" class="inv-button inv-add" onclick="abrirAltaCatalogo('unidad')" aria-label="Añadir unidad de medida"><i class="bi bi-plus-lg"></i></button></div>
                        </div>
                    </div>


                    <div id="alta-catalogo" class="inv-quick" hidden>
                        <div class="inv-quick-head"><strong id="alta-titulo"></strong><button type="button" class="inv-button inv-add" onclick="cerrarAltaCatalogo()" aria-label="Cerrar alta rápida"><i class="bi bi-x-lg"></i></button></div>
                        <p id="alta-contexto" class="form-text"></p>
                        <label for="alta-nombre" class="inv-label">Nombre</label>
                        <input id="alta-nombre" class="form-control" maxlength="100">
                        <div id="alta-unidad" class="row g-2 mt-1" hidden>
                            <div class="col-6"><label for="alta-codigo" class="inv-label">Código</label><input id="alta-codigo" class="form-control" maxlength="12" placeholder="L"></div>
                            <div class="col-6"><label for="alta-decimales" class="inv-label">Decimales</label><select id="alta-decimales" class="form-select"><option value="0">0 · Enteros</option><option value="1">1 decimal</option><option value="2">2 decimales</option><option value="3">3 decimales</option></select></div>
                        </div>
                        <p id="alta-error" class="inv-error" role="alert"></p>
                        <button type="button" id="alta-guardar" class="inv-button inv-primary" onclick="guardarAltaCatalogo()">Crear y seleccionar</button>
                    </div>

                    <div class="inv-description">
                        <label for="descripcion" class="inv-label" >Descripción</label>
                        <textarea class="form-control" name="descripcion" id="descripcion" rows="2" placeholder="Descripción opcional"></textarea>
                    </div>

                            </section>
                            <section class="inv-form-section" aria-label="Información comercial e inventario">
                                <h6 class="inv-section-title">Comercial e inventario</h6>
                    <div class="row g-2">
                        <div class="col-6 col-xl-3">
                            <label for="precio_compra" class="inv-label">Compra (Bs)</label>
                            <input type="number" step="0.01" class="form-control" name="precio_compra" id="precio_compra" min="0" placeholder="Por confirmar">
                        </div>
                        <div class="col-6 col-xl-3">
                            <label for="precio_venta" class="inv-label">Venta (Bs)</label>
                            <input type="number" step="0.01" class="form-control" name="precio_venta" id="precio_venta" min="0" placeholder="Por confirmar">
                        </div>
                        <div class="col-6 col-xl-3" id="inv-stock-legado">
                            <label for="stock_actual" class="inv-label">Stock actual</label>
                            <input type="number" class="form-control" name="stock_actual" id="stock_actual" min="0" placeholder="Por inventariar">
                        </div>
                        <div class="col-6 col-xl-3">
                            <label for="stock_minimo" class="inv-label">Stock mínimo</label>
                            <input type="number" class="form-control" name="stock_minimo" id="stock_minimo" min="0" placeholder="Sin umbral">
                        </div>
                        <div class="col-12" id="inv-estante-legado">
                            <label for="ubicacion_estante" class="inv-label" >Estante o ubicación anterior</label>
                            <input type="text" class="form-control" id="ubicacion_estante" name="ubicacion_estante" placeholder="Ej: Pasillo 2, Estante B">
                        </div>
                    </div>


                                <div class="inv-location-panel" id="inv-location-panel">
                                    <h6 class="inv-section-title">Ubicaciones y existencias</h6>
                                    <div id="inv-location-rows"></div>
                                    <template id="inv-location-template">
                                        <div class="inv-location-row">
                                            <div class="inv-location-depot"><label class="inv-label">Establecimiento
                                                <select class="form-select" data-location-depot aria-label="Establecimiento">
                                                    <option value="">Seleccionar ubicación</option>
                                                    @foreach($depositos as $deposito)
                                                        <option value="{{ $deposito->id }}">{{ $deposito->nombre }}</option>
                                                    @endforeach
                                                </select>
                                            </label></div>
                                            <div><label class="inv-label">Cantidad
                                                <input type="number" min="0" class="form-control" data-location-stock placeholder="Por inventariar" aria-label="Cantidad">
                                            </label></div>
                                            <div><label class="inv-label">Estante / sector
                                                <input class="form-control" maxlength="100" data-location-shelf placeholder="Opcional" aria-label="Estante o sector">
                                            </label></div>
                                            <button type="button" class="inv-icon-button" data-location-remove aria-label="Quitar ubicación"><i class="bi bi-trash" aria-hidden="true"></i></button>
                                        </div>
                                    </template>
                                    <button type="button" class="inv-button" id="inv-location-add" onclick="agregarUbicacionProducto()"><i class="bi bi-plus-lg"></i> Añadir ubicación</button>
                                    <label class="inv-location-confirm" id="inv-location-confirm"><input type="checkbox" id="inv-conteo-completo" disabled aria-describedby="inv-location-note"> Inventario completo</label>
                                    <p class="form-text" id="inv-location-note">Completa las cantidades de las ubicaciones registradas para confirmar el inventario.</p>
                                </div>
                            </section>
                        </div>
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="inv-button" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="inv-button inv-primary">Guardar producto</button>
                </div>
            </form>
        </div>
    </div>
</div>