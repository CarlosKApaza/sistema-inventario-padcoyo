<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Categoria; 
use App\Models\Marca;     

class ModuloController extends Controller
{
    // ==========================================
    // --- VENTAS ---
    // ==========================================
    public function pos()
    {
        $categorias = Categoria::all();
        $marcas = Marca::all();
        
        // Ahora busca el archivo dentro de la carpeta 'ventas'
        return view('modulos.ventas.pos', compact('categorias', 'marcas'));
    }

    public function historialVentas()
    {
        // Nueva vista para ventas reales
        return view('modulos.ventas.historial_ventas');
    }

    public function historialCotizaciones()
    {
        // Nueva vista para cotizaciones
        return view('modulos.ventas.historial_cotizaciones');
    }

    // ==========================================
    // --- GESTIÓN ---
    // ==========================================
    public function inventario()
    {
        $categorias = Categoria::all();
        $marcas = Marca::all();
        
        // Movemos el inventario a la carpeta de gestión
        return view('modulos.gestion.inventario', compact('categorias', 'marcas')); 
    }

    // ==========================================
    // --- FINANZAS Y SISTEMA ---
    // ==========================================
    public function caja()
    {
        return view('modulos.finanzas.caja');
    }

    public function configuracion()
    {
        return view('modulos.sistema.configuracion');
    }
}