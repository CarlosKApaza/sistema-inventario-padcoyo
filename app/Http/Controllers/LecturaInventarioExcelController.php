<?php

namespace App\Http\Controllers;

use App\Services\LectorInventarioExcel;
use App\Services\ImportadorInventarioExcel;
use Illuminate\Http\Request;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;

class LecturaInventarioExcelController extends Controller
{
    public function __invoke(Request $request,LectorInventarioExcel $lector)
    {
        return $this->procesar($request,$lector);
    }

    public function validar(Request $request,LectorInventarioExcel $lector,ImportadorInventarioExcel $importador)
    {
        return $this->procesar($request,$lector,$importador);
    }

    public function exportar(Request $request,\App\Services\ExportadorInventarioExcel $exportador)
    {
        abort_unless(app()->environment('local','testing') && in_array($request->ip(),['127.0.0.1','::1'],true),403);
        return $exportador->descargar();
    }

    public function importar(Request $request,ImportadorInventarioExcel $importador)
    {
        abort_unless(app()->environment('local','testing') && in_array($request->ip(),['127.0.0.1','::1'],true),403);
        $request->validate(['archivo'=>['required','file','extensions:xlsx','max:5120'],'firma'=>['required','string','size:64']]);
        try {
            return response()->json($importador->importar($request->file('archivo')->getRealPath(),$request->input('firma'),$request->user()?->id));
        } catch (InvalidArgumentException|ReaderException $e) {
            return response()->json(['message'=>'No se pudo leer el archivo. Vuelve a validar.'],422);
        } catch (\Illuminate\Database\QueryException $e) {
            report($e);
            return response()->json(['message'=>'No se pudo guardar la importación. Se revirtieron los cambios de la transacción.'],500);
        }
    }

    private function procesar(Request $request,LectorInventarioExcel $lector,?ImportadorInventarioExcel $importador=null)
    {
        abort_unless(app()->environment('local','testing') && in_array($request->ip(),['127.0.0.1','::1'],true),403);
        $request->validate(['archivo'=>['required','file','extensions:xlsx','max:5120']]);
        try {
            $ruta=$request->file('archivo')->getRealPath();
            return response()->json($importador?$importador->vistaPrevia($ruta):$lector->leer($ruta));
        } catch (InvalidArgumentException $e) {
            return response()->json(['message'=>$e->getMessage()],422);
        } catch (ReaderException $e) {
            report($e);
            return response()->json(['message'=>'No se pudo leer el XLSX. Comprueba que esté guardado correctamente.'],422);
        }
    }
}
