<section class="inv-panel">
    <div class="inv-toolbar">
        <label for="buscar-inventario" class="visually-hidden">Buscar en inventario</label>
        <div class="context-search inv-search"><i class="bi bi-search" aria-hidden="true"></i><input type="search" id="buscar-inventario" data-context-search placeholder="Buscar producto, código, marca..." oninput="filtrarInventarioContexto()"></div>
        <div class="inv-toolbar-actions">
            <button class="inv-button" disabled title="Importación pendiente"><i class="bi bi-upload"></i> Importar</button>
            <button class="inv-button" disabled title="Exportación pendiente"><i class="bi bi-download"></i> Exportar</button>
            <button class="inv-button inv-primary" onclick="abrirModalProducto()"><i class="bi bi-plus-lg"></i> Nuevo producto</button>
        </div>
    </div>
    <div class="inv-table-wrap table-responsive">
        <table class="table inv-table align-middle m-0">
            <thead><tr>
                <th scope="col">Producto</th><th scope="col">Unidad</th><th scope="col">Categoría</th><th scope="col">Marca</th><th scope="col">Estante</th><th scope="col">Compra (Bs)</th><th scope="col">Venta (Bs)</th><th scope="col">Stock</th><th scope="col">Acciones</th>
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
</section>


<!-- ================= MODAL DE PRODUCTOS ================= -->

<div class="modal fade inv-product-modal" id="modalProducto" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalProductoLabel">Nuevo producto</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form id="formProducto" class="d-flex flex-column overflow-hidden" onsubmit="guardarProducto(event)">
                <div class="modal-body overflow-auto">
                    <!-- ID Oculto para saber si editamos o creamos -->
                    <input type="hidden" id="producto_id" name="producto_id">

                    <div class="row g-3 mb-3">
                        <div class="col-md-8">
                            <label for="nombre" class="inv-label" >Nombre del producto</label>
                            <input type="text" class="form-control" name="nombre" id="nombre" maxlength="150" required>
                        </div>
                        <div class="col-md-4">
                            <label for="codigo" class="inv-label" >Código (SKU)</label>
                            <input type="text" class="form-control" id="codigo" readonly placeholder="Automático">
                        </div>
                        <div class="col-md-6">
                            <label for="familia_producto" class="inv-label" >Familia</label>
                            <div class="inv-select-add"><select id="familia_producto" class="form-select" onchange="filtrarCategoriasProducto()">
                                <option value="">Sin familia / categorías legadas</option>
                                @foreach($familias as $familia)
                                    <option value="{{ $familia->id }}">{{ $familia->nombre }}</option>
                                @endforeach
                            </select><button type="button" class="inv-button inv-add" onclick="abrirAltaCatalogo('familia')" aria-label="Añadir familia"><i class="bi bi-plus-lg"></i></button></div>
                        </div>
                        <div class="col-md-6">
                            <label for="categoria_id" class="inv-label" >Categoría</label>
                            <div class="inv-select-add"><select class="form-select" name="categoria_id" id="categoria_id">
                                <option value="">Seleccione una categoría...</option>
                                @foreach($categorias as $cat)
                                    <option value="{{ $cat->id }}" data-familia="{{ $cat->familia_id ?? '' }}">{{ $cat->nombre }}</option>
                                @endforeach
                            </select><button type="button" class="inv-button inv-add" onclick="abrirAltaCatalogo('categoria')" aria-label="Añadir categoria"><i class="bi bi-plus-lg"></i></button></div>
                        </div>
                        <div class="col-md-6">
                            <label for="marca_id" class="inv-label" >Marca</label>
                            <div class="inv-select-add"><select class="form-select" name="marca_id" id="marca_id">
                                <option value="">Sin marca</option>
                                @foreach($marcas as $mar)
                                    <option value="{{ $mar->id }}">{{ $mar->nombre }}</option>
                                @endforeach
                            </select><button type="button" class="inv-button inv-add" onclick="abrirAltaCatalogo('marca')" aria-label="Añadir marca"><i class="bi bi-plus-lg"></i></button></div>
                        </div>
                        <div class="col-md-6">
                            <label for="unidad_medida" class="inv-label" >Unidad de medida</label>
                            <div class="inv-select-add"><select name="unidad_medida" id="unidad_medida" onchange="ajustarPasoStockInventario()" class="form-select" required>
                                <option value="" disabled selected>Seleccione una unidad...</option>
                                @foreach($unidades as $unidad)
                                    <option value="{{ $unidad->codigo }}" data-decimales="{{ $unidad->decimales }}">{{ $unidad->nombre }} ({{ $unidad->codigo }})</option>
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
                    <div class="mb-3">
                        <label for="descripcion" class="inv-label" >Descripción</label>
                        <textarea class="form-control" name="descripcion" id="descripcion" rows="2" placeholder="Descripción opcional"></textarea>
                    </div>
                    <fieldset class="mb-4">
                        <legend class="inv-label" >Características <span class="fw-normal">(opcional)</span></legend>
                        <div id="filas-atributos-producto" class="d-flex flex-column gap-2"></div>
                        <button type="button" class="btn btn-outline-secondary btn-sm mt-2" id="agregar-atributo-producto" onclick="agregarFilaAtributoProducto()">
                            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Añadir atributo
                        </button>
                        <p class="form-text mb-0">Ejemplo: Diámetro = 6 mm. Las medidas se conservan tal como las escribas.</p>
                    </fieldset>

                    <div class="row g-3 mb-4">
                        <div class="col-md-3">
                            <label class="inv-label" >Compra (Bs)</label>
                            <input type="number" step="0.01" class="form-control" name="precio_compra" id="precio_compra" min="0" placeholder="Por confirmar">
                        </div>
                        <div class="col-md-3">
                            <label class="inv-label" >Venta (Bs)</label>
                            <input type="number" step="0.01" class="form-control" name="precio_venta" id="precio_venta" min="0" placeholder="Por confirmar">
                        </div>
                        <div class="col-md-3">
                            <label class="inv-label" >Stock actual</label>
                            <input type="number" class="form-control" name="stock_actual" id="stock_actual" min="0" placeholder="Por inventariar">
                        </div>
                        <div class="col-md-3">
                            <label class="inv-label" >Stock mínimo</label>
                            <input type="number" class="form-control" name="stock_minimo" id="stock_minimo" min="0" placeholder="Sin umbral">
                        </div>
                        <div class="mb-3">
                            <label for="ubicacion_estante" class="inv-label" >Estante registrado (anterior)</label>
                            <input type="text" class="form-control" id="ubicacion_estante" name="ubicacion_estante" placeholder="Ej: Pasillo 2, Estante B">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold"><i class="bi bi-camera me-1"></i> Fotografía del Producto</label>
                        <div class="d-flex align-items-center gap-3">
                            <!-- Cuadro de vista previa -->
                            <img id="vista-previa-img" class="inv-preview" alt="Vista previa">

                            <!-- Input con formatos permitidos -->
                            <input type="file" class="form-control" id="imagen" name="imagen" accept="image/png, image/jpeg, image/jpg, image/webp" onchange="mostrarVistaPrevia(this)">
                        </div>
                        <div class="form-text small">Formatos aceptados: JPG, PNG, WEBP.</div>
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