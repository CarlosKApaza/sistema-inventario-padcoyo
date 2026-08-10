<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Cotizacion;          // Modelo de la tabla principal
use App\Models\CotizacionDetalle;   // Modelo de la tabla de productos
use Illuminate\Support\Facades\DB;  // El truco Senior para transacciones seguras

class CotizacionController extends Controller
{
    public function guardar(Request $request)
    {
        try {
            // transaccion
            DB::beginTransaction();

            // 1 Guardar los datos del cliente (tabla cotizaciones)
            $cotizacion = new Cotizacion();
            $cotizacion->numero_cotizacion = 'COT-' . date('Ymd-His'); // Ej: COT-20260710-181500
            $cotizacion->nombre_cliente = $request->nombre_cliente;
            $cotizacion->contacto_cliente = $request->contacto_cliente;
            $cotizacion->total_neto = $request->total_neto;
            
            $cotizacion->fecha_emision = now();
            $cotizacion->fecha_vencimiento = now()->addDays(15);
            $cotizacion->save();

            // 2. Guardar los productos del carrito (tabla cotizacion_detalles)
            foreach ($request->carrito as $item) {
                $detalle = new CotizacionDetalle();
                $detalle->cotizacion_id = $cotizacion->id; // el puente que los une
                $detalle->producto_id = $item['id'];
                $detalle->codigo_producto = $item['codigo'];
                $detalle->nombre_producto = $item['nombre'];
                $detalle->cantidad = $item['cantidad'];
                $detalle->precio_unitario = $item['precio'];
                $detalle->subtotal = $item['cantidad'] * $item['precio'];
                $detalle->save();
            }

            // si llegamos aqui sin errores. guardamos todo en mysql
            DB::commit();

            return response()->json([
                'success' => true,
                'mensaje' => 'Cotizacion guardada exitosamente',
                'numero_cotizacion' => $cotizacion->numero_cotizacion
            ]);
        } catch (\Exception $e) {
            // Si algo falla a la mitad, cancelamos todo para no ensuciar la base de datos
            DB::rollBack();
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function obtenerDetalle($id)
    {
        // El 'with' hace la magia: trae la cabecera Y todos sus productos (detalles)
        $cotizacion = \App\Models\Cotizacion::with('detalles')->find($id);

        if (!$cotizacion) {
            return response()->json(['success' => false, 'mensaje' => 'Cotización no encontrada'], 404);
        }

        return response()->json(['success' => true, 'cotizacion' => $cotizacion]);
    }
}
