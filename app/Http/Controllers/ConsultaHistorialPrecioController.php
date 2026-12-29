<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use Illuminate\Http\Request;

class ConsultaHistorialPrecioController extends Controller
{
    public function index(Request $request, int $id)
    {
        // Precios internos; no añadir exposición LAN hasta autenticación y permisos.
        abort_unless(app()->environment('local','testing') && in_array($request->ip(), ['127.0.0.1','::1'], true),403);
        $datos = $request->validate(['tipo'=>['nullable','in:compra,venta'],'page'=>['sometimes','integer','min:1']]);
        $producto = Producto::findOrFail($id);
        $consulta = $producto->historialPrecios()->with('usuario:id,name');
        if (!empty($datos['tipo'])) $consulta->where('tipo',$datos['tipo']);
        return response()->json($consulta->orderByDesc('fecha')->orderByDesc('id')->paginate(20));
    }
}
