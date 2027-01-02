<div class="modal fade inv-product-modal" id="inv-excel-modal" tabindex="-1" aria-labelledby="inv-excel-titulo" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="inv-excel-titulo">Importar Excel</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <form id="inv-excel-form" onsubmit="leerExcelInventario(event)">
                    <label class="inv-label" for="inv-excel-archivo">Archivo de inventario (.xlsx)</label>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <input class="form-control flex-grow-1" style="width:auto;min-width:0" type="file" id="inv-excel-archivo" name="archivo" accept=".xlsx" required onchange="limpiarLecturaExcelInventario()">
                        <button type="submit" class="inv-button inv-primary" id="inv-excel-leer"><i class="bi bi-search" aria-hidden="true"></i> Analizar archivo</button>
                    </div>
                    <p class="form-text">Hasta 5 MB y 5000 filas con datos. Se admite la columna opcional codigo. No se modifica el archivo ni se guardan productos en esta etapa.</p>
                </form>
                <div id="inv-excel-estado" role="status" aria-live="polite" class="inv-excel-estado" hidden></div>
                <div id="inv-excel-resultado" hidden>
                    <div class="inv-excel-resumen" id="inv-excel-resumen"></div>
                    <details class="small mt-2"><summary>Resumen de hojas</summary><div id="inv-excel-hojas"></div></details>
                    <details class="small mt-2" id="inv-excel-catalogos" hidden><summary>Catálogos propuestos</summary><div id="inv-excel-catalogos-lista"></div></details>
                    <div class="d-flex flex-wrap align-items-center gap-2 my-3">
                        <label for="inv-excel-familia" class="inv-label mb-0">Hoja</label>
                        <select id="inv-excel-familia" class="form-select form-select-sm" style="width:auto;max-width:100%" onchange="filtrarLecturaExcelInventario()"></select>
                        <label for="inv-excel-filtro" class="inv-label mb-0">Revisión</label>
                        <select id="inv-excel-filtro" class="form-select form-select-sm" style="width:auto" onchange="filtrarLecturaExcelInventario()">
                            <option value="todas">Todas</option><option value="errores">Con errores</option><option value="pendientes">Con pendientes</option><option value="sin">Sin observaciones</option>
                        </select>
                        <div id="inv-excel-accion-wrap" class="d-flex align-items-center gap-2" hidden>
                            <label for="inv-excel-accion" class="inv-label mb-0">Acción</label>
                            <select id="inv-excel-accion" class="form-select form-select-sm" style="width:auto" onchange="filtrarLecturaExcelInventario()">
                                <option value="">Todas</option><option value="nuevo">Altas propuestas</option><option value="actualizar">Actualizaciones</option><option value="revisar">Por revisar</option><option value="sin_cambios">Sin cambios</option>
                            </select>
                        </div>
                    </div>
                    <div class="table-responsive inv-excel-tabla">
                        <table class="table inv-table align-middle mb-0">
                            <thead><tr><th>Hoja / fila</th><th>Producto / código</th><th>Categoría / marca</th><th>Unidad</th><th>Compra (Bs)</th><th>Venta (Bs)</th><th>Ubicación</th><th>Observaciones</th></tr></thead>
                            <tbody id="inv-excel-filas"></tbody>
                        </table>
                    </div>
                    <div class="d-flex align-items-center justify-content-end gap-2 mt-2">
                        <span id="inv-excel-pagina" class="small text-muted me-auto"></span>
                        <button type="button" class="inv-button" id="inv-excel-anterior" onclick="paginarLecturaExcelInventario(-1)">Anterior</button>
                        <button type="button" class="inv-button" id="inv-excel-siguiente" onclick="paginarLecturaExcelInventario(1)">Siguiente</button>
                    </div>
                </div>
            </div>
            <div class="inv-excel-toast-wrap">
                <div id="inv-excel-toast" class="toast" role="status" aria-live="polite" aria-atomic="true">
                    <div class="toast-header"><i class="bi bi-check2-circle me-2" aria-hidden="true"></i><strong id="inv-excel-toast-titulo" class="me-auto"></strong><button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Cerrar aviso"></button></div>
                    <div id="inv-excel-toast-texto" class="toast-body"></div>
                </div>
            </div>
<div class="inv-excel-confirmacion" id="inv-excel-confirmacion" hidden role="group" aria-labelledby="inv-excel-confirmacion-titulo">
                <strong id="inv-excel-confirmacion-titulo">Confirmar importación</strong>
                <p id="inv-excel-confirmacion-texto" class="small mb-2"></p>
                <div class="d-flex justify-content-end gap-2">
                    <button type="button" class="inv-button" onclick="cancelarConfirmacionExcelInventario()">Cancelar</button>
                    <button type="button" class="inv-button inv-primary" id="inv-excel-confirmar" onclick="confirmarImportacionExcelInventario(true)">Confirmar y guardar</button>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="inv-button" data-bs-dismiss="modal">Cerrar</button><button type="button" id="inv-excel-validar" class="inv-button inv-primary" disabled onclick="leerExcelInventario(event,true)">Validar con inventario</button><button type="button" id="inv-excel-importar" class="inv-button inv-primary" hidden disabled onclick="confirmarImportacionExcelInventario()">Confirmar importación</button></div>
        </div>
    </div>
</div>
