<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ModuloController;

Route::get('/', function () {
    return view('welcome');
});


// --- NUEVAS RUTAS PARA TU FETCH SPA ---
Route::get('/modulo/pos', [ModuloController::class, 'pos']);
Route::get('/modulo/inventario', [ModuloController::class, 'inventario']);
Route::get('/modulo/historial', [ModuloController::class, 'historial']);
Route::get('/modulo/caja', [ModuloController::class, 'caja']);
Route::get('/modulo/configuracion', [ModuloController::class, 'configuracion']);