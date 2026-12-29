<?php

namespace App\Http\Controllers;

use App\Services\LectorInventarioExcel;
use App\Services\ValidadorInventarioExcel;
use Illuminate\Http\Request;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;

class LecturaInventarioExcelController extends Controller
{
    public function __invoke(Request $request,LectorInventarioExcel $lector)
    {
        return $this->procesar($request,$lector);
    }

    public function validar(Request $request,LectorInventarioExcel $lector,ValidadorInventarioExcel $validador)
    {
        return $this->procesar($request,$lector,$validador);
    }

    private function procesar(Request $request,LectorInventarioExcel $lector,?ValidadorInventarioExcel $validador=null)
    {
        abort_unless(app()->environment('local','testing') && in_array($request->ip(),['127.0.0.1','::1'],true),403);
        $request->validate(['archivo'=>['required','file','extensions:xlsx','max:5120']]);
        try {
            $lectura=$lector->leer($request->file('archivo')->getRealPath());
            return response()->json($validador?$validador->validar($lectura):$lectura);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message'=>$e->getMessage()],422);
        } catch (ReaderException $e) {
            report($e);
            return response()->json(['message'=>'No se pudo leer el XLSX. Comprueba que esté guardado correctamente.'],422);
        }
    }
}
