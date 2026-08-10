<div class="container-fluid px-4 py-3">
    <h1 class="h3 mb-4 text-gray-800">📋 Historial de Cotizaciones</h1>

    <div class="card shadow">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-striped mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>Código</th>
                            <th>Cliente</th>
                            <th>Fecha Emisión</th>
                            <th>Vence el</th>
                            <th class="text-end">Total Neto</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($cotizaciones as $cot)
                        <tr>
                            <td class="text-primary font-weight-bold">{{ $cot->numero_cotizacion }}</td>
                            <td>{{ $cot->nombre_cliente }}</td>
                            <td>{{ date('d/m/Y', strtotime($cot->fecha_emision)) }}</td>
                            <td>{{ date('d/m/Y', strtotime($cot->fecha_vencimiento)) }}</td>
                            <td class="text-end font-weight-bold text-success">Bs. {{ number_format($cot->total_neto, 2) }}</td>
                            <td class="text-center">
                                <button class="btn btn-sm bg-white border shadow-sm text-secondary fw-semibold px-3"
                                    onclick="verCotizacion('{{ $cot->id }}')"
                                    title="Ver Detalle"
                                    onmouseover="this.classList.replace('text-secondary', 'text-dark'); this.classList.replace('border', 'border-secondary');"
                                    onmouseout="this.classList.replace('text-dark', 'text-secondary'); this.classList.replace('border-secondary', 'border');"
                                    style="border-radius: 6px; transition: all 0.2s ease;">
                                    <i class="bi bi-eye me-1"></i> Ver
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">
                                No hay cotizaciones guardadas en la base de datos aún.
                            </td>
                        </tr>
                        @endforelse

                    </tbody>
                </table>
                <!-- Modal de Vista Previa Rápida -->
                <div class="modal fade" id="modalVistaPreviaCotizacion" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-centered">
                        <div class="modal-content border-0 shadow">
                            <div class="modal-header bg-dark text-white">
                                <h5 class="modal-title"><i class="bi bi-file-earmark-text me-2"></i> Vista Previa de Cotización</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body bg-light" id="contenido-vista-previa">
                                <!-- JavaScript inyectará la tablita aquí adentro -->
                            </div>
                            <div class="modal-footer bg-white border-top-0">
                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
                                <button type="button" class="btn btn-primary px-4 shadow-sm" id="btn-abrir-pdf-interactivo">
                                    <i class="bi bi-box-arrow-up-right me-2"></i> Abrir PDF Editable
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>