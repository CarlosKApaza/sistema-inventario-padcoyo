<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Models\UnidadMedida;
use App\Support\CantidadComercial;
use App\Support\AtributosProducto;
use InvalidArgumentException;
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
        if ($error = $this->validarDatosComerciales($request)) {
            return response()->json(['status' => 'error', 'mensaje' => $error], 422);
        }

        try {
            $atributos = $this->atributosValidados($request);
        } catch (InvalidArgumentException $e) {
            return response()->json(['status' => 'error', 'mensaje' => $e->getMessage()], 422);
        }

        try {
            $rutaImagen = null;

            // 1. Verificamos si el usuario subió una imagen
            if ($request->hasFile('imagen')) {
                // Guarda la imagen en la carpeta public/storage/productos
                $rutaImagen = $request->file('imagen')->store('productos', 'public');
            }

            // 2. Creamos el producto en la base de datos
            $producto = \App\Models\Producto::create(array_merge([
                'codigo' => $request->codigo,
                'nombre' => $request->nombre,
                'unidad_medida' => $request->unidad_medida,
                'descripcion' => $request->descripcion,
                'precio_compra' => $this->datoComercial($request->input('precio_compra')),
                'precio_venta' => $this->datoComercial($request->input('precio_venta')),
                'stock_actual' => $this->datoComercial($request->input('stock_actual')),
                'stock_minimo' => $this->datoComercial($request->input('stock_minimo')),
                'ubicacion_estante' => $request->ubicacion_estante, 
                'categoria_id' => $request->categoria_id,
                'marca_id' => $request->marca_id,
                'imagen' => $rutaImagen
            ], $atributos));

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
        $producto = Producto::find($id);
        if (!$producto) {
            return response()->json(['status' => 'error', 'mensaje' => 'Producto no encontrado'], 404);
        }

        if ($error = $this->validarDatosComerciales($request, $producto)) {
            return response()->json(['status' => 'error', 'mensaje' => $error], 422);
        }

        try {
            $atributos = $this->atributosValidados($request);
        } catch (InvalidArgumentException $e) {
            return response()->json(['status' => 'error', 'mensaje' => $e->getMessage()], 422);
        }

        try {

            // Si subió una nueva foto, la procesamos y reemplazamos
            if ($request->hasFile('imagen')) {
                // borrar imagen vieja en la carpeta public/productos (si existe)
                if ($producto->imagen){
                    Storage::disk('public')->delete($producto->imagen);
                }
                $rutaImagen = $request->file('imagen')->store('productos', 'public');
                $producto->imagen = $rutaImagen;
            }

            // Omitir un campo conserva el dato anterior; enviarlo vacío
            // explícitamente lo deja pendiente de confirmar.
            $datos = $request->only([
                'codigo', 'nombre', 'unidad_medida', 'descripcion',
                'ubicacion_estante', 'categoria_id', 'marca_id',
            ]);
            foreach (['precio_compra', 'precio_venta', 'stock_actual', 'stock_minimo'] as $campo) {
                if (array_key_exists($campo, $request->all())) {
                    $datos[$campo] = $this->datoComercial($request->input($campo));
                }
            }
            $producto->fill(array_merge($datos, $atributos))->save();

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

    private function atributosValidados(Request $request): array
    {
        // Omisión en una edición conserva atributos. Vacío explícito los limpia.
        if (!array_key_exists('atributos', $request->all())) {
            return [];
        }

        return ['atributos' => AtributosProducto::normalizar($request->input('atributos'))];
    }

    private function datoComercial(mixed $valor): mixed
    {
        return is_string($valor) ? (trim($valor) === '' ? null : trim($valor)) : $valor;
    }

    private function validarDatosComerciales(Request $request, ?Producto $producto = null): ?string
    {
        $datos = $request->all();
        $texto = array_key_exists('unidad_medida', $datos)
            ? $datos['unidad_medida'] : ($producto?->unidad_medida ?? 'Unidad');
        $codigo = is_string($texto) ? UnidadMedida::codigoDesdeTexto($texto) : null;
        $decimales = (int) (UnidadMedida::where('codigo', $codigo)->value('decimales') ?? 0);

        foreach (['stock_actual', 'stock_minimo', 'precio_compra', 'precio_venta'] as $campo) {
            $valor = $this->datoComercial(array_key_exists($campo, $datos)
                ? $datos[$campo] : $producto?->{$campo});
            if ($valor === null) {
                continue;
            }
            if (str_starts_with($campo, 'stock_')) {
                if (CantidadComercial::milesimas($valor, $decimales) === null) {
                    return 'El campo '.$campo.' debe ser no negativo y compatible con la unidad ('.$decimales.' decimales), o quedar vacío.';
                }
            } elseif (CantidadComercial::centavos($valor) === null) {
                return 'El campo '.$campo.' debe ser un importe no negativo de hasta dos decimales, o quedar vacío.';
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

            if ($producto->existencias()->exists()) {
                return response()->json([
                    'status' => 'error',
                    'mensaje' => 'El producto tiene registros de existencias y no puede eliminarse.',
                ], 409);
            }

            // Primero confirmar el borrado en BD. Una FK puede impedirlo.
            $imagen = $producto->imagen;
            $producto->delete();
            if ($imagen) {
                Storage::disk('public')->delete($imagen);
            }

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
