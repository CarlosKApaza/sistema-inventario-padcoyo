<?php

namespace App\Http\Controllers;

use App\Models\{Familia,Categoria,Marca,UnidadMedida,Deposito,Producto};
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdministrarCatalogoController extends Controller
{
    private function autorizar(Request $request): void
    {
        abort_unless(app()->environment('local','testing') && in_array($request->ip(), ['127.0.0.1','::1'], true), 403);
    }

    private function modelo(string $tipo): string
    {
        return match ($tipo) {
            'familia'=>Familia::class, 'categoria'=>Categoria::class, 'marca'=>Marca::class,
            'unidad'=>UnidadMedida::class, 'deposito'=>Deposito::class, default=>abort(404),
        };
    }

    private function referencias(string $tipo, $r): int
    {
        return match ($tipo) {
            'familia' => $r->categorias()->count() + Producto::where('familia_pendiente_id',$r->id)->count(),
            'categoria' => $r->productos()->count(),
            'marca' => Producto::where('marca_id',$r->id)->count(),
            'unidad' => Producto::where(function ($q) use ($r) {
                $q->where('unidad_medida_id',$r->id)->orWhereRaw('UPPER(TRIM(unidad_medida)) = ?',[$r->codigo]);
            })->count(),
            'deposito' => $r->existencias()->count(),
        };
    }

    private function protegida(string $tipo, $r): bool
    {
        return $tipo === 'unidad' && UnidadMedida::codigoDesdeTexto($r->codigo) !== null;
    }

    public function index(Request $request, string $tipo)
    {
        $this->autorizar($request);
        $modelo = $this->modelo($tipo);
        $registros = $modelo::orderBy('nombre')->get()->map(function ($r) use ($tipo) {
            return array_merge($r->toArray(), [
                'referencias'=>$this->referencias($tipo,$r),
                'protegida'=>$this->protegida($tipo,$r),
            ]);
        });
        return response()->json(['registros'=>$registros,'familias'=>Familia::orderBy('nombre')->get(['id','nombre','activo'])]);
    }

    public function update(Request $request, string $tipo, int $id)
    {
        $this->autorizar($request);
        $modelo = $this->modelo($tipo);
        $request->merge(['nombre'=>is_string($request->nombre) ? trim($request->nombre) : $request->nombre]);
        $reglas = ['nombre'=>['required','string','max:'.($tipo === 'unidad' ? 80 : 100)],'activo'=>['required','boolean']];
        if ($tipo === 'categoria') {
            $reglas['familia_id'] = ['nullable','integer','exists:familias,id'];
            $reglas['confirmar_reclasificacion'] = ['sometimes','boolean'];
        }
        if ($tipo === 'deposito') {
            $reglas['tipo'] = ['sometimes','required', Rule::in([Deposito::TIPO_TIENDA, Deposito::TIPO_DEPOSITO])];
        }
        $datos = $request->validate($reglas);
        try {
            return DB::transaction(function () use ($modelo,$tipo,$id,$datos) {
                $r = $modelo::lockForUpdate()->findOrFail($id);
                $activo = (bool) $datos['activo'];
                if ($this->protegida($tipo,$r) && !$activo) abort(409,'La unidad base está protegida por compatibilidad.');
                if ($tipo === 'familia' && !$activo && ($r->categorias()->where('activo',true)->exists() || Producto::where('familia_pendiente_id',$r->id)->exists())) {
                    abort(409,'Revisa primero las categorías activas y los productos pendientes de categoría de esta familia.');
                }
                if ($tipo === 'deposito' && !$activo && $r->existencias()->where(fn ($q)=>$q->whereNull('cantidad')->orWhere('cantidad','!=',0))->exists()) {
                    abort(409,'La ubicación tiene existencias positivas o pendientes.');
                }
                if ($tipo === 'categoria') {
                    $familia = array_key_exists('familia_id',$datos) ? $datos['familia_id'] : $r->familia_id;
                    if ($familia !== null && $activo && Familia::findOrFail($familia)->activo === false) abort(422,'La familia está inactiva.');
                    if ((string) $familia !== (string) $r->familia_id && $this->referencias($tipo,$r)>0 && !($datos['confirmar_reclasificacion']??false)) {
                        abort(409,'Confirma que deseas reclasificar todos los productos asociados.');
                    }
                    if (Categoria::where('nombre',$datos['nombre'])->where('familia_id',$familia)->where('id','!=',$id)->exists()) {
                        abort(409,'Ya existe esa categoría en la familia seleccionada.');
                    }
                    $r->familia_id = $familia;
                } elseif ($tipo !== 'unidad' && $modelo::where('nombre',$datos['nombre'])->where('id','!=',$id)->exists()) {
                    abort(409,'Ya existe un registro con ese nombre.');
                }
                // El tipo se puede corregir solo antes de registrar existencias.
                // Cualquier saldo, incluso cero o pendiente, constituye una referencia.
                if ($tipo === 'deposito' && isset($datos['tipo']) && $datos['tipo'] !== $r->tipo) {
                    abort_if($r->existencias()->exists(),409,'No puedes cambiar el tipo de una ubicación con existencias registradas.');
                    $r->tipo = $datos['tipo'];
                }
                // Códigos y precisión de unidades siguen siendo permanentes.
                $r->nombre = $datos['nombre'];
                $r->activo = $activo;
                $r->save();
                return response()->json(['registro'=>$r]);
            });
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            return response()->json(['message'=>'Ya existe un registro con esa identificación.'],409);
        }
    }

    public function destroy(Request $request, string $tipo, int $id)
    {
        $this->autorizar($request);
        $modelo = $this->modelo($tipo);
        try {
            return DB::transaction(function () use ($modelo,$tipo,$id) {
                $r = $modelo::lockForUpdate()->findOrFail($id);
                abort_if($this->protegida($tipo,$r),409,'La unidad base está protegida por compatibilidad.');
                abort_if($this->referencias($tipo,$r)>0,409,'El registro tiene referencias. No se puede eliminar.');
                $r->delete();
                return response()->json(['eliminado'=>true]);
            });
        } catch (QueryException $e) {
            report($e);
            return response()->json(['message'=>'No se pudo eliminar el registro. Comprueba sus referencias.'],409);
        }
    }
}
