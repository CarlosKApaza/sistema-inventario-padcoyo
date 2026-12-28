<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Models\UnidadMedida;
use App\Support\CantidadComercial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // traemos todos los productos de la base de datos
        //$productos = Producto::all();

        $productos = Producto::with(['categoria', 'marca', 'unidadNormalizada'])->get();
        return response()->json($productos);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        if ($error = $this->validarExistencias($request)) {
            return response()->json(['status' => 'error', 'mensaje' => $error], 422);
        }

        try {
            $rutaImagen = null;

            // 1. Verificamos si el usuario subió una imagen
            if ($request->hasFile('imagen')) {
                // Guarda la imagen en la carpeta public/storage/productos
                $rutaImagen = $request->file('imagen')->store('productos', 'public');
            }

            // 2. Creamos el producto en la base de datos
            $producto = \App\Models\Producto::create([
                'codigo' => $request->codigo,
                'nombre' => $request->nombre,
                'unidad_medida' => $request->unidad_medida,
                'precio_compra' => $request->precio_compra,
                'precio_venta' => $request->precio_venta,
                'stock_actual' => $request->stock_actual,
                'stock_minimo' => $request->stock_minimo,
                'ubicacion_estante' => $request->ubicacion_estante, 
                'categoria_id' => $request->categoria_id,
                'marca_id' => $request->marca_id,
                'imagen' => $rutaImagen
            ]);

            return response()->json([
                'status' => 'ok',
                'mensaje' => 'Producto registrado correctamente',
                'producto' => $producto
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'mensaje' => 'Error al guardar: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        // buscamos un prodcuto especifico por su id y devolvemos un json, $producto es objeto que contiene el json
        $producto = Producto::with('unidadNormalizada')->find($id);

        if($producto){
            return response()->json($producto);
        }

        // wsi alguien manda un id que no existe (ej. api/productos/999), mandamos un error 404
        return response()->json(['mensaje' => 'Producto no encontrado'], 404);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Producto $producto)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        if ($error = $this->validarExistencias($request)) {
            return response()->json(['status' => 'error', 'mensaje' => $error], 422);
        }

        try {
            // buscamos el producto manualmente
            $producto = Producto::findOrFail($id);

            // Si subió una nueva foto, la procesamos y reemplazamos
            if ($request->hasFile('imagen')) {
                // borrar imagen vieja en la carpeta public/productos (si existe)
                if ($producto->imagen){
                    Storage::disk('public')->delete($producto->imagen);
                }
                $rutaImagen = $request->file('imagen')->store('productos', 'public');
                $producto->imagen = $rutaImagen;
            }

            // Actualizamos los datos generales
            $producto->update([
                'codigo' => $request->codigo,
                'nombre' => $request->nombre,
                'unidad_medida' => $request->unidad_medida,
                'precio_compra' => $request->precio_compra,
                'precio_venta' => $request->precio_venta,
                'stock_actual' => $request->stock_actual,
                'stock_minimo' => $request->stock_minimo,
                'ubicacion_estante' => $request->ubicacion_estante,
                'categoria_id' => $request->categoria_id,
                'marca_id' => $request->marca_id,
            ]);

            return response()->json([
                'status' => 'ok',
                'mensaje' => 'Producto actualizado correctamente'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'mensaje' => 'Error al actualizar: ' . $e->getMessage()
            ], 500);
        }
    }

    private function validarExistencias(Request $request): ?string
    {
        $texto = $request->input('unidad_medida');
        $codigo = is_string($texto) ? UnidadMedida::codigoDesdeTexto($texto) : null;
        $decimales = (int) (UnidadMedida::where('codigo', $codigo)->value('decimales') ?? 0);
        foreach (['stock_actual', 'stock_minimo'] as $campo) {
            if (CantidadComercial::milesimas($request->input($campo), $decimales) === null) {
                return 'El campo '.$campo.' debe ser no negativo y compatible con la unidad ('.$decimales.' decimales).';
            }
        }
        return null;
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
       try {
            // eliminamos el producto manualmente por la id
            $producto = Producto::findOrFail($id);

            // borrar imagen fisica antes de borrar en la BD
            if($producto->imagen){
                Storage::disk('public')->delete($producto->imagen);
            }
            
            $producto->delete();

            return response()->json([
                'status' => 'ok',
                'mensaje' => 'Producto eliminado correctamente del inventario'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'mensaje' => 'No se pudo eliminar: ' . $e->getMessage()
            ], 500);
        }
    }
}
