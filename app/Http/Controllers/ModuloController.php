<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Categoria;
use App\Models\Marca;
use App\Models\Cotizacion;
use App\Models\Familia;
use App\Models\UnidadMedida;
use App\Models\Deposito;

class ModuloController extends Controller
{
    // --- VENTAS ---
    public function pos()
    {
        $categorias = Categoria::all();
        $marcas = Marca::all();

        $familias = Familia::orderBy('nombre')->get();
        return view('modulos.ventas.pos', compact('categorias', 'marcas', 'familias'));
    }

    public function historialVentas()
    {
        // Nueva vista para ventas reales
        return view('modulos.ventas.historial_ventas');
    }

    public function historialCotizaciones()
    {
        // Jalamos todas las cotizaciones de la base de datos ordenadas por la más reciente
        $cotizaciones = Cotizacion::orderBy('created_at', 'desc')->get();

        // Nueva vista para cotizaciones
        //return view('modulos.ventas.historial_cotizaciones');
        // 2. EL ARREGLO: Le enviamos la variable a la vista usando compact()
        return view('modulos.ventas.historial_cotizaciones', compact('cotizaciones'));
    }

    // --- GESTIÓN ---
    public function inventario()
    {
        $categorias = Categoria::all();
        $marcas = Marca::all();

        $familias = Familia::orderBy('nombre')->get();
        $unidades = UnidadMedida::orderBy('nombre')->get();

        $depositos = Deposito::activos()->orderBy('nombre')->get();
        // Los depósitos inactivos siguen siendo consultables en filtros históricos.
        $depositosFiltro = Deposito::orderBy('nombre')->get();
        return view('modulos.gestion.inventario', compact('categorias', 'marcas', 'familias', 'unidades', 'depositos', 'depositosFiltro'));
    }

    // --- FINANZAS Y SISTEMA ---
    public function caja()
    {
        return view('modulos.finanzas.caja');
    }

    public function configuracion()
    {
        return view('modulos.sistema.configuracion');
    }
}
