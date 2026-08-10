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
        Schema::create('cotizacion_detalles', function (Blueprint $table) {
            $table->id();

            // Relación con la tabla principal (Si se borra la cotización, se borran sus detalles)
            $table->foreignId('cotizacion_id')->constrained('cotizaciones')->onDelete('cascade');

            // Relación con tu inventario (Si borras el producto del sistema, el detalle de la cotización antigua no se rompe)
            $table->foreignId('producto_id')->nullable()->constrained('productos')->onDelete('set null');

            // Guardamos los datos fijos del producto en ese momento por si a futuro cambian de precio
            $table->string('codigo_producto');
            $table->string('nombre_producto');
            $table->integer('cantidad');
            $table->decimal('precio_unitario', 10, 2);
            $table->decimal('subtotal', 10, 2);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cotizacion_detalles');
    }
};
