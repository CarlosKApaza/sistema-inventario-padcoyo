@php
    $hoy=now('America/La_Paz')->toDateString();
    $vigentes=$cotizaciones->filter(fn($c)=>(string)$c->fecha_vencimiento >= $hoy)->count();
@endphp
<section class="inv-panel cot-panel">
    <div class="d-flex align-items-center justify-content-between flex-wrap mb-3">
        <div><h1 class="h5 mb-1">Cotizaciones</h1><p class="small text-muted mb-0">Presupuestos guardados · sin reserva de inventario</p></div>
        <a href="/?modulo=pos&amp;modo=cotizacion" onclick="abrirNuevaCotizacionPOS(event)" class="inv-button inv-primary cot-nueva"><i class="bi bi-plus-lg"></i> Nueva cotización</a>
    </div>
    <div class="cot-resumen mb-3">
        <div class="cot-metrica cot-total"><i class="bi bi-files" aria-hidden="true"></i><div><span>Total de cotizaciones</span><strong>{{ $cotizaciones->count() }}</strong></div></div>
        <div class="cot-metrica cot-vigentes"><i class="bi bi-calendar-check" aria-hidden="true"></i><div><span>Vigentes</span><strong>{{ $vigentes }}</strong></div></div>
        <div class="cot-metrica cot-vencidas"><i class="bi bi-calendar-x" aria-hidden="true"></i><div><span>Vencidas</span><strong>{{ $cotizaciones->count()-$vigentes }}</strong></div></div>
    </div>
    <div class="cot-filtros d-flex flex-wrap align-items-end gap-2 mb-3">
        <div class="context-search flex-grow-1"><i class="bi bi-search" aria-hidden="true"></i><input type="search" id="buscar-cotizaciones" data-context-search aria-label="Buscar cotizaciones" placeholder="Folio, cliente o contacto..." oninput="filtrarCotizacionesContexto()"></div>
        <div><label class="small" for="cot-filtro-estado">Vigencia</label><select class="form-select form-select-sm" id="cot-filtro-estado" onchange="filtrarCotizacionesContexto()"><option value="">Todas</option><option value="vigente">Vigentes</option><option value="vencida">Vencidas</option></select></div>
        <div><label class="small" for="cot-filtro-desde">Emisión desde</label><input class="form-control form-control-sm" type="date" id="cot-filtro-desde" onchange="filtrarCotizacionesContexto()"></div>
        <div><label class="small" for="cot-filtro-hasta">Emisión hasta</label><input class="form-control form-control-sm" type="date" id="cot-filtro-hasta" onchange="filtrarCotizacionesContexto()"></div>
        <button type="button" class="inv-button" onclick="limpiarFiltrosCotizaciones()">Limpiar</button>
    </div>
    <p id="cotizaciones-sin-resultados" role="status" class="small text-muted" hidden>No encontramos cotizaciones con estos filtros.</p>
    <div class="inv-table-wrap inv-excel-tabla" style="max-height:65dvh">
        <table class="table inv-table align-middle mb-0">
            <thead><tr><th>Folio</th><th>Cliente / contacto</th><th>Emisión</th><th>Vencimiento</th><th>Estado</th><th class="text-end">Total (Bs)</th><th>Acciones</th></tr></thead>
            <tbody id="filas-cotizaciones">
                @forelse($cotizaciones as $cot)
                    @php($vigente=(string)$cot->fecha_vencimiento >= $hoy)
                    <tr data-cotizacion data-emision="{{ substr((string)$cot->fecha_emision,0,10) }}" data-estado="{{ $vigente?'vigente':'vencida' }}">
                        <td class="fw-semibold">{{ $cot->numero_cotizacion }}</td>
                        <td>{{ $cot->nombre_cliente }}<small class="d-block text-muted">{{ $cot->contacto_cliente ?? 'Sin contacto' }}</small></td>
                        <td>{{ date('d/m/Y',strtotime($cot->fecha_emision)) }}</td>
                        <td>{{ date('d/m/Y',strtotime($cot->fecha_vencimiento)) }}</td>
                        <td><span class="inv-excel-chip {{ $vigente?'inv-excel-chip-ok':'inv-excel-chip-warn' }}">{{ $vigente?'Vigente':'Vencida' }}</span></td>
                        <td class="text-end fw-semibold">{{ number_format($cot->total_neto,2) }}</td>
                        <td><a class="inv-button" href="{{ route('cotizaciones.documento',$cot->id) }}" target="_blank" rel="noopener" title="Ver cotización"><i class="bi bi-eye"></i> Ver</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4"><i class="bi bi-file-earmark-text d-block fs-3 mb-2" aria-hidden="true"></i>Aún no hay cotizaciones guardadas.<small class="d-block mt-1">Selecciona Nueva cotización para preparar tu primer presupuesto.</small></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p id="cotizaciones-conteo" class="small text-muted mt-2"></p>
</section>
