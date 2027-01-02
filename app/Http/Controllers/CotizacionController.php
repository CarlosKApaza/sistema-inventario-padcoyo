<?php

namespace App\Http\Controllers;

use App\Models\Cotizacion;
use App\Models\CotizacionDetalle;
use App\Models\Producto;
use App\Support\CantidadComercial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CotizacionController extends Controller
{
    public function guardar(Request $request)
    {
        try {
            $datos = $request->validate([
                'nombre_cliente' => ['required', 'string', 'max:255'],
                'contacto_cliente' => ['nullable', 'string', 'max:255'],
                'sin_reserva' => ['sometimes','boolean'],
                'vigencia_dias' => ['sometimes','integer','min:1','max:30'],
                'carrito' => ['required', 'array', 'min:1', 'max:1000'],
                'carrito.*.id' => ['required', 'integer', 'min:1', 'distinct'],
                'carrito.*.cantidad' => ['required', 'numeric', 'gt:0'],
                'carrito.*.precio' => ['required', 'numeric', 'gt:0'],
            ]);

            $cotizacion = DB::transaction(function () use ($datos) {
                $detalles = [];
                $total = 0;
                $productos = Producto::with('unidadNormalizada')
                    ->whereIn('id', array_column($datos['carrito'], 'id'))->get()->keyBy('id');

                foreach ($datos['carrito'] as $item) {
                    $producto = $productos->get($item['id']);
                    if (!$producto) {
                        throw ValidationException::withMessages(['carrito' => 'Producto no encontrado.']);
                    }

                    if ($producto->unidad_medida === null) {
                        throw ValidationException::withMessages(['carrito'=>'Unidad pendiente: '.$producto->nombre]);
                    }
                    $decimales = $producto->unidadNormalizada?->decimales ?? 0;
                    $cantidad = CantidadComercial::milesimas($item['cantidad'], $decimales);
                    $stock = CantidadComercial::milesimas($producto->stock_actual, $decimales);
                    $precio = CantidadComercial::centavos($producto->precio_venta);
                    $precioEnviado = CantidadComercial::centavos($item['precio']);

                    if ($cantidad === null || $cantidad === 0 || (!(bool)($datos['sin_reserva']??false) && ($stock === null || $cantidad > $stock))) {
                        throw ValidationException::withMessages(['carrito' => 'Cantidad o stock inválido: '.$producto->nombre]);
                    }
                    if ($precio === null || $precio === 0 || $precio !== $precioEnviado) {
                        throw ValidationException::withMessages(['carrito' => 'Precio por confirmar o actualizado: '.$producto->nombre.'. Recarga el catálogo.']);
                    }
                    $subtotal = CantidadComercial::subtotalCentavos($precio, $cantidad);
                    if ($subtotal === null || $total + $subtotal > CantidadComercial::MAX_CENTAVOS) {
                        throw ValidationException::withMessages(['carrito' => 'La cotización supera el importe máximo permitido.']);
                    }
                    $total += $subtotal;
                    $detalles[] = [
                        'producto_id' => $producto->id,
                        'codigo_producto' => $producto->codigo,
                        'nombre_producto' => $producto->nombre,
                        'cantidad' => $cantidad / 1000,
                        'precio_unitario' => $precio / 100,
                        'subtotal' => $subtotal / 100,
                    ];
                }

                // Fechas comerciales de Bolivia, independientes del reloj UTC del servidor.
                $emision = now('America/La_Paz');
                $cotizacion = new Cotizacion();
                $cotizacion->numero_cotizacion = 'COT-'.$emision->format('Ymd-His').'-'.bin2hex(random_bytes(3));
                $cotizacion->nombre_cliente = $datos['nombre_cliente'];
                $cotizacion->contacto_cliente = $datos['contacto_cliente'] ?? null;
                $cotizacion->total_neto = $total / 100;
                $cotizacion->fecha_emision = $emision->toDateString();
                $cotizacion->fecha_vencimiento = $emision->copy()->addDays((int)($datos['vigencia_dias']??2))->toDateString();
                $cotizacion->save();

                foreach ($detalles as $datosDetalle) {
                    $detalle = new CotizacionDetalle();
                    $detalle->cotizacion_id = $cotizacion->id;
                    $detalle->forceFill($datosDetalle)->save();
                }
                return $cotizacion;
            });

            return response()->json([
                'success' => true,
                'mensaje' => 'Cotizacion guardada exitosamente',
                'numero_cotizacion' => $cotizacion->numero_cotizacion,
                'documento_url' => route('cotizaciones.documento',$cotizacion->id),
                'id' => $cotizacion->id,
            ]);
        } catch (ValidationException $e) {
            return response()->json(['success' => false, 'error' => collect($e->errors())->flatten()->first()], 422);
        } catch (\Exception $e) {
            report($e);
            return response()->json(['success' => false, 'error' => 'No se pudo guardar la cotización.'], 500);
        }
    }

    public function documento(Request $request,int $id)
    {
        abort_unless(app()->environment('local','testing') && in_array($request->ip(),['127.0.0.1','::1'],true),403);
        $cotizacion=Cotizacion::with('detalles')->findOrFail($id);
        return response()->view('modulos.ventas.documento_cotizacion',compact('cotizacion'))->header('Cache-Control','no-store');
    }

    public function obtenerDetalle($id)
    {
        $cotizacion = Cotizacion::with('detalles')->find($id);
        if (!$cotizacion) {
            return response()->json(['success' => false, 'mensaje' => 'Cotización no encontrada'], 404);
        }
        return response()->json(['success' => true, 'cotizacion' => $cotizacion]);
    }
}
