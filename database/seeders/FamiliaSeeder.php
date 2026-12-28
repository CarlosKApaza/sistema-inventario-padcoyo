<?php

namespace Database\Seeders;

use App\Models\Familia;
use Illuminate\Database\Seeder;

class FamiliaSeeder extends Seeder
{
    public function run(): void
    {
        // Catálogo acordado con las hojas del inventario.
        // No crea productos de ejemplo ni modifica categorías existentes.
        foreach ([
            'Materiales de construcción',
            'Ferretería',
            'Pinturas',
            'Seguridad y protección',
            'Limpieza',
            'Plomería',
            'Embalaje y almacenamiento',
            'Alimentos',
            'Cerámicas',
            'Hogar y cocina',
            'Sanitarios y baños',
        ] as $nombre) {
            Familia::firstOrCreate(['nombre' => $nombre]);
        }
    }
}
