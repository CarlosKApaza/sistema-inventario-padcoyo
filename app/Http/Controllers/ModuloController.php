<?php

namespace App\Http\Controllers;
use App\Models\Categoria; // 1. Importamos el modelo Categoría
use App\Models\Marca;     // 2. Importamos el modelo Marca


use Illuminate\Http\Request;

class ModuloController extends Controller
{
    // Retorna el fragmento del Punto de Venta
    public function pos()
    {
        // Consultamos todos los registros de la BD (Equivalente a tu SELECT * FROM)
        $categorias = Categoria::all();
        $marcas = Marca::all();

        // Enviamos las variables a la vista usando compact()
        return view('modulos.pos', compact('categorias', 'marcas'));
    }

    // Retorna el fragmento del Inventario (CRUD)
    public function inventario()
    {
        $categorias = \App\Models\Categoria::all();
        $marcas = \App\Models\Marca::all();
        return view('modulos.inventario', compact('categorias', 'marcas'));
    }

    // Retorna el fragmento del Historial
    public function historial()
    {
        return view('modulos.historial');
    }

    // Retorna el fragmento del Cierre de Caja
    public function caja()
    {
        return view('modulos.caja');
    }

    // Retorna el fragmento de Configuración
    public function configuracion()
    {
        return view('modulos.configuracion');
    }
}