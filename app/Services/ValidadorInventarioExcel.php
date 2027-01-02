<?php

namespace App\Services;

use App\Models\Categoria;
use App\Models\Deposito;
use App\Models\Familia;
use App\Models\Marca;
use App\Models\Producto;
use App\Models\UnidadMedida;
use App\Support\CantidadComercial;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ValidadorInventarioExcel
{
    private function clave(?string $valor): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u',' ',Str::ascii($valor ?? '', 'es'))));
    }

    // Sin código solo se permite omitir una coincidencia íntegra y única.
    // Nunca se modifica un producto identificado únicamente por nombre.
    private function identico(Producto $p,array $fila,array $plan): bool
    {
        $d=$fila['datos'];
        $familia=$p->categoria?->familia_id??$p->familia_pendiente_id;
        if ((string)$familia!==(string)($plan['familia']['id']??null)) return false;
        if ($plan['categoria']['crear']??false) return false;
        if ($plan['marca']['crear']??false) return false;
        foreach (['categoria_id'=>'categoria','marca_id'=>'marca','unidad_medida_id'=>'unidad'] as $campo=>$grupo) {
            if ((string)$p->{$campo}!==(string)($plan[$grupo]['id']??null)) return false;
        }
        foreach (['nombre','descripcion'] as $campo) {
            if ($p->{$campo}!==$d[$campo]) return false;
        }
        foreach (['precio_compra','precio_venta','stock_minimo'] as $campo) {
            $normalizar=fn($x)=>$campo==='stock_minimo'?CantidadComercial::milesimas($x,3):CantidadComercial::centavos($x);
            if (($p->{$campo}===null)!==($d[$campo]===null) || $normalizar($p->{$campo})!==$normalizar($d[$campo])) return false;
        }
        $a=$p->atributos??[];$b=$fila['atributos_normalizados']??[];
        ksort($a);ksort($b);
        if ($a!==$b) return false;
        $ids=$p->existencias->pluck('deposito_id')->map(fn($id)=>(int)$id)->sort()->values()->all();
        $otros=array_map(fn($x)=>(int)$x['id'],$plan['ubicaciones']);sort($otros);
        if ($p->ubicacion_estante!==null || $ids!==$otros) return false;
        return $d['stock_actual']===null;
    }

    public function validar(array $lectura): array
    {
        $familias = Familia::all()->groupBy(fn($x)=>$this->clave($x->nombre));
        $categorias = Categoria::all()->groupBy(fn($x)=>$x->familia_id.'|'.$this->clave($x->nombre));
        $marcas = Marca::all()->groupBy(fn($x)=>$this->clave($x->nombre));
        $unidades = UnidadMedida::all()->groupBy(fn($x)=>$this->clave($x->codigo));
        $depositos = Deposito::all()->groupBy(fn($x)=>$this->clave($x->nombre));
        $productos = Producto::with(['marca:id,nombre','categoria:id,familia_id','existencias'])->withExists('existencias')->get();
        $porCodigo = $productos->groupBy(fn($x)=>mb_strtoupper($x->codigo));
        $porNombre = $productos->groupBy(fn($x)=>$this->clave($x->nombre));
        $nombresExcel = [];
        foreach ($lectura['filas'] as $i=>$fila) {
            if (is_string($fila['datos']['nombre'])) $nombresExcel[$this->clave($fila['datos']['nombre'])][]=$i;
        }
        foreach ($lectura['hojas'] as &$hoja) {
            $g=$familias->get($this->clave($hoja['nombre']));
            if (!$g || $g->count()!==1 || !$g->first()->activo) $hoja['errores'][]='Familia de la hoja desconocida, ambigua o inactiva.';
        }
        unset($hoja);
        $acciones=['nuevo'=>0,'actualizar'=>0,'revisar'=>0,'sin_cambios'=>0];
        $nuevasCategorias=[]; $nuevasMarcas=[];
        foreach ($lectura['filas'] as $i=>&$fila) {
            $d=$fila['datos']; $errores=$fila['errores']; $avisos=[]; $candidatos=[]; $producto=null;
            $plan=['familia'=>null,'categoria'=>null,'marca'=>null,'unidad'=>null,'ubicaciones'=>[]];
            if (!$errores) {
                $g=$familias->get($this->clave($fila['hoja']));
                if (!$g || $g->count()!==1 || !$g->first()->activo) $errores[]='Familia desconocida, ambigua o inactiva.';
                else {
                    $familia=$g->first();
                    $plan['familia']=['id'=>$familia->id,'nombre'=>$familia->nombre];
                    if ($d['categoria']!==null) {
                        $g=$categorias->get($familia->id.'|'.$this->clave($d['categoria']));
                        if (!$g) $plan['categoria']=['id'=>null,'nombre'=>$d['categoria'],'crear'=>true];
                        elseif ($g->count()!==1 || !$g->first()->activo) $errores[]='Categoría ambigua o inactiva.';
                        else $plan['categoria']=['id'=>$g->first()->id,'nombre'=>$g->first()->nombre,'crear'=>false];
                    } else $avisos[]='Categoría pendiente: se conservará la familia sin inventar una categoría.';
                }
                if ($d['marca']!==null) {
                    $g=$marcas->get($this->clave($d['marca']));
                    if (!$g) $plan['marca']=['id'=>null,'nombre'=>$d['marca'],'crear'=>true];
                    elseif ($g->count()!==1 || !$g->first()->activo) $errores[]='Marca ambigua o inactiva.';
                    else $plan['marca']=['id'=>$g->first()->id,'nombre'=>$g->first()->nombre,'crear'=>false];
                }
                if ($d['unidad_medida']!==null) {
                    $codigo=UnidadMedida::codigoDesdeTexto($d['unidad_medida']) ?? $d['unidad_medida'];
                    $g=$unidades->get($this->clave($codigo));
                    if (!$g || $g->count()!==1 || !$g->first()->activo) $errores[]='Unidad desconocida o inactiva: '.$d['unidad_medida'].'.';
                    else {
                        $u=$g->first();
                        $plan['unidad']=['id'=>$u->id,'codigo'=>$u->codigo,'decimales'=>$u->decimales];
                        foreach (['stock_actual','stock_minimo'] as $campo) {
                            if ($d[$campo]!==null && CantidadComercial::milesimas($d[$campo],$u->decimales)===null) $errores[]=$campo.': cantidad incompatible con '.$u->codigo.'.';
                        }
                    }
                } else {
                    $avisos[]='Unidad pendiente: no habilitar venta sin unidad.';
                    if ($d['stock_actual']!==null || $d['stock_minimo']!==null) $errores[]='Se requiere unidad para interpretar cantidades.';
                }
                if ($d['ubicacion_estante']!==null) {
                    $vistos=[];
                    foreach (explode(';',$d['ubicacion_estante']) as $nombre) {
                        $nombre=trim($nombre);
                        if ($nombre==='') continue;
                        $g=$depositos->get($this->clave($nombre));
                        if (!$g || $g->count()!==1 || !$g->first()->activo) {
                            $errores[]='Ubicación desconocida, ambigua o inactiva: '.$nombre.'.';continue;
                        }
                        $dep=$g->first();
                        if (isset($vistos[$dep->id])) continue;
                        $vistos[$dep->id]=true;
                        $plan['ubicaciones'][]=['id'=>$dep->id,'nombre'=>$dep->nombre];
                    }
                    if (!$plan['ubicaciones']) $errores[]='No se reconoció ninguna ubicación.';
                }
                if ($d['stock_actual']!==null) $errores[]='Stock informado: requiere conciliación separada. Deja stock_actual vacío para importar el catálogo sin aplicar saldos.';
                $omitir=false;
                if ($d['codigo']!==null) {
                    $g=$porCodigo->get(mb_strtoupper($d['codigo']));
                    if (!$g || $g->count()!==1) $errores[]='Código desconocido o ambiguo; no se creará otro producto con ese código.';
                    else $producto=$g->first();
                } else {
                    foreach ($porNombre->get($this->clave($d['nombre']),collect()) as $p) {
                        if ($d['marca']===null || !$p->marca || $this->clave($d['marca'])===$this->clave($p->marca->nombre)) {
                            $candidatos[]=['codigo'=>$p->codigo,'nombre'=>$p->nombre,'marca'=>$p->marca?->nombre];
                        }
                    }
                    if (count($candidatos)===1 && !$errores) {
                        $candidato=$porCodigo->get(mb_strtoupper($candidatos[0]['codigo']))?->first();
                        if ($candidato && $this->identico($candidato,$fila,$plan)) {
                            $producto=$candidato;$omitir=true;
                            $avisos[]='Coincidencia exacta: se conserva el producto sin modificarlo.';
                        }
                    }
                    if ($candidatos && !$omitir) $errores[]='Posible coincidencia con el inventario: confirma el código antes de actualizar.';
                    foreach ($nombresExcel[$this->clave($d['nombre'])] ?? [] as $otro) {
                        if ($otro===$i) continue;
                        $m=$lectura['filas'][$otro]['datos']['marca'];
                        if ($m===null || $d['marca']===null || $this->clave($m)===$this->clave($d['marca'])) {
                            $errores[]='Posible duplicado dentro del Excel (nombre y marca compatibles).';break;
                        }
                    }
                }
                if ($producto && !$omitir) {
                    if ($plan['unidad'] && $producto->unidad_medida_id!=$plan['unidad']['id']
                        && !($producto->unidad_medida === null && $producto->stock_actual === null && $producto->stock_minimo === null
                        && !$producto->existencias()->whereNotNull('cantidad')->exists())) $errores[]='No cambiar automáticamente una unidad vigente; requiere revisión comercial.';
                    $marcaEfectiva=$d['marca']??$producto->marca?->nombre;
                    foreach ($porNombre->get($this->clave($d['nombre']),collect()) as $otroProducto) {
                        if ($otroProducto->id===$producto->id) continue;
                        if ($marcaEfectiva===null || !$otroProducto->marca || $this->clave($marcaEfectiva)===$this->clave($otroProducto->marca->nombre)) {
                            $errores[]='La actualización coincide con otro producto existente. Revisa su identidad.';break;
                        }
                    }
                    $avisos[]='Conservar los datos existentes cuando la celda esté vacía. Las ubicaciones de productos existentes no se modificarán; requieren conciliación.';
                }
            }
            $fila['errores']=array_values(array_unique($errores));
            $fila['avisos']=$avisos; $fila['catalogos']=$plan; $fila['candidatos']=$candidatos;
            $fila['producto_existente']=$producto?['codigo'=>$producto->codigo,'nombre'=>$producto->nombre,'precio_venta'=>$producto->precio_venta,'precio_compra'=>$producto->precio_compra]:null;
            $fila['accion']=$fila['errores']?'revisar':($producto?(($omitir??false)||$this->identico($producto,$fila,$plan)?'sin_cambios':'actualizar'):'nuevo');
            $acciones[$fila['accion']]++;
            if (in_array($fila['accion'],['revisar','sin_cambios'],true)) continue;
            if ($plan['categoria'] && $plan['categoria']['crear']) {
                $familia=$plan['familia']['nombre'];$nombre=$plan['categoria']['nombre'];
                $nuevasCategorias[$this->clave($familia).'|'.$this->clave($nombre)]=['familia'=>$familia,'nombre'=>$nombre];
            }
            if ($plan['marca'] && $plan['marca']['crear']) $nuevasMarcas[$this->clave($plan['marca']['nombre'])]=$plan['marca']['nombre'];
        }
        unset($fila);
        // Impide que dos filas se refieran al mismo SKU por vías distintas.
        $destinos=[];
        foreach ($lectura['filas'] as $i=>$fila) {
            if ($fila['accion']!=='revisar' && $fila['producto_existente']) $destinos[$fila['producto_existente']['codigo']][]=$i;
        }
        foreach ($destinos as $indices) if(count($indices)>1) foreach($indices as $i) {
            $fila=&$lectura['filas'][$i];$acciones[$fila['accion']]--;$acciones['revisar']++;
            $fila['accion']='revisar';$fila['errores'][]='Varias filas identifican el mismo producto.';unset($fila);
        }
        $lectura['resumen']['hojas_con_errores']=count(array_filter($lectura['hojas'],fn($h)=>count($h['errores'])>0));
        $lectura['resumen']['filas_con_errores']=$acciones['revisar'];
        $lectura['resumen']['filas_con_pendientes']=count(array_filter($lectura['filas'],fn($f)=>!$f['errores'] && count($f['pendientes'])>0));
        $lectura['resumen']['sin_observaciones']=count($lectura['filas'])-$acciones['revisar']-$lectura['resumen']['filas_con_pendientes'];
        $lectura['validacion']=['base_datos'=>DB::connection()->getDatabaseName(),'acciones'=>$acciones,'categorias_nuevas'=>array_values($nuevasCategorias),'marcas_nuevas'=>array_values($nuevasMarcas)];
        return $lectura;
    }
}
