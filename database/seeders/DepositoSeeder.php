<?php

namespace Database\Seeders;

use App\Models\Deposito;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DepositoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            // Códigos estables; no depender del ID ni del nombre para reimportar.
            foreach ([
                ['TDA-PRINCIPAL', 'Tienda Principal', Deposito::TIPO_TIENDA],
                ['FER-PRINCIPAL', 'Ferretería Principal', Deposito::TIPO_TIENDA],
                ['DEP-LIBERTADORES', 'Depósito Barrio Libertadores', Deposito::TIPO_DEPOSITO],
                ['DEP-25-MAYO', 'Depósito Barrio 25 de Mayo', Deposito::TIPO_DEPOSITO],
                ['DEP-IZQUIERDA', 'Depósito de la Izquierda', Deposito::TIPO_DEPOSITO],
            ] as [$codigo, $nombre, $tipo]) {
                Deposito::firstOrCreate(
                    ['codigo' => $codigo],
                    ['nombre' => $nombre, 'tipo' => $tipo, 'activo' => true]
                );
            }
        });
    }
}
