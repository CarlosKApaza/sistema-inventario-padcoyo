<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            // Le decimos que agregue la columna y la ponga justo después de 'nombre'
            $table->string('unidad_medida')->default('Unidad')->after('nombre');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            // Si nos arrepentimos, la borramos sin tocar el resto
            $table->dropColumn('unidad_medida');
        });
    }
};
