<?php

namespace Tests\Feature;

use App\Models\Producto;
use App\Models\Categoria;
use App\Models\Marca;
use App\Services\LectorInventarioExcel;
use App\Services\ImportadorInventarioExcel;
use Database\Seeders\FamiliaSeeder;
use Database\Seeders\UnidadMedidaSeeder;
use Database\Seeders\DepositoSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ImportacionInventarioExcelTest extends TestCase
{
    private string $original;

    protected function setUp(): void
    {
        parent::setUp();
        $this->original=DB::getDefaultConnection();
        config(['database.connections.excel_importacion'=>[
            'driver'=>'sqlite','database'=>':memory:','prefix'=>'','foreign_key_constraints'=>true,
        ]]);
        DB::purge('excel_importacion');
        DB::setDefaultConnection('excel_importacion');
        $this->artisan('migrate',['--database'=>'excel_importacion'])->assertExitCode(0);
        $this->seed([FamiliaSeeder::class,UnidadMedidaSeeder::class,DepositoSeeder::class]);
    }

    protected function tearDown(): void
    {
        if (isset($this->original)) {
            DB::purge('excel_importacion');
            DB::setDefaultConnection($this->original);
        }
        parent::tearDown();
    }

    private function conLibro(array $filas,callable $probar): void
    {
        $ruta=tempnam(sys_get_temp_dir(),'pad-importar-');
        $libro=new Spreadsheet();
        try {
            $hoja=$libro->getActiveSheet();
            $hoja->setTitle('Ferretería');
            $campos=array_merge(LectorInventarioExcel::CAMPOS,['codigo']);
            $hoja->fromArray($campos,null,'A1');
            foreach ($filas as $i=>$fila) {
                $valores=array_map(fn($campo)=>$fila[$campo]??null,$campos);
                $hoja->fromArray($valores,null,'A'.($i+2),true);
            }
            (new Xlsx($libro))->save($ruta);
            $probar($ruta);
        } finally {
            $libro->disconnectWorksheets();
            @unlink($ruta);
        }
    }

    private function archivo(string $ruta): UploadedFile
    {
        return new UploadedFile($ruta,'inventario.xlsx','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',null,true);
    }

    public function test_importa_catalogo_y_pendientes_con_historial_y_codigos(): void
    {
        $this->conLibro([
            ['nombre'=>'Martillo','categoria'=>'Herramientas','marca'=>'Marca A','unidad_medida'=>'PZA','precio_venta'=>90,'ubicacion_estante'=>'Tienda Principal;Ferretería Principal','atributos'=>'tamaño=pequeño'],
            ['nombre'=>'Clavo','precio_venta'=>22,'ubicacion_estante'=>'Ferretería Principal'],
        ],function($ruta){
            $vista=$this->post('/api/inventario/excel/validar',['archivo'=>$this->archivo($ruta)],['Accept'=>'application/json'])
                ->assertOk()->assertJsonPath('validacion.puede_importar',true)->json();
            $this->assertSame(0,Producto::count());
            $datos=['archivo'=>$this->archivo($ruta),'firma'=>$vista['validacion']['firma']];
            $this->withServerVariables(['REMOTE_ADDR'=>'192.168.1.50'])->post('/api/inventario/excel/importar',$datos,['Accept'=>'application/json'])->assertForbidden();
            $this->withServerVariables(['REMOTE_ADDR'=>'127.0.0.1'])->post('/api/inventario/excel/importar',$datos,['Accept'=>'application/json'])
                ->assertOk()->assertJsonPath('creados',2)->assertJsonPath('actualizados',0);
            $p=Producto::where('nombre','Martillo')->sole();
            $this->assertStringStartsWith('P-',$p->codigo);
            $this->assertSame(['tamano'=>'pequeño'],$p->atributos);
            $this->assertNull($p->stock_actual);
            $this->assertCount(2,$p->existencias);
            $this->assertNull($p->existencias->first()->cantidad);
            $this->assertSame('importacion_excel',$p->historialPrecios()->sole()->origen);
            $pendiente=Producto::where('nombre','Clavo')->sole();
            $this->assertNull($pendiente->unidad_medida);
            $this->assertNull($pendiente->unidad_medida_id);
            $this->assertNull($pendiente->categoria_id);
            $this->assertSame('Ferretería',$pendiente->familiaPendiente->nombre);
            $this->assertNull($pendiente->historialPrecios()->sole()->unidad_nueva);
            $this->assertSame(1,Categoria::count());
            $this->assertSame(1,Marca::count());
            $this->post('/api/inventario/excel/importar',$datos,['Accept'=>'application/json'])->assertConflict();
            $this->assertSame(2,Producto::count());
        });
    }

    public function test_actualiza_por_codigo_sin_borrar_datos_y_permite_completar_unidad(): void
    {
        $s=app(ImportadorInventarioExcel::class);
        $this->conLibro([['nombre'=>'Clavo','marca'=>'Marca A','precio_venta'=>22,'ubicacion_estante'=>'Tienda Principal']],function($ruta)use($s){
            $s->importar($ruta,$s->vistaPrevia($ruta)['validacion']['firma'],null);
        });
        $p=Producto::sole();
        $this->conLibro([['nombre'=>'Clavo','codigo'=>$p->codigo,'unidad_medida'=>'KG','precio_venta'=>25,'categoria'=>'Clavos']],function($ruta)use($s,$p){
            $resultado=$s->importar($ruta,$s->vistaPrevia($ruta)['validacion']['firma'],null);
            $this->assertSame(1,$resultado['actualizados']);
            $p->refresh();
            $this->assertSame('KG',$p->unidad_medida);
            $this->assertSame('Marca A',$p->marca->nombre);
            $this->assertSame('Clavos',$p->categoria->nombre);
            $this->assertNull($p->familia_pendiente_id);
            $this->assertNull($p->stock_actual);
            $this->assertCount(1,$p->existencias);
            $this->assertSame(2,$p->historialPrecios()->count());
            $this->assertSame(1,Producto::count());
            $repetido=$s->importar($ruta,$s->vistaPrevia($ruta)['validacion']['firma'],null);
            $this->assertSame(1,$repetido['sin_cambios']);
            $this->assertSame(2,$p->historialPrecios()->count());
        });
    }

    public function test_cambio_de_inventario_invalida_confirmacion_y_no_escribe(): void
    {
        $s=app(ImportadorInventarioExcel::class);
        $this->conLibro([['nombre'=>'Martillo','unidad_medida'=>'PZA']],function($ruta)use($s){
            $firma=$s->vistaPrevia($ruta)['validacion']['firma'];
            Marca::create(['nombre'=>'Cambio posterior']);
            try {
                $s->importar($ruta,$firma,null);
                $this->fail('La firma debía quedar obsoleta.');
            } catch (HttpException $e) {
                $this->assertSame(409,$e->getStatusCode());
            }
            $this->assertSame(0,Producto::count());
        });
    }

    public function test_reimporta_mismo_catalogo_sin_codigo_y_agrega_solo_nuevos(): void
    {
        $s=app(ImportadorInventarioExcel::class);
        $base=['nombre'=>'Martillo','categoria'=>'Herramientas','marca'=>'A','unidad_medida'=>'PZA','precio_venta'=>90,'ubicacion_estante'=>'Tienda Principal','atributos'=>'peso=1kg'];
        $this->conLibro([$base],function($ruta)use($s){
            $s->importar($ruta,$s->vistaPrevia($ruta)['validacion']['firma'],null);
            $v=$s->vistaPrevia($ruta)['validacion'];
            $this->assertSame(1,$v['acciones']['sin_cambios']);
            $this->assertFalse($v['puede_importar']);
        });
        $this->conLibro([$base,['nombre'=>'Clavo','unidad_medida'=>'KG']],function($ruta)use($s){
            $v=$s->vistaPrevia($ruta)['validacion'];
            $this->assertSame(1,$v['acciones']['sin_cambios']);
            $this->assertSame(1,$v['acciones']['nuevo']);
            $r=$s->importar($ruta,$v['firma'],null);
            $this->assertSame(1,$r['creados']);
            $this->assertSame(1,$r['sin_cambios']);
        });
        $this->conLibro([array_replace($base,['precio_venta'=>95])],function($ruta)use($s){
            $v=$s->vistaPrevia($ruta)['validacion'];
            $this->assertSame(1,$v['acciones']['revisar']);
            $this->assertFalse($v['puede_importar']);
        });
        $this->assertSame(2,Producto::count());
        $this->assertSame(90,(int)Producto::where('nombre','Martillo')->sole()->precio_venta);
        $this->assertSame(1,DB::table('historial_precios')->count());
    }

    public function test_exportacion_con_codigos_se_puede_releer_sin_modificar_catalogo(): void
    {
        $s=app(ImportadorInventarioExcel::class);
        $this->conLibro([['nombre'=>'Martillo','categoria'=>'Herramientas','unidad_medida'=>'PZA','precio_venta'=>90,'ubicacion_estante'=>'Tienda Principal'],['nombre'=>'Clavo']],function($ruta)use($s){
            $s->importar($ruta,$s->vistaPrevia($ruta)['validacion']['firma'],null);
        });
        $ruta=tempnam(sys_get_temp_dir(),'pad-exportar-');
        $libro=app(\App\Services\ExportadorInventarioExcel::class)->libro();
        try {
            (new Xlsx($libro))->save($ruta);
            $v=$s->vistaPrevia($ruta);
            $this->assertSame(11,$v['resumen']['hojas']);
            $this->assertSame(2,$v['validacion']['acciones']['sin_cambios']);
            $this->assertSame(0,$v['validacion']['acciones']['revisar']);
            $this->assertSame(Producto::where('nombre','Martillo')->sole()->codigo,$v['filas'][0]['datos']['codigo']);
            $this->assertSame(2,Producto::count());
        } finally {$libro->disconnectWorksheets();@unlink($ruta);}
    }

    public function test_fallo_durante_segunda_alta_revierte_todo(): void
    {
        $s=app(ImportadorInventarioExcel::class);
        Producto::creating(function($p){
            if ($p->nombre==='Fallo') throw new \RuntimeException('Fallo simulado');
        });
        $this->conLibro([
            ['nombre'=>'Uno','categoria'=>'Herramientas','marca'=>'Nueva','unidad_medida'=>'PZA','precio_venta'=>90,'ubicacion_estante'=>'Tienda Principal'],
            ['nombre'=>'Fallo','unidad_medida'=>'PZA'],
        ],function($ruta)use($s){
            try {
                $s->importar($ruta,$s->vistaPrevia($ruta)['validacion']['firma'],null);
                $this->fail('Debía revertirse la importación.');
            } catch (\RuntimeException $e) {
                $this->assertSame('Fallo simulado',$e->getMessage());
            }
            $this->assertSame(0,Producto::count());
            $this->assertSame(0,Categoria::count());
            $this->assertSame(0,Marca::count());
            $this->assertSame(0,DB::table('existencias')->count());
            $this->assertSame(0,DB::table('historial_precios')->count());
        });
    }
}
