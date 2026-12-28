<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            // NULL = dato pendiente; conservar todos los valores existentes.
            $table->decimal('precio_compra', 10, 2)->nullable()->default(null)->change();
            $table->decimal('precio_venta', 10, 2)->nullable()->default(null)->change();
            $table->decimal('stock_actual', 13, 3)->nullable()->default(null)->change();
            $table->decimal('stock_minimo', 13, 3)->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('No sustituir datos desconocidos por cero mediante rollback automático.');
    }
};
