<?php

namespace Database\Seeders;

use App\Models\UnidadMedida;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UnidadMedidaSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            // Unidades acordadas en Excel más las del formulario existente.
            // La precisión se propone aquí; todavía no habilita venta decimal.
            foreach ([
                ['PZA', 'Pieza', 0],
                ['PAR', 'Par', 0],
                ['BL', 'Bolsa', 0],
                ['BR', 'Barra', 0],
                ['KG', 'Kilogramo', 3],
                ['M', 'Metro lineal', 3],
                ['RLL', 'Rollo', 0],
                ['CJ', 'Caja', 0],
                ['JGO', 'Juego', 0],
                ['M3', 'Metro cúbico', 3],
                ['GI', 'Galón', 0],
            ] as [$codigo, $nombre, $decimales]) {
                UnidadMedida::firstOrCreate(
                    ['codigo' => $codigo],
                    ['nombre' => $nombre, 'decimales' => $decimales]
                );
            }

            $ids = UnidadMedida::pluck('id', 'codigo');

            // Completar solamente relaciones pendientes; no alterar texto,
            // precios, stocks ni una asignación previamente revisada.
            DB::table('productos')->whereNull('unidad_medida_id')
                ->select('id', 'unidad_medida')->chunkById(500, function ($productos) use ($ids) {
                    foreach ($productos as $producto) {
                        $codigo = UnidadMedida::codigoDesdeTexto($producto->unidad_medida);
                        if ($codigo !== null && isset($ids[$codigo])) {
                            DB::table('productos')->where('id', $producto->id)
                                ->whereNull('unidad_medida_id')
                                ->where('unidad_medida', $producto->unidad_medida)
                                ->update(['unidad_medida_id' => $ids[$codigo]]);
                        }
                    }
                });
        });
    }
}
