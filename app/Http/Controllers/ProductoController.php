<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Models\Categoria;
use App\Models\Marca;
use App\Models\Familia;
use App\Models\UnidadMedida;
use App\Support\CantidadComercial;
use App\Support\AtributosProducto;
use App\Services\RegistroPrecios;
use App\Services\ExistenciasIniciales;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ProductoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // traemos todos los productos de la base de datos
        //$productos = Producto::all();

        $productos = Producto::with(['categoria.familia', 'familiaPendiente', 'marca', 'unidadNormalizada', 'existencias.deposito'])->get();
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
        if ($error = $this->validarIdentidad($request)) {
            return response()->json(['status' => 'error', 'mensaje' => $error], 422);
        }
        if ($error = $this->validarDatosComerciales($request)) {
            return response()->json(['status' => 'error', 'mensaje' => $error], 422);
        }

        try {
            $atributos = $this->atributosValidados($request);
        } catch (InvalidArgumentException $e) {
            return response()->json(['status' => 'error', 'mensaje' => $e->getMessage()], 422);
        }

        $conUbicaciones = array_key_exists('existencias', $request->all());
        if ($conUbicaciones && !(app()->environment('local', 'testing')
            && in_array($request->ip(), ['127.0.0.1', '::1'], true))) {
            return response()->json(['status'=>'error', 'mensaje'=>'Registro inicial de existencias disponible solo en entorno local hasta implementar permisos.'], 403);
        }
        if (($conUbicaciones && ($request->filled('stock_actual') || $request->filled('ubicacion_estante')))
            || (!$conUbicaciones && $request->boolean('conteo_completo'))) {
            return response()->json(['status'=>'error', 'mensaje'=>'No mezcles el stock anterior con existencias por ubicación.'], 422);
        }

        $rutaImagen = null;
        try {
            // 1. Verificamos si el usuario subió una imagen
            if ($request->hasFile('imagen')) {
                // Guarda la imagen en la carpeta public/storage/productos
                $rutaImagen = $request->file('imagen')->store('productos', 'public');
                if (!$rutaImagen) throw new \RuntimeException('No se pudo guardar la imagen.');
            }

            // 2. Creamos el producto en la base de datos
            $datos = array_merge([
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
            ], $atributos);
            $producto = DB::transaction(function () use ($request, $datos, $conUbicaciones) {
                $iniciales = $conUbicaciones
                    ? app(ExistenciasIniciales::class)->preparar($request->input('existencias'), $request->input('conteo_completo', false), $datos['unidad_medida'])
                    : null;
                if ($iniciales !== null) {
                    $datos['stock_actual'] = $iniciales['stock'];
                    $datos['ubicacion_estante'] = null;
                }
                $producto = app(RegistroPrecios::class)->crear($datos, $request->user()?->id);
                if ($iniciales !== null) {
                    $producto->existencias()->createMany($iniciales['filas']);
                }
                return $producto->load('existencias.deposito');
            });

            return response()->json([
                'status' => 'ok',
                'mensaje' => 'Producto registrado correctamente',
                'producto' => $producto
            ]);

        } catch (ValidationException $e) {
            if ($rutaImagen) Storage::disk('public')->delete($rutaImagen);
            return response()->json(['status'=>'error', 'mensaje'=>collect($e->errors())->flatten()->first()], 422);
        } catch (\Exception $e) {
            if ($rutaImagen) Storage::disk('public')->delete($rutaImagen);
            report($e);
            return response()->json([
                'status' => 'error',
                'mensaje' => 'No se pudo guardar el producto.'
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        // buscamos un prodcuto especifico por su id y devolvemos un json, $producto es objeto que contiene el json
        $producto = Producto::with(['unidadNormalizada', 'existencias.deposito', 'categoria.familia', 'familiaPendiente', 'marca'])->find($id);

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

        if (array_key_exists('existencias', $request->all()) || array_key_exists('conteo_completo', $request->all())) {
            return response()->json(['status'=>'error', 'mensaje'=>'La edición de saldos requiere conciliación o movimientos de inventario.'], 422);
        }
        if ($error = $this->validarIdentidad($request, $producto)) {
            return response()->json(['status' => 'error', 'mensaje' => $error], 422);
        }
        if ($error = $this->validarDatosComerciales($request, $producto)) {
            return response()->json(['status' => 'error', 'mensaje' => $error], 422);
        }

        try {
            $atributos = $this->atributosValidados($request);
        } catch (InvalidArgumentException $e) {
            return response()->json(['status' => 'error', 'mensaje' => $e->getMessage()], 422);
        }

        $rutaNueva = null;
        $imagenAnterior = null;
        try {
            $datos = $request->only([
                'codigo', 'nombre', 'unidad_medida', 'descripcion',
                'ubicacion_estante', 'categoria_id', 'marca_id', 'familia_pendiente_id',
            ]);
            foreach (['precio_compra', 'precio_venta', 'stock_actual', 'stock_minimo'] as $campo) {
                if (array_key_exists($campo, $request->all())) {
                    $datos[$campo] = $this->datoComercial($request->input($campo));
                }
            }

            if ($request->hasFile('imagen')) {
                $rutaNueva = $request->file('imagen')->store('productos', 'public');
                if (!$rutaNueva) throw new \RuntimeException('No se pudo guardar la imagen.');
                $datos['imagen'] = $rutaNueva;
            }

            app(RegistroPrecios::class)->actualizar(
                $id, array_merge($datos, $atributos), $request->user()?->id, 'edicion_producto',
                function (Producto $vigente) use ($request, &$imagenAnterior) {
                    if ($error = $this->validarIdentidad($request, $vigente)) {
                        throw ValidationException::withMessages(['producto' => $error]);
                    }
                    if ($error = $this->validarDatosComerciales($request, $vigente)) {
                        throw ValidationException::withMessages(['producto' => $error]);
                    }
                    $imagenAnterior = $vigente->imagen;
                }
            );
        } catch (ValidationException $e) {
            if ($rutaNueva) Storage::disk('public')->delete($rutaNueva);
            return response()->json([
                'status' => 'error', 'mensaje' => collect($e->errors())->flatten()->first(),
            ], 422);
        } catch (\Exception $e) {
            if ($rutaNueva) Storage::disk('public')->delete($rutaNueva);
            report($e);
            return response()->json([
                'status' => 'error', 'mensaje' => 'No se pudo actualizar el producto.',
            ], 500);
        }

        // El archivo anterior solo se elimina después del commit.
        if ($rutaNueva && $imagenAnterior && $rutaNueva !== $imagenAnterior) {
            try {
                Storage::disk('public')->delete($imagenAnterior);
            } catch (\Exception $e) {
                report($e);
            }
        }

        return response()->json([
            'status' => 'ok', 'mensaje' => 'Producto actualizado correctamente',
        ]);
    }

    private function validarIdentidad(Request $request, ?Producto $producto = null): ?string
    {
        $reglas = [
            'nombre' => [$producto ? 'sometimes' : 'required', 'required', 'string', 'max:150'],
            'unidad_medida' => $producto && $producto->unidad_medida === null
                ? ['sometimes','nullable','string','max:255']
                : [$producto ? 'sometimes' : 'required', 'required', 'string', 'max:255'],
            'familia_pendiente_id' => ['nullable','integer','exists:familias,id'],
            'codigo' => ['nullable', 'string', 'max:50', Rule::unique('productos', 'codigo')->ignore($producto?->id)],
            'categoria_id' => ['nullable', 'integer', 'exists:categorias,id'],
            'marca_id' => ['nullable', 'integer', 'exists:marcas,id'],
            'descripcion' => ['nullable', 'string', 'max:10000'],
            'ubicacion_estante' => ['nullable', 'string', 'max:100'],
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
        $validacion = Validator::make($request->all(), $reglas);
        if ($validacion->fails()) {
            return $validacion->errors()->first();
        }
        $datos = $request->all();
        if (!empty($datos['familia_pendiente_id']) && (string)$datos['familia_pendiente_id'] !== (string)$producto?->familia_pendiente_id
            && Familia::find($datos['familia_pendiente_id'])?->activo === false) return 'Selecciona una familia activa.';
        if (!empty($datos['categoria_id']) && (string) $datos['categoria_id'] !== (string) $producto?->categoria_id) {
            $cat = Categoria::find($datos['categoria_id']);
            if ($cat?->activo === false || $cat?->familia?->activo === false) return 'Selecciona una categoría y familia activas.';
        }
        if (!empty($datos['marca_id']) && (string) $datos['marca_id'] !== (string) $producto?->marca_id
            && Marca::find($datos['marca_id'])?->activo === false) return 'Selecciona una marca activa.';
        if ($producto && (array_key_exists('stock_actual', $datos) || array_key_exists('ubicacion_estante', $datos))
            && $producto->existencias()->exists()) {
            return 'Las existencias por depósito solo podrán cambiarse mediante movimientos o conciliación.';
        }
        if ($producto && array_key_exists('codigo', $datos) && $datos['codigo'] !== $producto->codigo) {
            return 'El código del producto es permanente.';
        }
        if (array_key_exists('unidad_medida', $datos)) {
            $texto = $datos['unidad_medida'];
            // Permitir conservar el texto legado, pero no introducir unidades desconocidas.
            if (!$producto || $texto !== $producto->unidad_medida) {
                $unidad = UnidadMedida::resolver($texto);
                if (!$unidad || $unidad->activo === false) {
                    return 'Selecciona una unidad de medida registrada.';
                }
                if ($producto && $producto->existencias()->exists()
                    && (int) $producto->unidad_medida_id !== (int) $unidad->id
                    && !($producto->unidad_medida_id === null && $producto->stock_actual === null
                        && $producto->stock_minimo === null && !$producto->existencias()->whereNotNull('cantidad')->exists())) {
                    return 'No se puede cambiar la unidad de un producto con existencias registradas.';
                }
            }
        }
        return null;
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
        $decimales = is_string($texto) ? (UnidadMedida::resolver($texto)?->decimales ?? 0) : 0;

        foreach (['stock_actual', 'stock_minimo', 'precio_compra', 'precio_venta'] as $campo) {
            $valor = $this->datoComercial(array_key_exists($campo, $datos)
                ? $datos[$campo] : $producto?->{$campo});
            if ($valor === null) {
                continue;
            }
            if (str_starts_with($campo, 'stock_')) {
                if ($texto === null) return 'Define la unidad antes de registrar cantidades.';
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

            if ($producto->historialPrecios()->exists()) {
                return response()->json([
                    'status' => 'error',
                    'mensaje' => 'El producto tiene historial de precios y no puede eliminarse.',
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
