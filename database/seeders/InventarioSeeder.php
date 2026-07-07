<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Categoria;
use App\Models\Marca;
use App\Models\Producto;

class InventarioSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Creamos unas Categorías de prueba
        $catHerramientas = Categoria::create(['nombre' => 'Herramientas Manuales']);
        $catConstruccion = Categoria::create(['nombre' => 'Obra Gruesa']);
        $catPlomeria = Categoria::create(['nombre' => 'Plomería']);

        // 2. Creamos unas Marcas de prueba
        $marcaTruper = Marca::create(['nombre' => 'Truper']);
        $marcaFancesa = Marca::create(['nombre' => 'Fancesa']);
        $marcaTigre = Marca::create(['nombre' => 'Tigre']);

        // 3. Creamos Productos y los vinculamos a sus categorías y marcas
        Producto::create([
            'codigo' => 'PROD-001',
            'nombre' => 'Martillo de Carpintero 16oz',
            'descripcion' => 'Martillo con mango de madera resistente',
            'precio_compra' => 25.50,
            'precio_venta' => 35.00, // Precio en Bs
            'stock_actual' => 12,
            'stock_minimo' => 5,
            'ubicacion_estante' => 'Pasillo 1, Estante A',
            'categoria_id' => $catHerramientas->id,
            'marca_id' => $marcaTruper->id,
        ]);

        Producto::create([
            'codigo' => 'PROD-002',
            'nombre' => 'Cemento IP-30 Fancesa',
            'descripcion' => 'Bolsa de cemento de 50 Kg',
            'precio_compra' => 45.00,
            'precio_venta' => 52.00,
            'stock_actual' => 150,
            'stock_minimo' => 20, // Alerta temprana porque se vende rápido
            'ubicacion_estante' => 'Depósito Principal',
            'categoria_id' => $catConstruccion->id,
            'marca_id' => $marcaFancesa->id,
        ]);

        Producto::create([
            'codigo' => 'PROD-003',
            'nombre' => 'Tubo PVC 2 Pulgadas',
            'descripcion' => 'Tubo para agua potable de 6 metros',
            'precio_compra' => 30.00,
            'precio_venta' => 42.00,
            'stock_actual' => 30,
            'stock_minimo' => 10,
            'ubicacion_estante' => 'Patio Trasero',
            'categoria_id' => $catPlomeria->id,
            'marca_id' => $marcaTigre->id,
        ]);
    }
}