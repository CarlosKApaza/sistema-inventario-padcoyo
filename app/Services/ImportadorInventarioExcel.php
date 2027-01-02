<?php

namespace App\Services;

use App\Models\Categoria;
use App\Models\Marca;
use App\Models\Producto;
use App\Support\AtributosExcel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Support\CantidadComercial;

final class ImportadorInventarioExcel
{
    public function __construct(
        private LectorInventarioExcel $lector,
        private ValidadorInventarioExcel $validador,
        private RegistroPrecios $precios
    ) {}

    public function destinoPermitido(): bool
    {
        $bd=DB::connection()->getDatabaseName();
        return $bd==='padcoyo_2027' || (app()->environment('testing') && $bd===':memory:'
            && DB::connection()->getDriverName()==='sqlite');
    }

    private function tablas(): array
    {
        return ['familias','categorias','marcas','unidades_medida','depositos','productos','existencias'];
    }

    private function firma(string $ruta,array $plan): string
    {
        // Detecta cambios de datos entre vista previa y confirmación, incluso
        // campos que no se muestran en la tabla. No almacenar el Excel en disco.
        $hash=hash_init('sha256');
        foreach ($this->tablas() as $tabla) {
            hash_update($hash,$tabla);
            foreach (DB::table($tabla)->orderBy('id')->cursor() as $fila) {
                hash_update($hash,json_encode($fila,JSON_THROW_ON_ERROR));
            }
        }
        $contenido=json_encode([
            'archivo'=>hash_file('sha256',$ruta),
            'bd'=>DB::connection()->getDatabaseName(),
            'estado'=>hash_final($hash),
            'plan'=>$plan,
        ],JSON_THROW_ON_ERROR);
        return hash_hmac('sha256',$contenido,(string)config('app.key'));
    }

    public function vistaPrevia(string $ruta): array
    {
        $plan=$this->validador->validar($this->lector->leer($ruta));
        $val=$plan['validacion'];
        $motivo=null;
        if (!$this->destinoPermitido()) $motivo='La importación solo está habilitada en padcoyo_2027.';
        elseif ($plan['resumen']['hojas_con_errores'] || $val['acciones']['revisar']) $motivo='Corrige todos los errores y vuelve a validar.';
        elseif (!$plan['resumen']['filas']) $motivo='No hay productos para importar.';
        elseif (!$val['acciones']['nuevo']&&!$val['acciones']['actualizar']) $motivo='Todos los productos coinciden. No hay cambios para importar.';
        $plan['validacion']['puede_importar']=$motivo===null;
        $plan['validacion']['motivo']=$motivo;
        $plan['validacion']['firma']=$motivo===null?$this->firma($ruta,$plan):null;
        return $plan;
    }

    public function importar(string $ruta,string $firma,?int $usuario): array
    {
        abort_unless($this->destinoPermitido(),409,'La importación solo está habilitada en padcoyo_2027.');
        // Impide confirmaciones de importación simultáneas en esta instalación local.
        $lock=Cache::store('file')->lock('padcoyo-inventario-importar',180);
        if (!$lock->get()) abort(409,'Hay otra importación en curso.');
        try {
            return DB::transaction(function () use ($ruta,$firma,$usuario) {
                foreach ($this->tablas() as $tabla) DB::table($tabla)->orderBy('id')->lockForUpdate()->get(['id']);
                $plan=$this->vistaPrevia($ruta);
                if (!$plan['validacion']['puede_importar']) abort(409,$plan['validacion']['motivo']);
                if (!hash_equals($plan['validacion']['firma'],$firma)) abort(409,'El archivo o inventario cambió. Vuelve a validar antes de confirmar.');
                $categorias=[];$marcas=[];$creados=0;$actualizados=0;$sinCambios=0;$codigos=[];
                $clave=fn($s)=>mb_strtolower(trim(preg_replace('/\s+/u',' ',Str::ascii($s,'es'))));
                foreach ($plan['filas'] as $f) {
                    if ($f['accion']==='sin_cambios') {
                        $sinCambios++;
                        $codigos[]=['hoja'=>$f['hoja'],'fila'=>$f['fila'],'codigo'=>$f['producto_existente']['codigo']];
                        continue;
                    }
                    $d=$f['datos'];$p=$f['catalogos'];
                    $existente=$f['accion']==='actualizar'
                        ? Producto::where('codigo',$f['producto_existente']['codigo'])->firstOrFail() : null;
                    $datos=['nombre'=>$d['nombre']];
                    foreach (['descripcion','precio_compra','precio_venta','stock_minimo'] as $campo) {
                        if (!$existente || $d[$campo]!==null) $datos[$campo]=$d[$campo];
                    }
                    if (!$existente || ($p['unidad'] && $existente->unidad_medida_id!=$p['unidad']['id'])) $datos['unidad_medida']=$p['unidad']['codigo']??null;
                    if ($d['atributos']!==null) {
                        $attrs=AtributosExcel::normalizar($d['atributos']);
                        $datos['atributos']=array_replace($existente?->atributos??[],$attrs??[]);
                    }
                    $cat=$p['categoria'];$marca=$p['marca'];
                    if ($cat) {
                        $k=$p['familia']['id'].'|'.$clave($cat['nombre']);
                        if (!isset($categorias[$k])) $categorias[$k]=$cat['id']??Categoria::create(['nombre'=>$cat['nombre'],'familia_id'=>$p['familia']['id']])->id;
                        $datos['categoria_id']=$categorias[$k];
                        $datos['familia_pendiente_id']=null;
                    } elseif (!$existente || !$existente->categoria_id) {
                        $datos['familia_pendiente_id']=$existente?->familia_pendiente_id??$p['familia']['id'];
                    }
                    if ($marca) {
                        $k=$clave($marca['nombre']);
                        if (!isset($marcas[$k])) $marcas[$k]=$marca['id']??Marca::create(['nombre'=>$marca['nombre']])->id;
                        $datos['marca_id']=$marcas[$k];
                    }
                    if ($existente) {
                        foreach (['precio_compra','precio_venta','stock_minimo'] as $campo) {
                            if (!array_key_exists($campo,$datos)) continue;
                            $normalizar=fn($valor)=>$campo==='stock_minimo'
                                ? CantidadComercial::milesimas($valor,3) : CantidadComercial::centavos($valor);
                            if ($normalizar($datos[$campo])===$normalizar($existente->{$campo})) unset($datos[$campo]);
                        }
                        $existente->fill($datos);
                        if ($existente->isDirty()) {
                            $producto=$this->precios->actualizar($existente->id,$datos,$usuario,'importacion_excel');
                            $actualizados++;
                        } else {
                            $producto=$existente;$sinCambios++;
                        }
                    } else {
                        $datos['stock_actual']=null;
                        $producto=$this->precios->crear($datos,$usuario,'importacion_excel');
                        foreach ($p['ubicaciones'] as $dep) {
                            $producto->existencias()->create(['deposito_id'=>$dep['id'],'cantidad'=>null,'ubicacion_estante'=>null]);
                        }
                        $creados++;
                    }
                    $codigos[]=['hoja'=>$f['hoja'],'fila'=>$f['fila'],'codigo'=>$producto->codigo];
                }
                return ['base_datos'=>DB::connection()->getDatabaseName(),'creados'=>$creados,
                    'actualizados'=>$actualizados,'sin_cambios'=>$sinCambios,'codigos'=>$codigos];
            });
        } finally {
            $lock->release();
        }
    }
}
