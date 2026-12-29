<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['familias','categorias','marcas','unidades_medida'] as $nombre) {
            if (!Schema::hasColumn($nombre, 'activo')) {
                Schema::table($nombre, fn (Blueprint $table) => $table->boolean('activo')->default(true));
            }
        }
    }
    public function down(): void
    {
        throw new RuntimeException('No descartar estados de catálogo mediante rollback automático.');
    }
};
