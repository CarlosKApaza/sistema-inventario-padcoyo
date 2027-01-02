<?php

namespace App\Services;

use App\Models\Familia;
use App\Models\Producto;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Illuminate\Support\Facades\DB;

final class ExportadorInventarioExcel
{
    public function libro(): Spreadsheet
    {
        $libro=new Spreadsheet();
        try {
            $familias=Familia::where('activo',true)->orderBy('id')->get();
            $productos=Producto::with(['categoria','marca','unidadNormalizada','existencias.deposito'])->orderBy('id')->get();
            abort_if($productos->count()>5000,422,'El catálogo supera el límite de 5000 filas por archivo.');
            abort_if($familias->isEmpty()||$familias->count()>32,422,'El catálogo requiere entre 1 y 32 familias activas.');
            $hojas=[];
            foreach ($familias as $i=>$familia) {
                $hoja=$i===0?$libro->getActiveSheet():$libro->createSheet();
                $hoja->setTitle($familia->nombre);
                $hoja->fromArray(array_merge(LectorInventarioExcel::CAMPOS,['codigo']),null,'A1');
                $hoja->freezePane('B2');
                $hoja->getStyle('A1:L1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
                $hoja->getStyle('A1:L1')->getFill()->setFillType('solid')->getStartColor()->setRGB('303A47');
                foreach ([36,48,28,22,16,18,18,16,16,50,48,18] as $n=>$ancho) $hoja->getColumnDimension(Coordinate::stringFromColumnIndex($n+1))->setWidth($ancho);
                $hoja->getComment('H1')->getText()->createTextRun('Dejar vacío para reimportar el catálogo. Los saldos se gestionan por conteo y movimientos.');
                $hoja->getComment('L1')->getText()->createTextRun('Código permanente. No editar. Dejar vacío solo para productos nuevos.');
                $hojas[$familia->id]=[$hoja,2];
            }
            foreach ($productos as $p) {
                $familia=$p->categoria?->familia_id??$p->familia_pendiente_id;
                abort_unless(isset($hojas[$familia]),422,'El producto '.$p->codigo.' no tiene familia activa. Completa su clasificación antes de exportar.');
                abort_if($p->ubicacion_estante!==null,422,'El producto '.$p->codigo.' tiene una ubicación legada pendiente de conciliar.');
                [$hoja,$fila]=$hojas[$familia];
                $atributos=[];
                foreach ($p->atributos??[] as $k=>$valor) $atributos[]=$k.'='.$valor;
                $ubicaciones=$p->existencias->map(fn($e)=>$e->deposito?->nombre)->filter()->unique()->implode('; ');
                $datos=[$p->nombre,$p->descripcion,$p->categoria?->nombre,$p->marca?->nombre,
                    $p->unidadNormalizada?->codigo??$p->unidad_medida,$p->precio_compra,$p->precio_venta,null,
                    $p->stock_minimo,$ubicaciones?:null,$atributos?implode('; ',$atributos):null,$p->codigo];
                foreach ($datos as $n=>$valor) {
                    if ($valor===null) continue;
                    $coord=Coordinate::stringFromColumnIndex($n+1).$fila;
                    if (in_array($n,[5,6,8],true)) $hoja->setCellValueExplicit($coord,(float)$valor,DataType::TYPE_NUMERIC);
                    else $hoja->setCellValueExplicit($coord,(string)$valor,DataType::TYPE_STRING);
                }
                $hojas[$familia][1]++;
            }
            foreach ($hojas as [$hoja,$fila]) {
                $hoja->setAutoFilter('A1:L'.max(2,$fila-1));
                $hoja->getStyle('F2:G'.max(2,$fila-1))->getNumberFormat()->setFormatCode('0.00');
            }
            $libro->setActiveSheetIndex(0);
            return $libro;
        } catch (\Throwable $e) {
            $libro->disconnectWorksheets();throw $e;
        }
    }

    public function descargar()
    {
        $libro=$this->libro();
        return response()->streamDownload(function()use($libro){
            try {(new Xlsx($libro))->save('php://output');}
            finally {$libro->disconnectWorksheets();}
        },'INVENTARIO_PADCOYO_'.now('America/La_Paz')->format('Y-m-d_His').'.xlsx',[
            'Content-Type'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control'=>'no-store',
        ]);
    }
}
