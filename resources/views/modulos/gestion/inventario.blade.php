<div class="bg-white p-4 rounded-3 shadow-sm border animate__animated animate__fadeIn">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="titulo-playfair fw-bold m-0">📦 Gestión de Inventario</h4>
            <p class="text-muted small m-0">Control total de productos, stock mínimo y ubicaciones.</p>
        </div>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            
            <!-- Botón Exportar (Verde Excel) -->
            <button class="btn btn-outline-success fw-semibold shadow-sm" disabled title="Exportación pendiente">
                <i class="bi bi-file-earmark-excel me-1"></i> Exportar
            </button>

            <!-- Botón Importar -->
            <button class="btn btn-outline-secondary fw-semibold shadow-sm" disabled title="Importación pendiente">
                <i class="bi bi-upload me-1"></i> Importar
            </button>

            <!-- Botón Principal de Añadir (CORREGIDO CON TU FUNCIÓN) -->
            <button class="btn btn-dark fw-bold shadow-sm px-3 rounded-2" onclick="abrirModalProducto()">
                <i class="bi bi-plus-lg me-1"></i> Añadir Nuevo Producto
            </button>
        </div>
    </div>

    <label for="buscar-inventario" class="visually-hidden">Buscar en inventario</label>
    <div class="context-search"><i class="bi bi-search" aria-hidden="true"></i><input type="search" id="buscar-inventario" data-context-search placeholder="Buscar producto, código, marca o categoría..." oninput="filtrarInventarioContexto()"></div>
    <div class="table-responsive" style="max-height: 65vh; overflow-y: auto;">
        <table class="table table-hover align-middle m-0">
            <thead class="table-dark">
                        <tr>
                            <!-- AÑADIMOS LA COLUMNA IMAGEN AQUÍ -->
                            <th scope="col" class="ps-3" style="font-size: 0.8rem; letter-spacing: 1px;">IMAGEN</th>
                            <th scope="col" style="font-size: 0.8rem; letter-spacing: 1px;">CÓDIGO</th>
                            <th scope="col" style="font-size: 0.8rem; letter-spacing: 1px;">PRODUCTO</th>
                            <th scope="col" style="font-size: 0.8rem; letter-spacing: 1px;">UNIDAD</th>
                            <th scope="col" style="font-size: 0.8rem; letter-spacing: 1px;">CATEGORÍA</th>
                            <th scope="col" style="font-size: 0.8rem; letter-spacing: 1px;">MARCA</th>
                            <th scope="col" style="font-size: 0.8rem; letter-spacing: 1px;">ESTANTE</th>
                            <th scope="col" style="font-size: 0.8rem; letter-spacing: 1px;">P. COMPRA</th>
                            <th scope="col" style="font-size: 0.8rem; letter-spacing: 1px;">P. VENTA</th>
                            <th scope="col" style="font-size: 0.8rem; letter-spacing: 1px;">STOCK</th>
                            
                           
                            <th scope="col" class="text-end pe-3" style="font-size: 0.8rem; letter-spacing: 1px;">ACCIONES</th>
                        </tr>
                    </thead>
            <tbody id="tabla-inventario-body">
                <tr>
                    <td colspan="11" class="text-center py-4 text-muted">
                        <div class="spinner-border spinner-border-sm text-secondary me-2" role="status"></div>
                        Cargando inventario...
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>


<!-- ================= MODAL DE PRODUCTOS ================= -->

<div class="modal fade" id="modalProducto" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title titulo-playfair fw-bold" id="modalProductoLabel"><i class="bi bi-box-seam me-2"></i> Añadir Nuevo Producto</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form id="formProducto" class="d-flex flex-column overflow-hidden" onsubmit="guardarProducto(event)">
                <div class="modal-body p-3 p-md-4 bg-light overflow-auto">
                    <!-- ID Oculto para saber si editamos o creamos -->
                    <input type="hidden" id="producto_id" name="producto_id">

                    <div class="row g-3 mb-3">
                        <div class="col-md-8">
                            <label for="nombre" class="form-label fw-bold text-muted small mb-1">NOMBRE DEL PRODUCTO</label>
                            <input type="text" class="form-control border-0 shadow-sm" name="nombre" id="nombre" maxlength="150" required>
                        </div>
                        <div class="col-md-4">
                            <label for="codigo" class="form-label fw-bold text-muted small mb-1">CÓDIGO (SKU)</label>
                            <input type="text" class="form-control" id="codigo" readonly placeholder="Automático">
                        </div>
                        <div class="col-md-6">
                            <label for="familia_producto" class="form-label fw-bold text-muted small mb-1">FAMILIA</label>
                            <select id="familia_producto" class="form-select border-0 shadow-sm" onchange="filtrarCategoriasProducto()">
                                <option value="">Sin familia / categorías legadas</option>
                                @foreach($familias as $familia)
                                    <option value="{{ $familia->id }}">{{ $familia->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="categoria_id" class="form-label fw-bold text-muted small mb-1">CATEGORÍA</label>
                            <select class="form-select border-0 shadow-sm" name="categoria_id" id="categoria_id">
                                <option value="">Seleccione una categoría...</option>
                                @foreach($categorias as $cat)
                                    <option value="{{ $cat->id }}" data-familia="{{ $cat->familia_id ?? '' }}">{{ $cat->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="marca_id" class="form-label fw-bold text-muted small mb-1">MARCA</label>
                            <select class="form-select border-0 shadow-sm" name="marca_id" id="marca_id">
                                <option value="">Sin marca</option>
                                @foreach($marcas as $mar)
                                    <option value="{{ $mar->id }}">{{ $mar->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="unidad_medida" class="form-label fw-bold text-muted small mb-1">UNIDAD DE MEDIDA</label>
                            <select name="unidad_medida" id="unidad_medida" onchange="ajustarPasoStockInventario()" class="form-select border-0 shadow-sm" required>
                                <option value="" disabled selected>Seleccione una unidad...</option>
                                @foreach($unidades as $unidad)
                                    <option value="{{ $unidad->codigo }}" data-decimales="{{ $unidad->decimales }}">{{ $unidad->nombre }} ({{ $unidad->codigo }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="descripcion" class="form-label fw-bold text-muted small mb-1">DESCRIPCIÓN</label>
                        <textarea class="form-control border-0 shadow-sm" name="descripcion" id="descripcion" rows="2" placeholder="Descripción opcional"></textarea>
                    </div>
                    <fieldset class="mb-4">
                        <legend class="form-label fw-bold text-muted small mb-2">CARACTERÍSTICAS DEL PRODUCTO <span class="fw-normal">(opcional)</span></legend>
                        <div id="filas-atributos-producto" class="d-flex flex-column gap-2"></div>
                        <button type="button" class="btn btn-outline-secondary btn-sm mt-2" id="agregar-atributo-producto" onclick="agregarFilaAtributoProducto()">
                            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Añadir atributo
                        </button>
                        <p class="form-text mb-0">Ejemplo: Diámetro = 6 mm. Las medidas se conservan tal como las escribas.</p>
                    </fieldset>

                    <div class="row g-3 mb-4">
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-muted small mb-1">P. COMPRA (Bs)</label>
                            <input type="number" step="0.01" class="form-control border-0 shadow-sm" name="precio_compra" id="precio_compra" min="0" placeholder="Por confirmar">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-muted small mb-1">P. VENTA (Bs)</label>
                            <input type="number" step="0.01" class="form-control border-0 shadow-sm" name="precio_venta" id="precio_venta" min="0" placeholder="Por confirmar">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-muted small mb-1">STOCK ACTUAL</label>
                            <input type="number" class="form-control border-0 shadow-sm" name="stock_actual" id="stock_actual" min="0" placeholder="Por inventariar">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-muted small mb-1">STOCK MÍN.</label>
                            <input type="number" class="form-control border-0 shadow-sm" name="stock_minimo" id="stock_minimo" min="0" placeholder="Sin umbral">
                        </div>
                        <div class="mb-3">
                            <label for="ubicacion_estante" class="form-label fw-bold text-muted small mb-1">UBICACIÓN EN ESTANTE</label>
                            <input type="text" class="form-control border-0 shadow-sm" id="ubicacion_estante" name="ubicacion_estante" placeholder="Ej: Pasillo 2, Estante B">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold"><i class="bi bi-camera me-1"></i> Fotografía del Producto</label>
                        <div class="d-flex align-items-center gap-3">
                            <!-- Cuadro de vista previa -->
                            <img id="vista-previa-img" src="/img/sin-foto.png" class="rounded object-fit-cover border shadow-sm" style="width: 70px; height: 70px;" alt="Vista previa">

                            <!-- Input con formatos permitidos -->
                            <input type="file" class="form-control" id="imagen" name="imagen" accept="image/png, image/jpeg, image/jpg, image/webp" onchange="mostrarVistaPrevia(this)">
                        </div>
                        <div class="form-text small">Formatos aceptados: JPG, PNG, WEBP.</div>
                    </div>
                </div>

                <div class="modal-footer border-0 bg-white">
                    <button type="button" class="btn btn-outline-secondary fw-bold" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-dark fw-bold px-4"><i class="bi bi-floppy me-2"></i> Guardar Producto</button>
                </div>
            </form>
        </div>
    </div>
</div>