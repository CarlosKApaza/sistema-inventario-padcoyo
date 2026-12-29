<?php

namespace App\Http\Controllers;

use App\Services\LectorInventarioExcel;
use Illuminate\Http\Request;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;

class LecturaInventarioExcelController extends Controller
{
    public function __invoke(Request $request,LectorInventarioExcel $lector)
    {
        abort_unless(app()->environment('local','testing') && in_array($request->ip(),['127.0.0.1','::1'],true),403);
        $request->validate(['archivo'=>['required','file','extensions:xlsx','max:5120']]);
        try {
            return response()->json($lector->leer($request->file('archivo')->getRealPath()));
        } catch (InvalidArgumentException $e) {
            return response()->json(['message'=>$e->getMessage()],422);
        } catch (ReaderException $e) {
            report($e);
            return response()->json(['message'=>'No se pudo leer el XLSX. Comprueba que esté guardado correctamente.'],422);
        }
    }
}
