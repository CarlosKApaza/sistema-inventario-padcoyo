<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // COALESCE hace que las categorías legadas sin familia también sean únicas.
        // Instalar primero la nueva restricción, antes de quitar la anterior.
        if (!Schema::hasColumn('categorias', 'familia_clave')) {
            Schema::table('categorias', function (Blueprint $table) {
                $table->unsignedBigInteger('familia_clave')->virtualAs('coalesce(familia_id, 0)');
            });
        }
        if (!Schema::hasIndex('categorias', 'categorias_familia_nombre_unique')) {
            Schema::table('categorias', function (Blueprint $table) {
                $table->unique(['familia_clave', 'nombre'], 'categorias_familia_nombre_unique');
            });
        }
        if (Schema::hasIndex('categorias', 'categorias_nombre_unique')) {
            Schema::table('categorias', function (Blueprint $table) {
                $table->dropUnique('categorias_nombre_unique');
            });
        }
    }

    public function down(): void
    {
        if (DB::table('categorias')->select('nombre')->groupBy('nombre')
            ->havingRaw('COUNT(*) > 1')->exists()) {
            throw new RuntimeException('No se puede restaurar la unicidad global sin resolver los nombres repetidos entre familias.');
        }
        if (!Schema::hasIndex('categorias', 'categorias_nombre_unique')) {
            Schema::table('categorias', fn (Blueprint $table) => $table->unique('nombre'));
        }
        Schema::table('categorias', fn (Blueprint $table) => $table->dropUnique('categorias_familia_nombre_unique'));
        Schema::table('categorias', fn (Blueprint $table) => $table->dropColumn('familia_clave'));
    }
};
