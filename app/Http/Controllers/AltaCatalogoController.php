<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Deposito;
use App\Models\Familia;
use App\Models\Marca;
use App\Models\UnidadMedida;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\Rule;

class AltaCatalogoController extends Controller
{
    public function store(Request $request, string $tipo)
    {
        // Temporal: no abrir nuevas escrituras en LAN ni producción sin roles.
        abort_unless(app()->environment('local', 'testing')
            && in_array($request->ip(), ['127.0.0.1', '::1'], true), 403);

        $request->merge(['nombre' => is_string($request->nombre) ? trim($request->nombre) : $request->nombre]);
        $reglas = ['nombre' => ['required', 'string', 'max:100']];
        if ($tipo === 'categoria') {
            $reglas['familia_id'] = ['required', 'integer', 'exists:familias,id'];
            $reglas['vincular_legada'] = ['sometimes', 'boolean'];
        }
        if ($tipo === 'unidad') {
            $request->merge(['codigo' => is_string($request->codigo) ? strtoupper(trim($request->codigo)) : $request->codigo]);
            $reglas['nombre'] = ['required', 'string', 'max:80'];
            $reglas['codigo'] = ['required', 'string', 'regex:/^[A-Z][A-Z0-9]{0,11}$/D', Rule::notIn(['UNIDAD', 'ML', 'ROLLO'])];
            $reglas['decimales'] = ['required', 'integer', 'min:0', 'max:3'];
        }
        if ($tipo === 'deposito') {
            $request->merge(['codigo' => is_string($request->codigo) ? strtoupper(trim($request->codigo)) : $request->codigo]);
            $reglas['codigo'] = ['required','string','max:30','regex:/^[A-Z0-9][A-Z0-9-]*$/D'];
            $reglas['tipo'] = ['required', Rule::in(['tienda','deposito'])];
        }
        $datos = $request->validate($reglas);

        try {
            return DB::transaction(function () use ($tipo, $datos) {
                if ($tipo === 'categoria') {
                    abort_unless(Familia::whereKey($datos['familia_id'])->lockForUpdate()->firstOrFail()->activo !== false, 422, 'La familia está inactiva.');
                    $registro = Categoria::where('nombre', $datos['nombre'])
                        ->where('familia_id', $datos['familia_id'])->lockForUpdate()->first();
                    $legada = $registro ? null : Categoria::where('nombre', $datos['nombre'])
                        ->whereNull('familia_id')->lockForUpdate()->first();
                    if ($legada) {
                        $registro = $legada;
                        abort_if($registro->activo === false, 409, 'Reactiva la categoría desde Configuración.');
                        if (!($datos['vincular_legada'] ?? false)) {
                            return response()->json([
                                'message' => 'Esta categoría ya existe sin familia. Vincularla afectará a todos sus productos.',
                                'categoria_legada' => true,
                                'productos' => $registro->productos()->count(),
                            ], 409);
                        }
                        $registro->update(['familia_id' => $datos['familia_id']]);
                    } elseif (!$registro) {
                        $registro = Categoria::create(['nombre' => $datos['nombre'], 'familia_id' => $datos['familia_id']]);
                    }
                } elseif ($tipo === 'unidad') {
                    $registro = UnidadMedida::where('codigo', $datos['codigo'])->first();
                    if ($registro && ($registro->nombre !== $datos['nombre'] || $registro->decimales !== (int) $datos['decimales'])) {
                        return response()->json(['message' => 'El código de unidad ya existe con otra configuración.'], 409);
                    }
                    $registro ??= UnidadMedida::create($datos);
                } elseif ($tipo === 'deposito') {
                    $registro = Deposito::where('codigo', $datos['codigo'])->first();
                    if ($registro && ($registro->nombre !== $datos['nombre'] || $registro->tipo !== $datos['tipo'])) {
                        return response()->json(['message'=>'El código ya pertenece a otra ubicación.'], 409);
                    }
                    $registro ??= Deposito::create($datos);
                } else {
                    $modelo = match ($tipo) {
                        'familia' => Familia::class,
                        'marca' => Marca::class,
                        default => abort(404),
                    };
                    $registro = $modelo::firstOrCreate(['nombre' => $datos['nombre']]);
                }
                abort_if($registro->activo === false, 409, 'El registro está inactivo. Reactívalo desde Configuración.');
                return response()->json(['registro' => $registro]);
            });
        } catch (UniqueConstraintViolationException $e) {
            return response()->json(['message' => 'El registro ya existe. Vuelve a intentarlo o recarga el catálogo.'], 409);
        }
    }
}
