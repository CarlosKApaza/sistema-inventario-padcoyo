<?php

namespace Tests\Feature;

use App\Models\Producto;
use App\Models\Marca;
use App\Models\Categoria;
use App\Services\LectorInventarioExcel;
use App\Services\ValidadorInventarioExcel;
use Database\Seeders\FamiliaSeeder;
use Database\Seeders\UnidadMedidaSeeder;
use Database\Seeders\DepositoSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ValidacionInventarioExcelTest extends TestCase
{
    private string $original;

    protected function setUp(): void
    {
        parent::setUp();
        $this->original=DB::getDefaultConnection();
        config(['database.connections.excel_pruebas'=>[
            'driver'=>'sqlite','database'=>':memory:','prefix'=>'','foreign_key_constraints'=>true,
        ]]);
        DB::purge('excel_pruebas');
        DB::setDefaultConnection('excel_pruebas');
        $this->artisan('migrate',['--database'=>'excel_pruebas'])->assertExitCode(0);
        $this->seed([FamiliaSeeder::class,UnidadMedidaSeeder::class,DepositoSeeder::class]);
    }

    protected function tearDown(): void
    {
        if (isset($this->original)) {
            DB::purge('excel_pruebas');
            DB::setDefaultConnection($this->original);
        }
        parent::tearDown();
    }

    private function validar(array $registros): array
    {
        $filas=[];
        foreach ($registros as $i=>$registro) {
            $datos=array_replace(array_fill_keys(array_merge(LectorInventarioExcel::CAMPOS,['codigo']),null),$registro);
            $filas[]=['hoja'=>'Ferretería','fila'=>$i+2,'datos'=>$datos,'errores'=>[],'pendientes'=>[]];
        }
        return app(ValidadorInventarioExcel::class)->validar([
            'hojas'=>[['nombre'=>'Ferretería','errores'=>[]]],'filas'=>$filas,'resumen'=>[],
        ]);
    }

    public function test_propone_catalogos_y_ubicaciones_sin_escribir(): void
    {
        $r=$this->validar([['nombre'=>'Martillo','marca'=>'Nueva','categoria'=>'Herramientas','unidad_medida'=>'PZA','ubicacion_estante'=>'Tienda Principal;Ferretería Principal','precio_venta'=>50]]);
        $this->assertSame('nuevo',$r['filas'][0]['accion']);
        $this->assertCount(2,$r['filas'][0]['catalogos']['ubicaciones']);
        $this->assertSame(['Nueva'],$r['validacion']['marcas_nuevas']);
        $this->assertSame('Herramientas',$r['validacion']['categorias_nuevas'][0]['nombre']);
        $this->assertSame(0,Producto::count());
        $this->assertSame(0,Marca::count());
        $this->assertSame(0,Categoria::count());
    }

    public function test_codigo_y_coincidencia_sin_codigo(): void
    {
        $marca=Marca::create(['nombre'=>'Marca A']);
        Producto::create(['codigo'=>'P-000001','nombre'=>'Cemento','unidad_medida'=>'PZA','marca_id'=>$marca->id,'precio_venta'=>80]);
        $r=$this->validar([
            ['nombre'=>'Cemento','marca'=>'Marca A'],
            ['nombre'=>'Cemento','marca'=>'Marca B'],
            ['nombre'=>'Cemento editado','codigo'=>'P-000001','precio_venta'=>90],
            ['nombre'=>'Otro','codigo'=>'NO-EXISTE'],
        ]);
        $this->assertSame(['revisar','nuevo','actualizar','revisar'],array_column($r['filas'],'accion'));
        $this->assertSame('P-000001',$r['filas'][0]['candidatos'][0]['codigo']);
        $this->assertSame(80,(int)Producto::sole()->precio_venta);
    }

    public function test_unidades_ubicaciones_y_duplicados_del_archivo(): void
    {
        $r=$this->validar([
            ['nombre'=>'Fierro','unidad_medida'=>'RB'],
            ['nombre'=>'Tubo','ubicacion_estante'=>'Depósito inventado'],
            ['nombre'=>'Tornillo','unidad_medida'=>'PZA','stock_actual'=>1.5],
            ['nombre'=>'Martillo','marca'=>'A'],
            ['nombre'=>'Martillo','marca'=>'A'],
            ['nombre'=>'Pendiente'],
        ]);
        $this->assertSame(['revisar','revisar','revisar','revisar','revisar','nuevo'],array_column($r['filas'],'accion'));
        $this->assertSame(0,Producto::count());
    }

    public function test_api_valida_xlsx_y_restringe_lan_sin_escribir(): void
    {
        $ruta=tempnam(sys_get_temp_dir(),'pad-validacion-');
        $libro=new Spreadsheet();
        try {
            $hoja=$libro->getActiveSheet();
            $hoja->setTitle('Ferretería');
            $hoja->fromArray(LectorInventarioExcel::CAMPOS,null,'A1');
            $hoja->setCellValue('A2','Martillo');
            $hoja->setCellValue('C2','Herramientas');
            $hoja->setCellValue('E2','PZA');
            (new Xlsx($libro))->save($ruta);
            $archivo=new UploadedFile($ruta,'inventario.xlsx','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',null,true);
            $this->post('/api/inventario/excel/validar',['archivo'=>$archivo],['Accept'=>'application/json'])
                ->assertOk()->assertJsonPath('validacion.base_datos',':memory:')
                ->assertJsonPath('validacion.acciones.nuevo',1)
                ->assertJsonPath('filas.0.accion','nuevo');
            $this->withServerVariables(['REMOTE_ADDR'=>'192.168.1.50'])
                ->post('/api/inventario/excel/validar',['archivo'=>$archivo],['Accept'=>'application/json'])->assertForbidden();
            $this->assertSame(0,Producto::count());
            $this->assertSame(0,Categoria::count());
        } finally {
            $libro->disconnectWorksheets();
            @unlink($ruta);
        }
    }
}
