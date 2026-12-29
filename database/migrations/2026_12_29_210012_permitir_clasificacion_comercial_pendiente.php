<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('productos','familia_pendiente_id')) {
            Schema::table('productos',function(Blueprint $table){
                $table->foreignId('familia_pendiente_id')->nullable()->constrained('familias')->restrictOnDelete();
            });
        }
        Schema::table('productos',function(Blueprint $table){
            $table->string('unidad_medida')->nullable()->default(null)->change();
        });
        Schema::table('historial_precios',function(Blueprint $table){
            $table->string('unidad_nueva')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('productos')->whereNotNull('familia_pendiente_id')->exists()
            || DB::table('productos')->whereNull('unidad_medida')->exists()
            || DB::table('historial_precios')->whereNull('unidad_nueva')->exists()) {
            throw new RuntimeException('Hay clasificación pendiente o historial que se perdería. No revertir automáticamente.');
        }
        Schema::table('historial_precios',fn(Blueprint $table)=>$table->string('unidad_nueva')->nullable(false)->change());
        Schema::table('productos',function(Blueprint $table){
            $table->dropConstrainedForeignId('familia_pendiente_id');
            $table->string('unidad_medida')->nullable(false)->default('Unidad')->change();
        });
    }
};
