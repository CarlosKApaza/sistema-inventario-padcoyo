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
Route::apiResource('productos', ProductoController::class);

Route::post('/catalogos/{tipo}', [\App\Http\Controllers\AltaCatalogoController::class, 'store'])
    ->whereIn('tipo', ['familia', 'categoria', 'marca', 'unidad'])
    ->middleware('throttle:60,1');

// Route::get('/productos', function () {
//     // El 'with' hace la magia de traer los nombres de las relaciones
//     return Producto::with(['categoria', 'marca'])->get(); 
// });

