<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->decimal('stock_actual', 13, 3)->default(0)->change();
            $table->decimal('stock_minimo', 13, 3)->default(5)->change();
        });
        Schema::table('cotizacion_detalles', function (Blueprint $table) {
            $table->decimal('cantidad', 13, 3)->change();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('No reducir cantidades a enteros sin una revisión y respaldo de las fracciones.');
    }
};
