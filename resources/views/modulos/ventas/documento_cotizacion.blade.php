<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Cotización {{ $cotizacion->numero_cotizacion }}</title>
<style>
*{box-sizing:border-box}body{font-family:Arial,sans-serif;background:#e8edf1;color:#111;margin:0;font-size:14px}
.acciones{max-width:210mm;margin:16px auto;display:flex;gap:12px;align-items:center;justify-content:space-between;padding:12px;background:#fff;border:1px solid #cbd3dc}
button{border:0;background:#202630;color:white;padding:10px 16px;border-radius:5px;cursor:pointer}
.hoja{max-width:210mm;min-height:297mm;background:white;margin:0 auto 24px;padding:15mm;box-shadow:0 3px 16px #20263020}
.encabezado{display:grid;grid-template-columns:25% 41% 34%;gap:8px;border-bottom:2px solid #111;padding-bottom:16px;margin-bottom:14px;align-items:start;font-size:12px;line-height:1.5}
.encabezado img{max-width:100%;height:auto}.folio{text-align:right;overflow-wrap:anywhere}.barra{background:#000;color:#fff;font-weight:bold;padding:8px}
.cliente{border:1px solid #111;padding:12px;margin-bottom:18px;line-height:1.6}
table{border-collapse:collapse;width:100%;font-size:12px}th{background:#000;color:white;text-align:left}th,td{padding:9px;border-bottom:1px solid #d0d0d0}tbody tr:nth-child(even){background:#f4f4f4}
.numero{text-align:right;white-space:nowrap}.total{margin:18px 0 28px auto;width:48%;border-top:2px solid #000}.total td{font-weight:bold}.total tr{background:#000;color:white}.terminos{font-size:11px;line-height:1.55;border-top:1px dashed #999;padding-top:10px}
@media(max-width:600px){.hoja{padding:12px;min-height:auto}.encabezado{grid-template-columns:1fr 1fr}.folio{grid-column:1/-1;text-align:left}.total{width:100%}.tabla{overflow:auto}}
@page{size:A4;margin:12mm}@media print{body{background:white}.acciones{display:none}.hoja{padding:0;margin:0;box-shadow:none;min-height:0;max-width:none}*{-webkit-print-color-adjust:exact;print-color-adjust:exact}thead{display:table-header-group}tr{break-inside:avoid}.total,.terminos{break-inside:avoid}}
</style>
</head><body>
<div class="acciones"><span>Documento guardado · Los cambios de precio posteriores no alteran esta cotización.</span><button type="button" onclick="window.print()">Imprimir / Guardar PDF</button></div>
<main class="hoja">
    <header class="encabezado">
        <img src="{{ asset('img/icono padcoyo.jpeg') }}" alt="Epico y Familia">
        <div><strong>Emisor:</strong><br>EPICO &amp; FAMILIA<br>Proveedor de Material de Construcción<br>Avenida Libertadores de America, Padcoyo<br>Propietario: Epifanio Apaza Quispe<br>Cel: +591 71196057</div>
        <div class="folio"><strong>FOLIO COTIZACIÓN:</strong><br>{{ $cotizacion->numero_cotizacion }}<br><br><strong>Fecha Emisión:</strong> {{ date('d/m/Y',strtotime($cotizacion->fecha_emision)) }}<br><strong>Válido Hasta:</strong> {{ date('d/m/Y',strtotime($cotizacion->fecha_vencimiento)) }}</div>
    </header>
    <div class="barra">CLIENTE / RECEPTOR</div>
    <div class="cliente"><strong>NOMBRE:</strong> {{ $cotizacion->nombre_cliente }}<br><strong>CONTACTO:</strong> {{ $cotizacion->contacto_cliente ?? 'No registrado' }}<br><strong>DOMICILIO:</strong> A coordinar entrega</div>
    <div class="tabla"><table>
        <thead><tr><th>CANTIDAD</th><th>CÓDIGO</th><th>CONCEPTO(S) / DESCRIPCIÓN</th><th class="numero">P. UNITARIO</th><th class="numero">IMPORTE</th></tr></thead>
        <tbody>@foreach($cotizacion->detalles as $item)
            <tr><td>{{ rtrim(rtrim(number_format((float)$item->cantidad,3,'.',''),'0'),'.') }}</td><td>{{ $item->codigo_producto }}</td><td><strong>{{ $item->nombre_producto }}</strong></td><td class="numero">Bs. {{ number_format($item->precio_unitario,2) }}</td><td class="numero fw-bold">Bs. {{ number_format($item->subtotal,2) }}</td></tr>
        @endforeach</tbody>
    </table></div>
    <table class="total"><tr><td>TOTAL COTIZADO:</td><td class="numero">Bs. {{ number_format($cotizacion->total_neto,2) }}</td></tr></table>
    <div class="terminos"><strong>TÉRMINOS Y CONDICIONES:</strong><br>1. Precios en bolivianos, válidos hasta la fecha indicada.<br>2. Presupuesto informativo sujeto a confirmación de disponibilidad. No reserva existencias ni registra pagos.<br>3. No representa factura fiscal ni comprobante definitivo de compra.</div>
</main></body></html>
