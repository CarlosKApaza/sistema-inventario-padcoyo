<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ModuloController;

Route::get('/', function () {
    return view('welcome');
});

// ==========================================
// MÓDULO: VENTAS
// ==========================================
Route::get('/modulo/pos', [ModuloController::class, 'pos']);
Route::get('/modulo/historial-ventas', [ModuloController::class, 'historialVentas']);
Route::get('/modulo/historial-cotizaciones', [ModuloController::class, 'historialCotizaciones']);

// ==========================================
// MÓDULO: GESTIÓN E INVENTARIO
// ==========================================
Route::get('/modulo/inventario', [ModuloController::class, 'inventario']);

// ==========================================
// OTROS MÓDULOS
// ==========================================
Route::get('/modulo/caja', [ModuloController::class, 'caja']);
Route::get('/modulo/configuracion', [ModuloController::class, 'configuracion']);