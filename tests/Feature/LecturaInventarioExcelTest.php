<?php

namespace Tests\Feature;

use App\Services\LectorInventarioExcel;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class LecturaInventarioExcelTest extends TestCase
{
    private function conLibro(callable $editar,callable $probar): void
    {
        $ruta = tempnam(sys_get_temp_dir(),'pad-xlsx-');
        $libro = new Spreadsheet();
        try {
            $hoja=$libro->getActiveSheet();
            $hoja->setTitle('Ferretería');
            $hoja->fromArray(LectorInventarioExcel::CAMPOS,null,'A1');
            $editar($libro,$hoja);
            (new Xlsx($libro))->save($ruta);
            $probar($ruta);
        } finally {
            $libro->disconnectWorksheets();
            @unlink($ruta);
        }
    }

    public function test_lee_hojas_filas_ocultas_ceros_y_codigo_opcional(): void
    {
        $this->conLibro(function($libro,$hoja){
            $hoja->fromArray(['Martillo',null,'Herramientas',null,'PZA',null,0,null,null,'Tienda Principal','peso=1 kg'],null,'A2',true);
            $hoja->setCellValue('A5','Segundo');
            $hoja->getRowDimension(5)->setVisible(false);
            $hoja->getStyle('A3000:K3000')->getFont()->setBold(true);
            $otra=$libro->createSheet();$otra->setTitle('Plomería');
            $otra->fromArray(array_merge(LectorInventarioExcel::CAMPOS,['codigo']),null,'A1');
            $otra->setCellValue('A2','Tubo');$otra->setCellValue('L2','P-000001');
        },function($ruta){
            $data=app(LectorInventarioExcel::class)->leer($ruta);
            $this->assertSame(2,$data['resumen']['hojas']);
            $this->assertSame(3,$data['resumen']['filas']);
            $this->assertSame(0,$data['filas'][0]['datos']['precio_venta']);
            $this->assertNull($data['filas'][0]['datos']['stock_actual']);
            $this->assertSame(5,$data['filas'][1]['fila']);
            $this->assertSame('P-000001',$data['filas'][2]['datos']['codigo']);
        });
    }

    public function test_reporta_encabezados_invalidos_formulas_y_codigos_repetidos(): void
    {
        $this->conLibro(function($libro,$hoja){
            $hoja->setCellValue('L1','codigo');
            $hoja->setCellValue('A2','Uno');$hoja->setCellValue('G2','=1+1');$hoja->setCellValue('L2','P-000001');
            $hoja->setCellValue('A3','Dos');$hoja->setCellValue('L3','p-000001');
            $otra=$libro->createSheet();$otra->setTitle('Incompleta');$otra->setCellValue('A1','nombre');
        },function($ruta){
            $data=app(LectorInventarioExcel::class)->leer($ruta);
            $this->assertSame(1,$data['resumen']['hojas_con_errores']);
            $this->assertSame(2,$data['resumen']['filas_con_errores']);
            $this->assertStringContainsString('fórmulas',implode(' ',$data['filas'][0]['errores']));
            $this->assertNull($data['filas'][0]['datos']['precio_venta']);
            $this->assertContains('El código se repite en este archivo.',$data['filas'][1]['errores']);
        });
    }

    public function test_api_lee_sin_escrituras_y_restringe_acceso_lan(): void
    {
        $this->conLibro(fn($libro,$hoja)=>$hoja->setCellValue('A2','Producto'),function($ruta){
            $archivo=new UploadedFile($ruta,'inventario.xlsx','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',null,true);
            $this->post('/api/inventario/excel/leer',['archivo'=>$archivo],['Accept'=>'application/json'])
                ->assertOk()->assertJsonPath('resumen.filas',1)->assertJsonPath('filas.0.datos.nombre','Producto');
            $this->withServerVariables(['REMOTE_ADDR'=>'192.168.1.50'])
                ->post('/api/inventario/excel/leer',['archivo'=>$archivo],['Accept'=>'application/json'])->assertForbidden();
        });
    }

    public function test_normaliza_tildes_sin_perder_valores_y_detecta_colisiones(): void
    {
        $this->conLibro(function($libro,$hoja){
            $hoja->setCellValue('A2','Buzón');$hoja->setCellValue('K2','tamaño=pequeño; diámetro=6 mm');
            $hoja->setCellValue('A3','Otro');$hoja->setCellValue('K3','tamaño=pequeño; tamano=grande');
        },function($ruta){
            $data=app(LectorInventarioExcel::class)->leer($ruta);
            $this->assertSame(['tamano'=>'pequeño','diametro'=>'6 mm'],$data['filas'][0]['atributos_normalizados']);
            $this->assertSame([],$data['filas'][0]['errores']);
            $this->assertStringContainsString('duplicado',implode(' ',$data['filas'][1]['errores']));
        });
    }
}
