<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\MarcaController;
use App\Http\Controllers\ProductoController;
use App\Models\Producto;


Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Ruta para el crud de categorias
Route::apiResource('categorias', CategoriaController::class);

// ruta para crud prodcutos
Route::apiResource('marcas', MarcaController::class);

// ruta para crud prodcutos
Route::get('/productos/{id}/historial-precios', [\App\Http\Controllers\ConsultaHistorialPrecioController::class, 'index'])
    ->whereNumber('id')
    ->name('productos.historial-precios');

Route::post('/inventario/excel/leer', \App\Http\Controllers\LecturaInventarioExcelController::class)
    ->middleware('throttle:10,1')
    ->name('inventario.excel.leer');

Route::post('/inventario/excel/validar', [\App\Http\Controllers\LecturaInventarioExcelController::class,'validar'])
    ->middleware('throttle:10,1')
    ->name('inventario.excel.validar');

Route::post('/inventario/excel/importar', [\App\Http\Controllers\LecturaInventarioExcelController::class,'importar'])
    ->middleware('throttle:5,1')
    ->name('inventario.excel.importar');

Route::get('/inventario/excel/exportar', [\App\Http\Controllers\LecturaInventarioExcelController::class,'exportar'])
    ->middleware('throttle:10,1')
    ->name('inventario.excel.exportar');

Route::apiResource('productos', ProductoController::class);

Route::post('/catalogos/{tipo}', [\App\Http\Controllers\AltaCatalogoController::class, 'store'])
    ->whereIn('tipo', ['familia', 'categoria', 'marca', 'unidad', 'deposito'])
    ->middleware('throttle:60,1');

// Route::get('/productos', function () {
//     // El 'with' hace la magia de traer los nombres de las relaciones
//     return Producto::with(['categoria', 'marca'])->get(); 
// });


Route::get('/catalogos/{tipo}', [\App\Http\Controllers\AdministrarCatalogoController::class,'index'])->whereIn('tipo',['familia','categoria','marca','unidad','deposito']);
Route::patch('/catalogos/{tipo}/{id}', [\App\Http\Controllers\AdministrarCatalogoController::class,'update'])->whereIn('tipo',['familia','categoria','marca','unidad','deposito'])->whereNumber('id')->middleware('throttle:60,1');
Route::delete('/catalogos/{tipo}/{id}', [\App\Http\Controllers\AdministrarCatalogoController::class,'destroy'])->whereIn('tipo',['familia','categoria','marca','unidad','deposito'])->whereNumber('id')->middleware('throttle:60,1');
